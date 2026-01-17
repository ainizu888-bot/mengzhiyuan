<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\ProjectPreInvestService;
use App\Support\ApiResponse;
use App\Support\ErrorCode;
use Illuminate\Http\Request;
use RuntimeException;

class AdminProjectInvestmentController extends Controller
{
    public function preInvest(int $id, Request $request, ProjectPreInvestService $service, AuditLogService $audit)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        try {
            $project = $service->preInvestFromStartupPool($id, (float) $validated['amount'], $request->user());
        } catch (RuntimeException $e) {
            $code = (int) $e->getMessage();
            if ($code === ErrorCode::NOT_FOUND) {
                return ApiResponse::error(ErrorCode::NOT_FOUND, '项目不存在');
            }
            if ($code === ErrorCode::PROJECT_PRE_INVEST_INSUFFICIENT_POOL) {
                return ApiResponse::error(ErrorCode::PROJECT_PRE_INVEST_INSUFFICIENT_POOL, '创业池余额不足');
            }
            if ($code === ErrorCode::PROJECT_PRE_INVEST_INVALID) {
                return ApiResponse::error(ErrorCode::PROJECT_PRE_INVEST_INVALID, '预投金额不合法');
            }

            return ApiResponse::error(ErrorCode::INTERNAL_ERROR, '服务器繁忙，请稍后重试');
        }

        $audit->log($request->user(), 'project.pre_invest', 'project', $id, [
            'project_id' => $project->id,
            'amount' => (float) $validated['amount'],
        ]);

        return ApiResponse::success([
            'project' => $project,
        ], '预投成功');
    }
}

