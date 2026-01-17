<?php

namespace Tests\Feature;

use App\Http\Middleware\JwtTokenAuth;
use App\Models\Asset;
use App\Models\Commission;
use App\Models\Deposit;
use App\Models\FundFlow;
use App\Models\User;
use App\Support\ErrorCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DepositConfirmTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_confirm_deposit_creates_fund_flows_and_commissions(): void
    {
        $platform = User::create([
            'id' => 1,
            'name' => '梦之源平台',
            'email' => 'platform@dreamorigin.com',
            'password' => Hash::make('platform_2024'),
            'invite_code' => 'PLATFORM001',
            'direct_count' => 0,
            'is_activated' => true,
        ]);
        Asset::firstOrCreate(['user_id' => $platform->id]);

        $inviter = User::create([
            'name' => '邀请人',
            'email' => 'inviter@example.com',
            'password' => Hash::make('123456'),
            'inviter_id' => 1,
            'invite_code' => 'INVITER001',
            'invite_path' => '1',
            'direct_count' => 0,
            'is_activated' => true,
        ]);
        Asset::firstOrCreate(['user_id' => $inviter->id]);

        $depositor = User::create([
            'name' => '入金人',
            'email' => 'depositor@example.com',
            'password' => Hash::make('123456'),
            'inviter_id' => $inviter->id,
            'invite_code' => 'DEP001',
            'invite_path' => "1/{$inviter->id}",
            'direct_count' => 0,
            'is_activated' => false,
        ]);
        Asset::firstOrCreate(['user_id' => $depositor->id]);

        $deposit = Deposit::create([
            'user_id' => $depositor->id,
            'amount' => 300.00,
            'tx_hash' => 'TXHASH001',
            'status' => 'pending',
        ]);

        $this->withoutMiddleware(JwtTokenAuth::class);
        $res = $this->actingAs($platform)->postJson("/api/admin/deposits/{$deposit->id}/confirm");

        $res->assertOk();
        $res->assertJson([
            'code' => 0,
        ]);

        $deposit->refresh();
        $this->assertSame('confirmed', $deposit->status);
        $this->assertNotNull($deposit->confirmed_at);

        $depositor->refresh();
        $this->assertTrue((bool) $depositor->is_activated);

        $this->assertSame(5, FundFlow::where('related_id', $deposit->id)->count());
        $this->assertSame(7, Commission::where('source_user_id', $depositor->id)->count());

        $totalCommission = (float) Commission::where('source_user_id', $depositor->id)->sum('amount');
        $this->assertSame(171.00, round($totalCommission, 2));

        $inviterAsset = Asset::where('user_id', $inviter->id)->firstOrFail();
        $platformAsset = Asset::where('user_id', $platform->id)->firstOrFail();

        $this->assertSame(60.00, round((float) $inviterAsset->available_balance, 2));
        $this->assertSame(111.00, round((float) $platformAsset->available_balance, 2));
    }

    public function test_admin_confirm_deposit_is_idempotent(): void
    {
        $platform = User::create([
            'id' => 1,
            'name' => '梦之源平台',
            'email' => 'platform@dreamorigin.com',
            'password' => Hash::make('platform_2024'),
            'invite_code' => 'PLATFORM001',
            'direct_count' => 0,
            'is_activated' => true,
        ]);
        Asset::firstOrCreate(['user_id' => $platform->id]);

        $depositor = User::create([
            'name' => '入金人',
            'email' => 'depositor@example.com',
            'password' => Hash::make('123456'),
            'inviter_id' => 1,
            'invite_code' => 'DEP001',
            'invite_path' => '1',
            'direct_count' => 0,
            'is_activated' => false,
        ]);
        Asset::firstOrCreate(['user_id' => $depositor->id]);

        $deposit = Deposit::create([
            'user_id' => $depositor->id,
            'amount' => 300.00,
            'tx_hash' => 'TXHASH002',
            'status' => 'pending',
        ]);

        $this->withoutMiddleware(JwtTokenAuth::class);
        $this->actingAs($platform)->postJson("/api/admin/deposits/{$deposit->id}/confirm")->assertOk();

        $fundFlowCount = FundFlow::where('related_id', $deposit->id)->count();
        $commissionCount = Commission::where('source_user_id', $depositor->id)->count();

        $second = $this->actingAs($platform)->postJson("/api/admin/deposits/{$deposit->id}/confirm");
        $second->assertOk();
        $second->assertJson([
            'code' => ErrorCode::DEPOSIT_ALREADY_CONFIRMED,
        ]);

        $this->assertSame($fundFlowCount, FundFlow::where('related_id', $deposit->id)->count());
        $this->assertSame($commissionCount, Commission::where('source_user_id', $depositor->id)->count());
    }
}
