<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\FundFlow;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FundPoolService
{
    protected array $splitConfig = [
        'startup' => 0.30,
        'charity' => 0.03,
        'commission' => 0.57,
        'platform' => 0.10,
    ];

    public function splitDepositFunds(int $depositId, ?User $actor = null): void
    {
        $audit = app(AuditLogService::class);

        DB::transaction(function () use ($depositId, $actor, $audit) {
            $deposit = Deposit::where('status', 'confirmed')->find($depositId);
            if (! $deposit) {
                throw new \RuntimeException('无效或状态错误的入金记录');
            }

            $amount = (float) $deposit->amount;

            $startupAmount = round($amount * $this->splitConfig['startup'], 2);
            FundFlow::create([
                'type' => 'startup',
                'direction' => 'income',
                'amount' => $startupAmount,
                'source' => 'deposit_split',
                'related_id' => $depositId,
                'remark' => "入金#{$depositId} 创业池收入",
            ]);
            $audit->log($actor, 'fund.split.startup', 'deposit', $depositId, [
                'rate' => $this->splitConfig['startup'],
                'amount' => $startupAmount,
                'base_amount' => $amount,
            ]);

            $charityAmount = round($amount * $this->splitConfig['charity'], 2);
            FundFlow::create([
                'type' => 'charity',
                'direction' => 'income',
                'amount' => $charityAmount,
                'source' => 'deposit_split',
                'related_id' => $depositId,
                'remark' => "入金#{$depositId} 慈善池收入",
            ]);
            $audit->log($actor, 'fund.split.charity', 'deposit', $depositId, [
                'rate' => $this->splitConfig['charity'],
                'amount' => $charityAmount,
                'base_amount' => $amount,
            ]);

            $commissionAmount = round($amount * $this->splitConfig['commission'], 2);
            FundFlow::create([
                'type' => 'commission',
                'direction' => 'income',
                'amount' => $commissionAmount,
                'source' => 'deposit_split',
                'related_id' => $depositId,
                'remark' => "入金#{$depositId} 分润池收入",
            ]);
            $audit->log($actor, 'fund.split.commission', 'deposit', $depositId, [
                'rate' => $this->splitConfig['commission'],
                'amount' => $commissionAmount,
                'base_amount' => $amount,
            ]);

            $platformAmount = round($amount * $this->splitConfig['platform'], 2);
            FundFlow::create([
                'type' => 'platform',
                'direction' => 'income',
                'amount' => $platformAmount,
                'source' => 'deposit_split',
                'related_id' => $depositId,
                'remark' => "入金#{$depositId} 平台留存",
            ]);
            $audit->log($actor, 'fund.split.platform', 'deposit', $depositId, [
                'rate' => $this->splitConfig['platform'],
                'amount' => $platformAmount,
                'base_amount' => $amount,
            ]);
        });
    }
}
