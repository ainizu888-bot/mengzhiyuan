<?php

namespace App\Http\Controllers;

use App\Support\ApiResponse;
use Illuminate\Http\Request;

class InviteController extends Controller
{
    public function mine(Request $request)
    {
        $user = $request->user();

        return ApiResponse::success([
            'invite_code' => $user->invite_code,
            'direct_count' => (int) $user->direct_count,
        ]);
    }
}

