<?php

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Services\Identity\AdminOverviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class AdminDashboardController extends Controller
{
    public function __construct(private AdminOverviewService $overview) {}

    public function index(): Response
    {
        return response()->view('admin.dashboard', ['snapshot' => $this->overview->snapshot()])
            ->header('Cache-Control', 'private, no-store');
    }

    public function snapshot(): JsonResponse
    {
        return response()->json($this->overview->snapshot())->header('Cache-Control', 'private, no-store');
    }
}
