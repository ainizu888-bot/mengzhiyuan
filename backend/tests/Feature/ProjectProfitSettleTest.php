<?php

namespace Tests\Feature;

use App\Http\Middleware\JwtTokenAuth;
use App\Models\Asset;
use App\Models\FundFlow;
use App\Models\Project;
use App\Models\ProjectProfit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProjectProfitSettleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_settle_project_profit_and_distribute(): void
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

        $owner = User::create([
            'name' => '项目发起人',
            'email' => 'owner@example.com',
            'password' => Hash::make('123456'),
            'inviter_id' => $inviter->id,
            'invite_code' => 'OWNER001',
            'invite_path' => "1/{$inviter->id}",
            'direct_count' => 0,
            'is_activated' => true,
        ]);
        Asset::firstOrCreate(['user_id' => $owner->id]);

        $project = Project::create([
            'owner_user_id' => $owner->id,
            'name' => '测试项目',
            'description' => '测试项目描述',
            'status' => 'approved',
            'approved_amount' => 1000.00,
            'pre_invested_amount' => 1000.00,
            'progress_percent' => 100,
            'public_visible' => true,
        ]);

        $this->withoutMiddleware(JwtTokenAuth::class);
        $res = $this->actingAs($platform)->postJson("/api/admin/projects/{$project->id}/profits/settle", [
            'profit_amount' => 1000.00,
        ]);

        $res->assertOk();
        $res->assertJson([
            'code' => 0,
        ]);

        $projectProfit = ProjectProfit::where('project_id', $project->id)->firstOrFail();
        $this->assertSame(1000.00, round((float) $projectProfit->profit_amount, 2));

        $ownerAsset = Asset::where('user_id', $owner->id)->firstOrFail();
        $inviterAsset = Asset::where('user_id', $inviter->id)->firstOrFail();
        $platformAsset = Asset::where('user_id', $platform->id)->firstOrFail();

        $this->assertSame(500.00, round((float) $ownerAsset->available_balance, 2));
        $this->assertSame(100.00, round((float) $inviterAsset->available_balance, 2));
        $this->assertSame(270.00, round((float) $platformAsset->available_balance, 2));

        $this->assertSame(2, FundFlow::where('source', 'project_profit')->where('related_id', $project->id)->count());
        $startupFlow = FundFlow::where('source', 'project_profit')->where('related_id', $project->id)->where('type', 'startup')->firstOrFail();
        $charityFlow = FundFlow::where('source', 'project_profit')->where('related_id', $project->id)->where('type', 'charity')->firstOrFail();
        $this->assertSame(100.00, round((float) $startupFlow->amount, 2));
        $this->assertSame(30.00, round((float) $charityFlow->amount, 2));
    }
}
