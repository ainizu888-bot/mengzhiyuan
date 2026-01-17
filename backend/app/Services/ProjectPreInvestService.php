<?php

namespace App\Services;

use App\Models\FundFlow;
use App\Models\Project;
use App\Models\ProjectInvestment;
use App\Models\User;
use App\Support\ErrorCode;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProjectPreInvestService
{
    public function preInvestFromStartupPool(int $projectId, float $amount, User $operator): Project
    {
        if ($amount <= 0) {
            throw new RuntimeException((string) ErrorCode::PROJECT_PRE_INVEST_INVALID);
        }

        return DB::transaction(function () use ($projectId, $amount, $operator) {
            $project = Project::whereKey($projectId)->lockForUpdate()->first();
            if (! $project) {
                throw new RuntimeException((string) ErrorCode::NOT_FOUND);
            }

            $approvedAmount = (float) $project->approved_amount;
            $preInvested = (float) $project->pre_invested_amount;
            if ($approvedAmount <= 0) {
                throw new RuntimeException((string) ErrorCode::PROJECT_PRE_INVEST_INVALID);
            }
            if ($preInvested + $amount > $approvedAmount + 0.00001) {
                throw new RuntimeException((string) ErrorCode::PROJECT_PRE_INVEST_INVALID);
            }

            $startupIncome = (float) FundFlow::query()
                ->where('type', 'startup')
                ->where('direction', 'income')
                ->sum('amount');

            $startupExpense = (float) FundFlow::query()
                ->where('type', 'startup')
                ->where('direction', 'expense')
                ->sum('amount');

            $startupBalance = $startupIncome - $startupExpense;
            if ($startupBalance + 0.00001 < $amount) {
                throw new RuntimeException((string) ErrorCode::PROJECT_PRE_INVEST_INSUFFICIENT_POOL);
            }

            $platformUserId = (int) config('invite.platform_user_id', 1);

            ProjectInvestment::create([
                'project_id' => $project->id,
                'investor_user_id' => $platformUserId,
                'source' => 'startup_pool',
                'amount' => $amount,
                'status' => 'confirmed',
                'remark' => 'startup_pool_pre_invest by user_id='.$operator->id,
            ]);

            FundFlow::create([
                'type' => 'startup',
                'direction' => 'expense',
                'amount' => $amount,
                'source' => 'project_pre_invest',
                'related_id' => $project->id,
                'remark' => 'project_id='.$project->id,
            ]);

            $project->pre_invested_amount = $preInvested + $amount;
            $project->save();

            return $project;
        });
    }
}

