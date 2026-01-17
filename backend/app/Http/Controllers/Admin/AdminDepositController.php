<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Deposit;
use App\Services\AuditLogService;
use App\Services\CommissionService;
use App\Services\FundPoolService;
use App\Support\ApiResponse;
use App\Support\ErrorCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDepositController extends Controller
{
    public function confirm(int $id, Request $request, FundPoolService $fundPoolService, CommissionService $commissionService)
    {
        $audit = app(AuditLogService::class);
        $result = DB::transaction(function () use ($id, $fundPoolService, $commissionService, $request) {
            $deposit = Deposit::whereKey($id)->lockForUpdate()->first();
            if (! $deposit) {
                return ApiResponse::error(ErrorCode::NOT_FOUND, '入金记录不存在');
            }

            if ($deposit->status === 'confirmed') {
                return ApiResponse::error(ErrorCode::DEPOSIT_ALREADY_CONFIRMED, '入金已确认');
            }

            if ($deposit->status !== 'pending') {
                return ApiResponse::error(ErrorCode::DEPOSIT_INVALID_STATUS, '入金状态不可确认');
            }

            if ((float) $deposit->amount !== 300.00) {
                return ApiResponse::error(ErrorCode::DEPOSIT_AMOUNT_INVALID, '入金金额必须为 300');
            }

            $deposit->status = 'confirmed';
            $deposit->confirmed_at = now();
            $deposit->save();

            $user = $deposit->user()->lockForUpdate()->first();
            if ($user && ! $user->is_activated) {
                $user->is_activated = true;
                $user->save();
            }

            if ($user) {
                $asset = Asset::firstOrCreate(['user_id' => $user->id]);
                $asset->last_deposit_at = now();
                $asset->save();
            }

            $fundPoolService->splitDepositFunds($deposit->id, $request->user());
            $commissionService->generateOnConfirmedDeposit($deposit->id, $request->user());

            return ApiResponse::success([
                'deposit_id' => $deposit->id,
            ], '入金确认成功，已触发分润与资金拆分');
        });

        if ($result->getData(true)['code'] === 0) {
            $audit->log($request->user(), 'deposit.confirmed', 'deposit', $id);
        }

        return $result;
    }
}
