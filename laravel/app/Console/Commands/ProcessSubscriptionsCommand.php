<?php

namespace App\Console\Commands;

use App\Services\BillingService;
use Illuminate\Console\Command;

class ProcessSubscriptionsCommand extends Command
{
    protected $signature = 'billing:process-subscriptions';

    protected $description = 'Daily LearnVow Premium lifecycle job: wallet auto-renew with consent, 3d/1d reminders, 3-day grace, and downgrade to Free.';

    public function handle(BillingService $billing): int
    {
        $summary = $billing->processDailySubscriptionLifecycle();

        $this->info(sprintf(
            'Processed subscriptions — wallet_renewed=%d reminders_3d=%d reminders_1d=%d entered_grace=%d downgraded=%d',
            $summary['wallet_renewed'],
            $summary['reminders_3d'],
            $summary['reminders_1d'],
            $summary['entered_grace'],
            $summary['downgraded_to_free'],
        ));

        return self::SUCCESS;
    }
}
