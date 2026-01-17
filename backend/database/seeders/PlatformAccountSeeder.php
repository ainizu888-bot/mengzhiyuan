<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PlatformAccountSeeder extends Seeder
{
    public function run(): void
    {
        $platform = User::firstOrCreate(
            ['id' => 1],
            [
                'name' => '梦之源平台',
                'email' => 'platform@dreamorigin.com',
                'password' => Hash::make('platform_2024'),
                'role' => 'admin',
                'inviter_id' => null,
                'invite_code' => 'PLATFORM001',
                'invite_path' => null,
                'direct_count' => 0,
                'trc20_wallet_address' => null,
                'is_activated' => true,
            ],
        );

        if ((string) ($platform->role ?? '') !== 'admin') {
            $platform->forceFill(['role' => 'admin'])->save();
        }

        Asset::firstOrCreate(['user_id' => $platform->id]);
    }
}
