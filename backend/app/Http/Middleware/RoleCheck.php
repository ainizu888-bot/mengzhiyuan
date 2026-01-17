<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use App\Support\ErrorCode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleCheck
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        if (! $user) {
            return ApiResponse::error(ErrorCode::UNAUTHORIZED, '未登录或登录已失效');
        }

        if ((string) ($user->role ?? 'user') !== $role) {
            return ApiResponse::error(ErrorCode::FORBIDDEN, '无权限访问');
        }

        return $next($request);
    }
}
