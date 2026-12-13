<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    private const SUBJECTS = ['Bill', 'Settlement', 'Member', 'SplitRules', 'LedgerCurrency'];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ActivityLog::class);

        $subject = $request->validate(['subject' => ['nullable', 'in:'.implode(',', self::SUBJECTS)]])['subject'] ?? null;

        return Inertia::render('settings/AuditLog', [
            'logs' => ActivityLog::with('user:id,name')
                ->when($subject, fn ($query) => $query->where('subject_type', $subject))
                ->latest('created_at')->latest('id')
                ->paginate(25)
                ->withQueryString()
                ->through(fn (ActivityLog $log) => [
                    'id' => $log->id,
                    'user' => $log->user?->name,
                    'subject_type' => $log->subject_type,
                    'subject_id' => $log->subject_id,
                    'action' => $log->action,
                    'before' => $log->before,
                    'after' => $log->after,
                    'created_at' => $log->created_at->toIso8601String(),
                ]),
            'filters' => ['subject' => $subject],
            'subjects' => self::SUBJECTS,
        ]);
    }
}
