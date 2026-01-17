<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function success(mixed $data = null, string $msg = 'success'): JsonResponse
    {
        return response()->json([
            'code' => 0,
            'msg' => $msg,
            'data' => $data,
        ]);
    }

    public static function error(int $code, string $msg, mixed $data = null): JsonResponse
    {
        return response()->json([
            'code' => $code,
            'msg' => $msg,
            'data' => $data,
        ]);
    }

    public static function paginate(LengthAwarePaginator $paginator, string $msg = 'success'): JsonResponse
    {
        return self::success([
            'list' => $paginator->items(),
            'total' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'pageSize' => $paginator->perPage(),
        ], $msg);
    }
}
