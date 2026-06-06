<?php

namespace App\Services\Billing;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Balance/credit billing. All mutations go through a row-level lock + DB
 * transaction so concurrent campaign workers can never corrupt the balance
 * or double-charge.
 */
class BillingService
{
    public function balance(User $user): float
    {
        return (float) $user->accountOwner()->balance;
    }

    public function hasBalance(User $user, float $amount): bool
    {
        return $this->balance($user) >= $amount;
    }

    /**
     * Atomically debit the account. Returns false (no debit) on insufficient funds.
     */
    public function charge(User $user, float $amount, string $description = '', $reference = null): bool
    {
        if ($amount <= 0) {
            return true; // nothing to charge (e.g. sandbox at cost 0)
        }

        $ownerId = $user->accountOwnerId();

        return DB::transaction(function () use ($ownerId, $amount, $description, $reference) {
            /** @var User $owner */
            $owner = User::query()->lockForUpdate()->find($ownerId);
            if (! $owner || (float) $owner->balance < $amount) {
                return false;
            }

            $before = (float) $owner->balance;
            $owner->decrement('balance', $amount);
            $this->record($owner, 'charge', -$amount, $description, $reference);

            // Notify once, when the balance first crosses the low threshold.
            $threshold = (float) \App\Models\Setting::get('low_balance_threshold', 5);
            $after = $before - $amount;
            if ($threshold > 0 && $before >= $threshold && $after < $threshold) {
                try {
                    $owner->notify(new \App\Notifications\LowBalanceNotification($after));
                } catch (\Throwable) {
                    // ignore mail failures
                }
            }

            return true;
        });
    }

    public function topUp(User $user, float $amount, string $description = 'Top-up', $reference = null): Transaction
    {
        $ownerId = $user->accountOwnerId();

        return DB::transaction(function () use ($ownerId, $amount, $description, $reference) {
            /** @var User $owner */
            $owner = User::query()->lockForUpdate()->find($ownerId);
            $owner->increment('balance', $amount);

            return $this->record($owner, 'topup', $amount, $description, $reference);
        });
    }

    public function refund(User $user, float $amount, string $description = 'Refund', $reference = null): Transaction
    {
        $ownerId = $user->accountOwnerId();

        return DB::transaction(function () use ($ownerId, $amount, $description, $reference) {
            /** @var User $owner */
            $owner = User::query()->lockForUpdate()->find($ownerId);
            $owner->increment('balance', $amount);

            return $this->record($owner, 'refund', $amount, $description, $reference);
        });
    }

    /**
     * Transfer credits from one account to another (atomic; fee retained by system).
     * Returns false on insufficient balance.
     */
    public function transfer(User $from, User $to, float $amount, float $fee = 0, string $note = ''): bool
    {
        if ($amount <= 0) {
            return false;
        }
        if ($from->accountOwnerId() === $to->accountOwnerId()) {
            return false; // no self-transfer
        }

        return DB::transaction(function () use ($from, $to, $amount, $fee, $note) {
            $total = $amount + max(0, $fee);
            if (! $this->charge($from, $total, 'Credit transfer to '.$to->email.($note ? " — {$note}" : ''))) {
                return false;
            }
            $this->topUp($to, $amount, 'Credit transfer from '.$from->email.($note ? " — {$note}" : ''));

            \App\Models\CreditTransfer::create([
                'from_user_id' => $from->accountOwnerId(),
                'to_user_id' => $to->accountOwnerId(),
                'amount' => $amount,
                'fee' => max(0, $fee),
                'note' => $note ?: null,
            ]);

            return true;
        });
    }

    protected function record(User $owner, string $type, float $amount, string $description, $reference): Transaction
    {
        $data = [
            'type' => $type,
            'amount' => $amount,
            'balance_after' => (float) $owner->fresh()->balance,
            'description' => $description,
        ];

        if ($reference instanceof \Illuminate\Database\Eloquent\Model) {
            $data['reference_type'] = $reference->getMorphClass();
            $data['reference_id'] = $reference->getKey();
        }

        return $owner->transactions()->create($data);
    }
}
