<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\FundFlow;
use App\Models\Project;
use App\Models\ProjectProfit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProjectProfitService
{
    protected array $uplineRates = [
        1 => 0.10,
        2 => 0.06,
        3 => 0.05,
        4 => 0.03,
        5 => 0.03,
        6 => 0.03,
        7 => 0.03,
        8 => 0.02,
        9 => 0.02,
    ];

    public function settle(int $projectId, float $profitAmount, ?User $actor = null): ProjectProfit
    {
        if ($profitAmount <= 0) {
            throw new \InvalidArgumentException('profit_amount 无效');
        }

        $audit = app(AuditLogService::class);

        return DB::transaction(function () use ($projectId, $profitAmount, $actor, $audit) {
            $project = Project::with('owner')->lockForUpdate()->find($projectId);
            if (! $project) {
                abort(404);
            }

            $existing = ProjectProfit::where('project_id', $projectId)->first();
            if ($existing) {
                return $existing;
            }

            $profitAmount = round($profitAmount, 2);

            $owner = $project->owner;
            if (! $owner) {
                abort(404);
            }

            $ownerAmount = round($profitAmount * 0.50, 2);
            $uplineTotalAmount = round($profitAmount * 0.37, 2);
            $startupAmount = round($profitAmount * 0.10, 2);
            $charityAmount = round($profitAmount * 0.03, 2);

            $ownerAsset = Asset::firstOrCreate(['user_id' => $owner->id]);
            $ownerAsset->increment('available_balance', $ownerAmount);
            $ownerAsset->increment('monthly_income', $ownerAmount);

            $agentService = new AgentService;
            $uplineChain = $agentService->getUplineChain($owner->id, 9);
            $uplineIds = array_values(array_map(static fn ($item) => (int) $item['user']->id, $uplineChain));

            $uplineItems = [];
            $actualUplineSum = 0.00;

            foreach ($this->uplineRates as $level => $rate) {
                $amount = round($profitAmount * $rate, 2);
                $actualUplineSum = round($actualUplineSum + $amount, 2);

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

                $asset = Asset::firstOrCreate(['user_id' => $targetUser->id]);
                $asset->increment('available_balance', $amount);
                $asset->increment('monthly_income', $amount);

                $uplineItems[] = [
                    'level' => $level,
                    'rate' => $rate,
                    'amount' => $amount,
                    'target_user_id' => $targetUser->id,
                    'fallback_to_platform' => $fallbackToPlatform,
                ];

                $audit->log($actor, 'project.profit.upline.distributed', 'project', $projectId, [
                    'project_id' => $projectId,
                    'owner_user_id' => $owner->id,
                    'profit_amount' => $profitAmount,
                    'level' => $level,
                    'rate' => $rate,
                    'amount' => $amount,
                    'target_user_id' => $targetUser->id,
                    'upline_ids' => $uplineIds,
                    'fallback_to_platform' => $fallbackToPlatform,
                ]);
            }

            $platformExtra = round($uplineTotalAmount - $actualUplineSum, 2);
            if ($platformExtra > 0) {
                $platform = $this->getPlatformAccount();
                $asset = Asset::firstOrCreate(['user_id' => $platform->id]);
                $asset->increment('available_balance', $platformExtra);
                $asset->increment('monthly_income', $platformExtra);

                $uplineItems[] = [
                    'level' => 0,
                    'rate' => null,
                    'amount' => $platformExtra,
                    'target_user_id' => $platform->id,
                    'fallback_to_platform' => true,
                    'reason' => 'rate_rounding_or_gap',
                ];

                $audit->log($actor, 'project.profit.upline.gap_to_platform', 'project', $projectId, [
                    'project_id' => $projectId,
                    'amount' => $platformExtra,
                ]);
            }

            $allocated = round($ownerAmount + $actualUplineSum + $platformExtra + $startupAmount + $charityAmount, 2);
            $remainder = round($profitAmount - $allocated, 2);
            if ($remainder !== 0.0) {
                $platform = $this->getPlatformAccount();
                $asset = Asset::firstOrCreate(['user_id' => $platform->id]);
                $asset->increment('available_balance', $remainder);
                $asset->increment('monthly_income', $remainder);

                $audit->log($actor, 'project.profit.rounding_to_platform', 'project', $projectId, [
                    'project_id' => $projectId,
                    'amount' => $remainder,
                ]);

                $uplineItems[] = [
                    'level' => 0,
                    'rate' => null,
                    'amount' => $remainder,
                    'target_user_id' => $platform->id,
                    'fallback_to_platform' => true,
                    'reason' => 'rounding_remainder',
                ];
            }

            FundFlow::create([
                'type' => 'startup',
                'direction' => 'income',
                'amount' => $startupAmount,
                'source' => 'project_profit',
                'related_id' => $projectId,
                'remark' => "项目#{$projectId} 利润注入创业预备池",
            ]);
            $audit->log($actor, 'fund.project_profit.startup', 'project', $projectId, [
                'rate' => 0.10,
                'amount' => $startupAmount,
                'profit_amount' => $profitAmount,
            ]);

            FundFlow::create([
                'type' => 'charity',
                'direction' => 'income',
                'amount' => $charityAmount,
                'source' => 'project_profit',
                'related_id' => $projectId,
                'remark' => "项目#{$projectId} 利润注入慈善基金",
            ]);
            $audit->log($actor, 'fund.project_profit.charity', 'project', $projectId, [
                'rate' => 0.03,
                'amount' => $charityAmount,
                'profit_amount' => $profitAmount,
            ]);

            $distribution = [
                'profit_amount' => $profitAmount,
                'owner' => [
                    'user_id' => $owner->id,
                    'rate' => 0.50,
                    'amount' => $ownerAmount,
                ],
                'upline' => [
                    'target_total_rate' => 0.37,
                    'target_total_amount' => $uplineTotalAmount,
                    'items' => $uplineItems,
                ],
                'startup_pool' => [
                    'rate' => 0.10,
                    'amount' => $startupAmount,
                ],
                'charity_pool' => [
                    'rate' => 0.03,
                    'amount' => $charityAmount,
                ],
            ];

            $settled = ProjectProfit::create([
                'project_id' => $projectId,
                'profit_amount' => $profitAmount,
                'settled_at' => now(),
                'distribution_json' => $distribution,
            ]);

            $audit->log($actor, 'project.profit.settled', 'project', $projectId, $distribution);

            return $settled;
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
