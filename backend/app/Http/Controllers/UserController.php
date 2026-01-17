<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function asset(Request $request)
    {
        $asset = Asset::firstOrCreate(['user_id' => $request->user()->id]);

        return ApiResponse::success($asset);
    }
}
