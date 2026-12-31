<?php

namespace App\Coding;

use App\Models\User;

class Exercises
{
    /** @return array<string,mixed> */
    public function resolve(User $user, string $kind, string $ref, string $task): array
    {
        abort_unless($kind==='drill' && $ref==='settlement' && $task==='guided',404);

        return [
            'title'=>'Settle a delivery shift', 'language'=>'python', 'track'=>'python',
            'problem'=>'A Davao dispatcher collected ₱850 and ₱420 and refunded ₱150. The ledger already signs refunds as negative. Add all events, deduct a flat ₱40 route fee once and print only the payout in whole pesos.',
            'starter'=>"events = [850, 420, -150]\nfee = 40\n# Calculate payout here\nprint(payout)",
            'expected'=>'1080',
            'hints'=>['Keep the sign of each event. One fee applies to the entire shift.','sum(events) adds every number, including the refund.','payout = sum(events) - ...'],
            'solution'=>"events = [850, 420, -150]\nfee = 40\npayout = sum(events) - fee\nprint(payout)",
            'why'=>'The signed balance is ₱1,120. Deducting ₱40 leaves ₱1,080. Subtracting the signed refund again would overpay the driver.',
        ];
    }
}
