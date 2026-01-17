<?php

namespace App\Http\Controllers;

use App\Models\FundFlow;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function summary(Request $request)
    {
        $startupBalance = (float) FundFlow::where('type', 'startup')->where('direction', 'income')->sum('amount')
            - (float) FundFlow::where('type', 'startup')->where('direction', 'expense')->sum('amount');

        $charityBalance = (float) FundFlow::where('type', 'charity')->where('direction', 'income')->sum('amount')
            - (float) FundFlow::where('type', 'charity')->where('direction', 'expense')->sum('amount');

        $commissionBalance = (float) FundFlow::where('type', 'commission')->where('direction', 'income')->sum('amount')
            - (float) FundFlow::where('type', 'commission')->where('direction', 'expense')->sum('amount');

        $platformBalance = (float) FundFlow::where('type', 'platform')->where('direction', 'income')->sum('amount')
            - (float) FundFlow::where('type', 'platform')->where('direction', 'expense')->sum('amount');

        $reserveBalance = (float) FundFlow::where('type', 'reserve')->where('direction', 'income')->sum('amount')
            - (float) FundFlow::where('type', 'reserve')->where('direction', 'expense')->sum('amount');

        return ApiResponse::success([
            'user_id' => $request->user()->id,
            'is_activated' => (bool) $request->user()->is_activated,
            'startup_pool_balance' => round($startupBalance, 2),
            'charity_pool_balance' => round($charityBalance, 2),
            'commission_pool_balance' => round($commissionBalance, 2),
            'platform_retain_balance' => round($platformBalance, 2),
            'reserve_pool_balance' => round($reserveBalance, 2),
        ]);
    }
}
