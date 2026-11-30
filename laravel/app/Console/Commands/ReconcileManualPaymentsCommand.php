<?php

namespace App\Console\Commands;

use App\Services\BillingService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class ReconcileManualPaymentsCommand extends Command
{
    protected $signature = 'billing:reconcile-manual-payments {--date= : YYYY-MM-DD date to reconcile (defaults to today)}';

    protected $description = 'Daily reconciliation comparing submitted/verified/rejected manual payments against orders, wallet credits, and entitlements.';

    public function handle(BillingService $billing): int
    {
        $rawDate = $this->option('date');
        $date = is_string($rawDate) && trim($rawDate) !== '' ? Carbon::parse($rawDate) : now();

        $report = $billing->reconcileManualPayments($date);

        $this->info(sprintf(
            'Reconciled %s — total=%d verified=%d submitted=%d rejected=%d verified_poisha=%d anomalies=%d',
            $report['date'],
            $report['total_manual_payments'],
            $report['verified_count'],
            $report['submitted_count'],
            $report['rejected_count'],
            $report['verified_total_poisha'],
            $report['anomaly_count'],
        ));

        if ($report['anomaly_count'] > 0) {
            foreach ($report['anomalies'] as $anomaly) {
                $this->warn('Anomaly: '.json_encode($anomaly));
            }
        }

        return self::SUCCESS;
    }
}
