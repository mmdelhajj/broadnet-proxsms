<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Services\Billing\BillingService;
use Illuminate\Console\Command;

class RenewSubscriptions extends Command
{
    protected $signature = 'subscriptions:renew';
    protected $description = 'Charge and renew due recurring subscriptions; expire those that cannot pay.';

    public function handle(BillingService $billing): int
    {
        $renewed = 0; $expired = 0;

        Subscription::with('plan', 'user')
            ->where('status', 'active')
            ->where('no_expiry', false)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->chunkById(200, function ($subs) use (&$renewed, &$expired, $billing) {
                foreach ($subs as $sub) {
                    $plan = $sub->plan;
                    if (! $plan || ! $sub->user) {
                        continue;
                    }
                    $price = (float) $plan->price;

                    // Free plans renew automatically; paid plans charge the balance.
                    if ($price <= 0 || $billing->charge($sub->user, $price, "Renew plan {$plan->name}", $sub)) {
                        $next = match ($plan->billing_cycle) {
                            'yearly' => now()->addYear(),
                            'onetime' => null,
                            default => now()->addMonth(),
                        };
                        if ($price > 0 && (float) $plan->included_credits > 0) {
                            $billing->topUp($sub->user, (float) $plan->included_credits, "Plan {$plan->name} credits");
                        }
                        $sub->update(['ends_at' => $next, 'status' => $next ? 'active' : 'expired']);
                        $renewed++;
                    } else {
                        $sub->update(['status' => 'expired']);
                        $expired++;
                    }
                }
            });

        $this->info("Renewed {$renewed}, expired {$expired} subscription(s).");
        return self::SUCCESS;
    }
}
