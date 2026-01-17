<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use App\Support\ErrorCode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

class JwtTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
        } catch (JWTException $e) {
            return ApiResponse::error(ErrorCode::UNAUTHORIZED, '未登录或登录已失效');
        }

        if (! $user) {
            return ApiResponse::error(ErrorCode::UNAUTHORIZED, '未登录或登录已失效');
        }

        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
