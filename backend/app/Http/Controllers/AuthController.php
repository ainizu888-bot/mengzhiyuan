<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\ErrorCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:255'],
            'invite_code' => ['required', 'string', 'max:20'],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $inviter = User::where('invite_code', $validated['invite_code'])->lockForUpdate()->first();
            if (! $inviter) {
                return null;
            }

            $directMax = (int) config('invite.direct_max', 5);
            $platformUnlimited = (bool) config('invite.platform_unlimited', true);
            $platformUserId = (int) config('invite.platform_user_id', 1);

            if (! ($platformUnlimited && (int) $inviter->id === $platformUserId) && (int) $inviter->direct_count >= $directMax) {
                return false;
            }

            $inviteCode = $this->generateInviteCode();

            $invitePath = trim((string) $inviter->invite_path, '/');
            $invitePath = $invitePath === '' ? (string) $inviter->id : ($invitePath.'/'.$inviter->id);

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'user',
                'inviter_id' => $inviter->id,
                'invite_code' => $inviteCode,
                'invite_path' => $invitePath,
                'direct_count' => 0,
                'is_activated' => false,
            ]);

            $inviter->increment('direct_count');
            Asset::firstOrCreate(['user_id' => $user->id]);

            return $user;
        });

        if ($user === null) {
            return ApiResponse::error(ErrorCode::INVALID_INVITE_CODE, '邀请码无效');
        }
        if ($user === false) {
            return ApiResponse::error(ErrorCode::INVITE_DIRECT_LIMIT, '该邀请码直推人数已达上限');
        }

        return ApiResponse::success([
            'user' => $user,
        ], '注册成功');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $token = auth('api')->attempt([
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        if (! $token) {
            return ApiResponse::error(ErrorCode::AUTH_FAILED, '邮箱或密码错误');
        }

        return ApiResponse::success([
            'token' => $token,
            'user' => auth('api')->user(),
        ], '登录成功');
    }

    public function me(Request $request)
    {
        return ApiResponse::success([
            'user' => $request->user(),
        ]);
    }

    public function logout()
    {
        $token = JWTAuth::getToken();
        if ($token) {
            JWTAuth::invalidate($token);
        }

        return ApiResponse::success(null, '已退出登录');
    }

    private function generateInviteCode(): string
    {
        do {
            $code = strtoupper(Str::random(10));
        } while (User::where('invite_code', $code)->exists());

        return $code;
    }
}
