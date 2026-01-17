<?php

namespace App\Http\Controllers;

use App\Services\ProjectInvestService;
use App\Support\ApiResponse;
use App\Support\ErrorCode;
use Illuminate\Http\Request;
use RuntimeException;

class ProjectInvestmentController extends Controller
{
    public function invest(int $id, Request $request, ProjectInvestService $service)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        try {
            $project = $service->investFromUserBalance($id, (float) $validated['amount'], $request->user());
        } catch (RuntimeException $e) {
            $code = (int) $e->getMessage();
            if ($code === ErrorCode::NOT_FOUND) {
                return ApiResponse::error(ErrorCode::NOT_FOUND, '项目不存在');
            }
            if ($code === ErrorCode::PROJECT_INVEST_INSUFFICIENT_BALANCE) {
                return ApiResponse::error(ErrorCode::PROJECT_INVEST_INSUFFICIENT_BALANCE, '余额不足');
            }
            if ($code === ErrorCode::PROJECT_INVEST_NOT_ALLOWED) {
                return ApiResponse::error(ErrorCode::PROJECT_INVEST_NOT_ALLOWED, '该项目暂不可投资');
            }
            if ($code === ErrorCode::PROJECT_INVEST_INVALID) {
                return ApiResponse::error(ErrorCode::PROJECT_INVEST_INVALID, '投资金额不合法');
            }

            return ApiResponse::error(ErrorCode::INTERNAL_ERROR, '服务器繁忙，请稍后重试');
        }

        return ApiResponse::success([
            'project' => $project,
        ], '投资成功');
    }
}

