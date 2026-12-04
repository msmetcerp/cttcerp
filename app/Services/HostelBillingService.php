<?php

namespace App\Services;

use App\Models\BedAllocation;
use App\Models\HostelFeeCategory;
use App\Models\HostelFeeStructure;
use App\Models\HostelInvoice;
use App\Models\HostelInvoiceItem;
use App\Models\HostelPayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HostelBillingService
{
    /**
     * Generate initial invoices (Caution Deposit and/or First Term Rent) for a new bed allocation.
     *
     * @param BedAllocation $allocation
     * @return array<HostelInvoice>
     */
    public function generateInitialInvoicesForAllocation(BedAllocation $allocation): array
    {
        $allocation->loadMissing(['bed.room.floor.building', 'student']);
        $generatedInvoices = [];

        DB::transaction(function () use ($allocation, &$generatedInvoices) {
            // 1. Caution / Security Deposit Invoice (if applicable)
            if ($allocation->deposit_amount > 0) {
                $cautionCategory = HostelFeeCategory::firstOrCreate(
                    ['code' => 'CAUTION_DEPOSIT'],
                    [
                        'name' => 'Caution / Security Deposit (Refundable)',
                        'is_refundable' => true,
                        'is_recurring' => false,
                        'default_tax_percentage' => 0.00,
                        'gl_account_code' => 'LIAB-HSTL-DEP',
                        'is_active' => true,
                    ]
                );

                $depositInvoiceNumber = 'INV-HSTL-DEP-' . date('Y') . '-' . strtoupper(Str::random(6));

                $depositInvoice = HostelInvoice::create([
                    'invoice_number' => $depositInvoiceNumber,
                    'student_id' => $allocation->student_id,
                    'bed_allocation_id' => $allocation->id,
                    'academic_year' => $allocation->academic_year,
                    'billing_cycle' => 'one_time',
                    'period_start' => $allocation->allocation_date ?? Carbon::today(),
                    'period_end' => $allocation->allocation_date ?? Carbon::today(),
                    'due_date' => Carbon::parse($allocation->allocation_date ?? Carbon::today())->addDays(7),
                    'subtotal' => $allocation->deposit_amount,
                    'concession_amount' => 0.00,
                    'tax_amount' => 0.00,
                    'late_fee_amount' => 0.00,
                    'total_amount' => $allocation->deposit_amount,
                    'paid_amount' => 0.00,
                    'balance_amount' => $allocation->deposit_amount,
                    'status' => 'unpaid',
                    'notes' => 'Hostel Caution Deposit (Refundable upon exit clearance)',
                ]);

                HostelInvoiceItem::create([
                    'invoice_id' => $depositInvoice->id,
                    'fee_category_id' => $cautionCategory->id,
                    'description' => 'Refundable Caution / Security Deposit',
                    'unit_amount' => $allocation->deposit_amount,
                    'discount_amount' => 0.00,
                    'net_amount' => $allocation->deposit_amount,
                ]);

                $generatedInvoices[] = $depositInvoice;
            }

            // 2. Initial Month Fee Invoice
            $room = $allocation->bed?->room;
            $building = $room?->floor?->building;

            $structure = HostelFeeStructure::where('academic_year', $allocation->academic_year)
                ->where('is_active', true)
                ->where(function ($query) use ($building) {
                    $query->where('building_id', $building?->id)
                        ->orWhereNull('building_id');
                })
                ->where(function ($query) use ($room) {
                    $query->where('room_type', $room?->room_type)
                        ->orWhereNull('room_type');
                })
                ->where(function ($query) use ($room) {
                    $query->where('ac_type', $room?->ac_type)
                        ->orWhereNull('ac_type');
                })
                ->with('items.category')
                ->first();

            $allocDate = Carbon::parse($allocation->allocation_date ?? Carbon::today());
            $periodStart = $allocDate->copy()->startOfMonth();
            $periodEnd = $allocDate->copy()->endOfMonth();

            if ($structure && $structure->items->isNotEmpty()) {
                $invoiceNumber = 'INV-HSTL-' . $allocDate->format('Ym') . '-' . strtoupper(Str::random(6));

                $subtotal = 0;
                $itemsData = [];

                foreach ($structure->items as $sItem) {
                    // Do not duplicate caution deposit in recurring structure
                    if ($sItem->category?->code === 'CAUTION_DEPOSIT') {
                        continue;
                    }

                    $amount = (float) $sItem->amount;
                    if ($sItem->category?->code === 'ROOM_RENT' && $allocation->bed?->monthly_rent > 0) {
                        $amount = (float) $allocation->bed->monthly_rent;
                    }

                    $subtotal += $amount;
                    $itemsData[] = [
                        'fee_category_id' => $sItem->fee_category_id,
                        'description' => $sItem->category?->name ?? 'Hostel Fee',
                        'unit_amount' => $amount,
                        'discount_amount' => 0.00,
                        'net_amount' => $amount,
                    ];
                }

                if ($subtotal > 0) {
                    $rentInvoice = HostelInvoice::create([
                        'invoice_number' => $invoiceNumber,
                        'student_id' => $allocation->student_id,
                        'bed_allocation_id' => $allocation->id,
                        'academic_year' => $allocation->academic_year,
                        'billing_cycle' => $structure->billing_cycle ?? 'monthly',
                        'period_start' => $periodStart,
                        'period_end' => $periodEnd,
                        'due_date' => $allocDate->copy()->addDays(10),
                        'subtotal' => $subtotal,
                        'concession_amount' => 0.00,
                        'tax_amount' => 0.00,
                        'late_fee_amount' => 0.00,
                        'total_amount' => $subtotal,
                        'paid_amount' => 0.00,
                        'balance_amount' => $subtotal,
                        'status' => 'unpaid',
                        'notes' => 'Initial Admission Billing Period Invoice',
                    ]);

                    foreach ($itemsData as $itemData) {
                        $rentInvoice->items()->create($itemData);
                    }

                    $generatedInvoices[] = $rentInvoice;
                }
            }
        });

        return $generatedInvoices;
    }

    /**
     * Generate recurring monthly invoices for all active bed allocations in a given month.
     *
     * @param string $academicYear e.g. "2026-2027"
     * @param string $billingMonth e.g. "2026-11"
     * @return array
     */
    public function generateMonthlyInvoices(string $academicYear, string $billingMonth): array
    {
        $date = Carbon::createFromFormat('Y-m', $billingMonth)->startOfMonth();
        $periodStart = $date->copy()->startOfMonth()->toDateString();
        $periodEnd = $date->copy()->endOfMonth()->toDateString();
        $dueDate = $date->copy()->day(10)->toDateString();

        $activeAllocations = BedAllocation::where('status', 'active')
            ->where('academic_year', $academicYear)
            ->with(['bed.room.floor.building', 'student'])
            ->get();

        $generated = 0;
        $skipped = 0;
        $createdInvoices = [];

        foreach ($activeAllocations as $allocation) {
            // Check if monthly invoice already exists for this allocation and period
            $exists = HostelInvoice::where('bed_allocation_id', $allocation->id)
                ->where('period_start', $periodStart)
                ->where('billing_cycle', 'monthly')
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            $room = $allocation->bed?->room;
            $building = $room?->floor?->building;

            $structure = HostelFeeStructure::where('academic_year', $academicYear)
                ->where('is_active', true)
                ->where(function ($query) use ($building) {
                    $query->where('building_id', $building?->id)
                        ->orWhereNull('building_id');
                })
                ->where(function ($query) use ($room) {
                    $query->where('room_type', $room?->room_type)
                        ->orWhereNull('room_type');
                })
                ->where(function ($query) use ($room) {
                    $query->where('ac_type', $room?->ac_type)
                        ->orWhereNull('ac_type');
                })
                ->with('items.category')
                ->first();

            if (! $structure || $structure->items->isEmpty()) {
                $skipped++;
                continue;
            }

            DB::transaction(function () use (
                $allocation,
                $academicYear,
                $periodStart,
                $periodEnd,
                $dueDate,
                $structure,
                &$createdInvoices,
                &$generated
            ) {
                $invoiceNumber = 'INV-HSTL-' . Carbon::parse($periodStart)->format('Ym') . '-' . strtoupper(Str::random(6));

                $subtotal = 0;
                $items = [];

                foreach ($structure->items as $sItem) {
                    if ($sItem->is_optional || $sItem->category?->is_refundable) {
                        continue;
                    }

                    $amount = (float) $sItem->amount;
                    if ($sItem->category?->code === 'ROOM_RENT' && $allocation->bed?->monthly_rent > 0) {
                        $amount = (float) $allocation->bed->monthly_rent;
                    }

                    $subtotal += $amount;
                    $items[] = [
                        'fee_category_id' => $sItem->fee_category_id,
                        'description' => $sItem->category?->name . ' - ' . Carbon::parse($periodStart)->format('M Y'),
                        'unit_amount' => $amount,
                        'discount_amount' => 0.00,
                        'net_amount' => $amount,
                    ];
                }

                if ($subtotal > 0) {
                    $invoice = HostelInvoice::create([
                        'invoice_number' => $invoiceNumber,
                        'student_id' => $allocation->student_id,
                        'bed_allocation_id' => $allocation->id,
                        'academic_year' => $academicYear,
                        'billing_cycle' => 'monthly',
                        'period_start' => $periodStart,
                        'period_end' => $periodEnd,
                        'due_date' => $dueDate,
                        'subtotal' => $subtotal,
                        'concession_amount' => 0.00,
                        'tax_amount' => 0.00,
                        'late_fee_amount' => 0.00,
                        'total_amount' => $subtotal,
                        'paid_amount' => 0.00,
                        'balance_amount' => $subtotal,
                        'status' => 'unpaid',
                        'notes' => 'Automated Monthly Hostel Fee Bill for ' . Carbon::parse($periodStart)->format('F Y'),
                    ]);

                    foreach ($items as $item) {
                        $invoice->items()->create($item);
                    }

                    $createdInvoices[] = $invoice;
                    $generated++;
                }
            });
        }

        return [
            'generated_count' => $generated,
            'skipped_count' => $skipped,
            'invoices' => $createdInvoices,
        ];
    }

    /**
     * Process a payment against an invoice, record payment receipt, and update invoice status.
     *
     * @param HostelInvoice $invoice
     * @param array $paymentData
     * @return HostelPayment
     */
    public function processPayment(HostelInvoice $invoice, array $paymentData): HostelPayment
    {
        return DB::transaction(function () use ($invoice, $paymentData) {
            $amount = (float) ($paymentData['amount'] ?? 0);
            $paymentMethod = $paymentData['payment_method'] ?? 'online_gateway';
            $transactionRef = $paymentData['transaction_reference'] ?? null;
            $collectedBy = $paymentData['collected_by'] ?? auth()->id() ?? null;
            $notes = $paymentData['notes'] ?? null;
            $paymentDate = isset($paymentData['payment_date']) ? Carbon::parse($paymentData['payment_date']) : Carbon::now();
            $status = $paymentData['status'] ?? 'successful';

            // Generate unique receipt number
            $receiptNumber = 'REC-HSTL-' . date('Y') . '-' . strtoupper(Str::random(6));

            $payment = HostelPayment::create([
                'receipt_number' => $receiptNumber,
                'invoice_id' => $invoice->id,
                'student_id' => $invoice->student_id,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'transaction_reference' => $transactionRef,
                'payment_date' => $paymentDate,
                'status' => $status,
                'collected_by' => $collectedBy,
                'notes' => $notes,
            ]);

            if ($status === 'successful') {
                $newPaid = (float) $invoice->paid_amount + $amount;
                $newBalance = max(0, (float) $invoice->total_amount - $newPaid);

                $newStatus = 'unpaid';
                if ($newBalance <= 0) {
                    $newStatus = 'paid';
                } elseif ($newPaid > 0) {
                    $newStatus = 'partially_paid';
                }

                $invoice->update([
                    'paid_amount' => $newPaid,
                    'balance_amount' => $newBalance,
                    'status' => $newStatus,
                ]);
            }

            return $payment;
        });
    }

    /**
     * Apply late fee surcharge to overdue unpaid invoices past grace period (10 days).
     *
     * @param float $flatLateFee Default 200.00
     * @return int Number of invoices updated
     */
    public function applyLateFees(float $flatLateFee = 200.00): int
    {
        $graceThreshold = Carbon::today()->subDays(10)->toDateString();

        $overdueInvoices = HostelInvoice::whereIn('status', ['unpaid', 'partially_paid'])
            ->where('due_date', '<', $graceThreshold)
            ->where('late_fee_amount', '<=', 0)
            ->where('balance_amount', '>', 0)
            ->get();

        $count = 0;

        foreach ($overdueInvoices as $invoice) {
            DB::transaction(function () use ($invoice, $flatLateFee, &$count) {
                $lateFeeCategory = HostelFeeCategory::firstOrCreate(
                    ['code' => 'LATE_FEE'],
                    [
                        'name' => 'Late Fee Surcharge',
                        'is_refundable' => false,
                        'is_recurring' => false,
                        'default_tax_percentage' => 0.00,
                        'gl_account_code' => 'REV-HSTL-LATEFEE',
                        'is_active' => true,
                    ]
                );

                $newLateFee = $flatLateFee;
                $newTotal = (float) $invoice->total_amount + $newLateFee;
                $newBalance = (float) $invoice->balance_amount + $newLateFee;

                $invoice->update([
                    'late_fee_amount' => $newLateFee,
                    'total_amount' => $newTotal,
                    'balance_amount' => $newBalance,
                    'status' => 'overdue',
                ]);

                HostelInvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'fee_category_id' => $lateFeeCategory->id,
                    'description' => 'Overdue Late Payment Surcharge',
                    'unit_amount' => $newLateFee,
                    'discount_amount' => 0.00,
                    'net_amount' => $newLateFee,
                ]);

                $count++;
            });
        }

        return $count;
    }

    /**
     * Check if a bed allocation is eligible for Hostel No-Dues Clearance.
     *
     * @param BedAllocation $allocation
     * @return array
     */
    public function checkNoDuesClearance(BedAllocation $allocation): array
    {
        $pendingInvoices = HostelInvoice::where('bed_allocation_id', $allocation->id)
            ->whereIn('status', ['unpaid', 'partially_paid', 'overdue'])
            ->where('balance_amount', '>', 0)
            ->get();

        $totalUnpaidDues = (float) $pendingInvoices->sum('balance_amount');
        $cautionDepositPaid = (float) $allocation->deposit_amount;
        $netRefundable = max(0, $cautionDepositPaid - $totalUnpaidDues);

        return [
            'is_cleared' => ($totalUnpaidDues <= 0),
            'unpaid_dues' => $totalUnpaidDues,
            'caution_deposit_paid' => $cautionDepositPaid,
            'caution_deposit_refundable' => $netRefundable,
            'pending_invoices_count' => $pendingInvoices->count(),
            'pending_invoices' => $pendingInvoices->map(fn ($inv) => [
                'id' => $inv->id,
                'invoice_number' => $inv->invoice_number,
                'period' => $inv->period_start?->format('M Y'),
                'balance_amount' => (float) $inv->balance_amount,
                'status' => $inv->status,
            ])->toArray(),
        ];
    }
}
