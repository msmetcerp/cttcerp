<?php

namespace App\Console\Commands;

use App\Services\HostelBillingService;
use Illuminate\Console\Command;

class CalculateHostelLateFees extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hostel:calculate-late-fees
                            {--fee=200.00 : Flat late fee surcharge amount}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scan overdue hostel invoices past grace period and apply late fee surcharges';

    /**
     * Execute the console command.
     */
    public function handle(HostelBillingService $billingService): int
    {
        $lateFee = (float) $this->option('fee');

        $this->info("Scanning overdue hostel invoices past grace period (10 days)...");

        $count = $billingService->applyLateFees($lateFee);

        $this->info("Late fee calculation complete.");
        $this->line("<fg=green>Total Overdue Invoices Updated with Late Fee:</> {$count}");

        return self::SUCCESS;
    }
}
