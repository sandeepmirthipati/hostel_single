<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\AuditLogFilterRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogQueryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(AuditLogFilterRequest $request, AuditLogQueryService $queryService): View
    {
        $filters = $request->normalizedFilters();
        $logs = $queryService->paginate($filters);
        $actorFilter = $queryService->actorFilterOptions();

        return view('portal.super-admin.audit-logs.index', [
            'user' => $request->user(),
            'logs' => $logs,
            'filters' => $filters,
            'filtersActive' => $filters['search'] !== ''
                || $filters['category'] !== 'all'
                || $filters['action'] !== 'all'
                || $filters['actor_id'] !== 'all'
                || $filters['date_from'] !== ''
                || $filters['date_to'] !== '',
            'summary' => $queryService->summaryMetrics(),
            'categories' => AuditLogQueryService::CATEGORIES,
            'actionMeta' => AuditLogQueryService::ACTION_META,
            'actors' => $actorFilter['actors'],
            'hasSystemActors' => $actorFilter['has_system_actors'],
            'displayTimezone' => $queryService->displayTimezone(),
            'queryService' => $queryService,
        ]);
    }

    public function show(Request $request, AuditLog $auditLog, AuditLogQueryService $queryService): View
    {
        $auditLog->load('actor:id,name,email,role');

        $targetUser = null;
        if ($auditLog->entity_type === 'user' && $auditLog->entity_id !== null) {
            $targetUser = User::query()
                ->select(['id', 'name', 'email', 'role', 'is_active'])
                ->find($auditLog->entity_id);
        }

        return view('portal.super-admin.audit-logs.show', [
            'user' => $request->user(),
            'log' => $auditLog,
            'meta' => AuditLogQueryService::describeAction($auditLog->action),
            'timestamp' => $queryService->formatTimestamp($auditLog->created_at),
            'metadataView' => $queryService->presentMetadata($auditLog),
            'targetUser' => $targetUser,
            'backQuery' => $request->only(['search', 'category', 'action', 'actor_id', 'date_from', 'date_to', 'page']),
        ]);
    }
}
