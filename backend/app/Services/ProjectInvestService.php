<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Project;
use App\Models\ProjectInvestment;
use App\Models\User;
use App\Support\ErrorCode;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProjectInvestService
{
    public function investFromUserBalance(int $projectId, float $amount, User $user): Project
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new RuntimeException((string) ErrorCode::PROJECT_INVEST_INVALID);
        }

        return DB::transaction(function () use ($projectId, $amount, $user) {
            $project = Project::whereKey($projectId)->lockForUpdate()->first();
            if (! $project) {
                throw new RuntimeException((string) ErrorCode::NOT_FOUND);
            }

            $allowedStatuses = ['approved', 'in_progress'];
            if (! $project->public_visible || ! in_array($project->status, $allowedStatuses, true)) {
                throw new RuntimeException((string) ErrorCode::PROJECT_INVEST_NOT_ALLOWED);
            }

            $approvedAmount = (float) $project->approved_amount;
            $preInvested = (float) $project->pre_invested_amount;
            if ($approvedAmount <= 0) {
                throw new RuntimeException((string) ErrorCode::PROJECT_INVEST_INVALID);
            }
            if ($preInvested + $amount > $approvedAmount + 0.00001) {
                throw new RuntimeException((string) ErrorCode::PROJECT_INVEST_INVALID);
            }

            $asset = Asset::where('user_id', $user->id)->lockForUpdate()->first();
            if (! $asset) {
                $asset = Asset::create(['user_id' => $user->id]);
                $asset->refresh();
                $asset = Asset::where('user_id', $user->id)->lockForUpdate()->first();
            }

            $available = (float) $asset->available_balance;
            if ($available + 0.00001 < $amount) {
                throw new RuntimeException((string) ErrorCode::PROJECT_INVEST_INSUFFICIENT_BALANCE);
            }

            $asset->available_balance = $available - $amount;
            $asset->monthly_expense = ((float) $asset->monthly_expense) + $amount;
            $asset->save();

            ProjectInvestment::create([
                'project_id' => $project->id,
                'investor_user_id' => $user->id,
                'source' => 'user_balance',
                'amount' => $amount,
                'status' => 'confirmed',
                'remark' => 'user_balance_invest',
            ]);

            $project->pre_invested_amount = $preInvested + $amount;
            $project->save();

            return $project;
        });
    }
}

