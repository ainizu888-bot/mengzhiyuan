<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Commission;
use App\Models\Deposit;
use App\Models\FundFlow;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CommissionService
{
    protected array $commissionRates = [
        1 => 0.20,
        2 => 0.08,
        3 => 0.08,
        4 => 0.06,
        5 => 0.05,
        6 => 0.05,
        7 => 0.05,
    ];

    public function generateOnConfirmedDeposit(int $depositId, ?User $actor = null): void
    {
        $audit = app(AuditLogService::class);

        DB::transaction(function () use ($depositId, $actor, $audit) {
            $deposit = Deposit::where('status', 'confirmed')->with('user')->find($depositId);
            if (! $deposit) {
                throw new \RuntimeException('无效或状态错误的入金记录');
            }

            $user = $deposit->user;
            $agentService = new AgentService;
            $uplineChain = $agentService->getUplineChain($user->id, 7);
            $uplineIds = array_values(array_map(static fn ($item) => (int) $item['user']->id, $uplineChain));

            $totalCommission = 0.00;
            foreach ($this->commissionRates as $level => $rate) {
                $commissionAmount = round(300 * $rate, 2);
                $totalCommission = round($totalCommission + $commissionAmount, 2);

                $targetUser = null;
                foreach ($uplineChain as $item) {
                    if ($item['level'] === $level) {
                        $targetUser = $item['user'];
                        break;
                    }
                }

                $fallbackToPlatform = false;
                if (! $targetUser) {
                    $targetUser = $this->getPlatformAccount();
                    $fallbackToPlatform = true;
                }

                Commission::create([
                    'source_user_id' => $user->id,
                    'deposit_id' => $depositId,
                    'scheme_version' => 2,
                    'target_user_id' => $targetUser->id,
                    'level' => $level,
                    'amount' => $commissionAmount,
                    'status' => 'confirmed',
                ]);

                $asset = Asset::firstOrCreate(['user_id' => $targetUser->id]);
                $asset->increment('available_balance', $commissionAmount);
                $asset->increment('total_commission', $commissionAmount);
                $asset->increment('monthly_income', $commissionAmount);

                $audit->log($actor, 'commission.deposit.distributed', 'deposit', $depositId, [
                    'source_user_id' => $user->id,
                    'target_user_id' => $targetUser->id,
                    'level' => $level,
                    'rate' => $rate,
                    'base_amount' => 300.00,
                    'amount' => $commissionAmount,
                    'upline_ids' => $uplineIds,
                    'fallback_to_platform' => $fallbackToPlatform,
                ]);
            }

            FundFlow::create([
                'type' => 'commission',
                'direction' => 'expense',
                'amount' => $totalCommission,
                'source' => 'deposit_split',
                'related_id' => $depositId,
                'remark' => "入金#{$depositId} 分润池支出",
            ]);
            $audit->log($actor, 'fund.commission.expense', 'deposit', $depositId, [
                'amount' => $totalCommission,
            ]);
        });
    }

    protected function getPlatformAccount(): User
    {
        $platformUserId = (int) config('invite.platform_user_id', 1);
        $platform = User::find($platformUserId);
        if ($platform) {
            return $platform;
        }

        $fallback = User::where('invite_code', 'PLATFORM001')->first();
        if ($fallback) {
            return $fallback;
        }

        DB::table('users')->insert([
            'id' => $platformUserId,
            'name' => '梦之源平台',
            'email' => 'platform@dreamorigin.com',
            'password' => bcrypt('platform_2024'),
            'role' => 'admin',
            'inviter_id' => null,
            'invite_code' => 'PLATFORM001',
            'invite_path' => null,
            'direct_count' => 0,
            'trc20_wallet_address' => null,
            'is_activated' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::findOrFail($platformUserId);
    }
}
