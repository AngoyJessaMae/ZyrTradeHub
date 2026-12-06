<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnalyticsController extends Controller
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function vendor(Request $request)
    {
        $data = $request->validate(['period' => ['nullable', Rule::in(['daily', 'monthly'])], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        return response()->json($this->analytics->vendorDashboard($request->user(), $data['period'] ?? 'daily', $data['from'] ?? null, $data['to'] ?? null));
    }

    public function admin(Request $request)
    {
        $data = $request->validate(['period' => ['nullable', Rule::in(['daily', 'monthly'])], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        return response()->json($this->analytics->adminDashboard($request->user(), $data['period'] ?? 'daily', $data['from'] ?? null, $data['to'] ?? null));
    }
}
