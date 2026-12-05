<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SystemOptionsService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class MetaController extends Controller
{
    public function __invoke(Request $request, SystemOptionsService $options)
    {
        return ApiResponse::success($options->all($request->user()), 'System options retrieved successfully');
    }
}
