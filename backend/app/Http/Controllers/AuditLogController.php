<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:64'],
            'result' => ['nullable', Rule::in(['success', 'failure', 'denied', 'rate_limited', 'requested'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $query = AuditLog::query()->with('user')->when($filters['action'] ?? null, fn ($builder, $action) => $builder->where('action', $action))
            ->when($filters['result'] ?? null, fn ($builder, $result) => $builder->where('result', $result))
            ->when($filters['from'] ?? null, fn ($builder, $date) => $builder->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($builder, $date) => $builder->whereDate('created_at', '<=', $date));

        if ($search = trim((string) ($filters['q'] ?? ''))) {
            $query->where(function ($builder) use ($search) {
                $builder->where('action', 'like', '%'.$search.'%')
                    ->orWhere('ip_address', 'like', '%'.$search.'%')
                    ->orWhere('auditable_type', 'like', '%'.$search.'%')
                    ->orWhere('auditable_id', 'like', '%'.$search.'%')
                    ->orWhere('metadata', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$search.'%'));
            });
        }

        return view('admin.audit-logs.index', [
            'logs' => $query->latest('created_at')->paginate(25)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function show(AuditLog $auditLog)
    {
        $auditLog->load(['user', 'auditable']);
        return view('admin.audit-logs.show', ['log' => $auditLog]);
    }
}