<?php

namespace App\Http\Controllers;

use App\Models\Deposit;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DepositController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tx_hash' => ['required', 'string', 'max:100', Rule::unique('deposits', 'tx_hash')],
            'proof_file' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
            'remark' => ['nullable', 'string'],
        ]);

        $audit = app(AuditLogService::class);
        $deposit = DB::transaction(function () use ($request, $validated) {
            $proofFilePath = null;
            if ($request->hasFile('proof_file')) {
                $proofFilePath = $request->file('proof_file')->store('proofs', 'public');
            }

            return Deposit::create([
                'user_id' => $request->user()->id,
                'amount' => 300.00,
                'tx_hash' => $validated['tx_hash'],
                'status' => 'pending',
                'proof_file' => $proofFilePath,
                'remark' => $validated['remark'] ?? null,
            ]);
        });

        $audit->log($request->user(), 'deposit.submitted', 'deposit', $deposit->id, [
            'tx_hash' => $deposit->tx_hash,
        ]);

        return ApiResponse::success([
            'deposit_id' => $deposit->id,
            'status' => $deposit->status,
        ], '入金提交成功，等待审核');
    }
}
