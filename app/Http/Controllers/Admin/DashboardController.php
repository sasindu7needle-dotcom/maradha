<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\EventDetails;
use App\Services\Health;
use App\Services\Stats;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(EventDetails $event, Stats $stats, Health $health): View
    {
        return view('admin.dashboard', ['problems' => $health->problems(), 'missing' => $event->missing(), 'stats' => $stats->all()]);
    }

    /** Fetched every 15 seconds while the dashboard is open. */
    public function stats(Stats $stats): JsonResponse
    {
        return response()->json($stats->all());
    }
}
