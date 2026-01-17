<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ProjectProfitService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class AdminProjectProfitController extends Controller
{
    public function settle(int $id, Request $request, ProjectProfitService $projectProfitService)
    {
        $validated = $request->validate([
            'profit_amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        $profit = $projectProfitService->settle($id, (float) $validated['profit_amount'], $request->user());

        return ApiResponse::success([
            'project_profit' => $profit,
        ], '项目利润结算成功');
    }
}
