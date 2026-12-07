<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserActivityLogResource;
use App\Models\UserActivityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class UserActivityLogController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('audit-logs.view');

        $query = UserActivityLog::query()
            ->with('actor')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->filled('action')) {
            $query->where('action', (string) $request->query('action'));
        }

        if ($request->filled('actor_id')) {
            $query->where('actor_id', (int) $request->query('actor_id'));
        }

        if ($request->filled('subject_type')) {
            $query->where('subject_type', (string) $request->query('subject_type'));
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', (int) $request->query('subject_id'));
        }

        $perPage = max(1, min((int) $request->integer('per_page', 20), 100));

        return UserActivityLogResource::collection($query->paginate($perPage));
    }

    public function show(UserActivityLog $userActivityLog): UserActivityLogResource
    {
        Gate::authorize('audit-logs.view');

        return new UserActivityLogResource($userActivityLog->load('actor'));
    }
}
