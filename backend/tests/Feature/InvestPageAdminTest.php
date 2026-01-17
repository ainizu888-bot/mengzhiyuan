<?php

namespace Tests\Feature;

use App\Http\Middleware\JwtTokenAuth;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InvestPageAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_and_publish_invest_page(): void
    {
        $admin = User::create([
            'id' => 1,
            'name' => '梦之源平台',
            'email' => 'platform@dreamorigin.com',
            'password' => Hash::make('platform_2024'),
            'invite_code' => 'PLATFORM001',
            'direct_count' => 0,
            'is_activated' => true,
        ]);

        $this->withoutMiddleware(JwtTokenAuth::class);

        $payload = [
            'title' => '投资中心（静态）',
            'description' => '用于 SEO 的静态展示页',
            'hero_image' => null,
            'blocks_json' => [
                [
                    'type' => 'text',
                    'title' => '规则',
                    'text' => '平台预留 10%',
                    'order' => 1,
                ],
            ],
        ];

        $this->actingAs($admin)->putJson('/api/admin/invest-page', $payload)
            ->assertOk()
            ->assertJson(['code' => 0]);

        $this->actingAs($admin)->postJson('/api/admin/invest-page/publish')
            ->assertOk()
            ->assertJson(['code' => 0]);

        $res = $this->getJson('/api/invest-page');
        $res->assertOk();
        $res->assertHeader('Cache-Control', 'no-store');
        $res->assertJsonPath('code', 0);
        $res->assertJsonPath('data.title', '投资中心（静态）');

        $this->assertTrue(AuditLog::where('action', 'invest_page.saved')->exists());
        $this->assertTrue(AuditLog::where('action', 'invest_page.published')->exists());
    }
}

