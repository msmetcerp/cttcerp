<?php

namespace App\Console\Commands;

use App\Services\HostelBillingService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateHostelInvoices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hostel:generate-invoices
                            {--academic-year= : Academic year (e.g. 2026-2027)}
                            {--month= : Billing month in YYYY-MM format (e.g. 2026-11)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate recurring monthly hostel fee invoices for all active student bed allocations';

    /**
     * Execute the console command.
     */
    public function handle(HostelBillingService $billingService): int
    {
        $now = Carbon::now();
        $academicYear = $this->option('academic-year') ?? ($now->month >= 6 ? $now->year . '-' . ($now->year + 1) : ($now->year - 1) . '-' . $now->year);
        $month = $this->option('month') ?? $now->format('Y-m');

        $this->info("Starting Hostel Invoice Generation for {$academicYear}, Billing Month: {$month}...");

        $result = $billingService->generateMonthlyInvoices($academicYear, $month);

        $this->info("Completed successfully!");
        $this->table(
            ['Metric', 'Count'],
            [
                ['Invoices Generated', $result['generated_count']],
                ['Skipped (Existing / No Fee Structure)', $result['skipped_count']],
            ]
        );

        return self::SUCCESS;
    }
}
