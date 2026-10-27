<?php

namespace App\Http\Controllers\Admin\Api;

use App\Contracts\Repositories\DashboardStatsRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Services\Ai\AiClientManager;
use App\Services\AuthService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardStatsRepositoryInterface $dashboard,
        private readonly AiClientManager $ai,
        private readonly AuthService $auth,
    ) {
    }

    public function index(Request $request)
    {
        $overview = $this->dashboard->overview();
        $user = $request->user();

        if (! $user?->can('notifications.view')) {
            unset($overview['notifications']);
        }

        if (! $user?->can('marketplace.reports.view')) {
            unset($overview['reports']);
        }

        return response()->json(array_merge($overview, [
            'me' => $this->auth->payload(request()->user()),
            'ai' => [
                'driver' => config('ai.driver'),
                'configured' => $this->ai->configured(),
            ],
        ]));
    }
}
