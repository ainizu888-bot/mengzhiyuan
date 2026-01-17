<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    public function show(int $id, Request $request)
    {
        $project = Project::query()->whereKey($id)->first();
        if (! $project) {
            return ApiResponse::error(\App\Support\ErrorCode::NOT_FOUND, '项目不存在');
        }

        $user = $request->user();
        $isOwner = $user && (int) $project->owner_user_id === (int) $user->id;
        $isAdmin = $user && (string) ($user->role ?? 'user') === 'admin';

        if (! $isOwner && ! $isAdmin) {
            $isPublic = (bool) $project->public_visible && in_array($project->status, ['approved', 'in_progress', 'completed'], true);
            if (! $isPublic) {
                return ApiResponse::error(\App\Support\ErrorCode::FORBIDDEN, '无权限访问');
            }
        }

        return ApiResponse::success([
            'project' => $project,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string'],
            'plan_file' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,jpg,jpeg,png'],
        ]);

        $audit = app(AuditLogService::class);

        $project = DB::transaction(function () use ($request, $validated) {
            $planFilePath = null;
            if ($request->hasFile('plan_file')) {
                $planFilePath = $request->file('plan_file')->store('plans', 'public');
            }

            return Project::create([
                'owner_user_id' => $request->user()->id,
                'name' => $validated['name'],
                'description' => $validated['description'],
                'plan_file' => $planFilePath,
                'status' => 'pending',
                'approved_amount' => 0,
                'pre_invested_amount' => 0,
                'progress_percent' => 0,
                'milestones_json' => null,
                'public_visible' => false,
            ]);
        });

        $audit->log($request->user(), 'project.submitted', 'project', $project->id, [
            'project_id' => $project->id,
            'owner_user_id' => $project->owner_user_id,
        ]);

        return ApiResponse::success([
            'project' => $project,
        ], '项目申请已提交，等待审核');
    }

    public function mine(Request $request)
    {
        $items = Project::query()
            ->where('owner_user_id', $request->user()->id)
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return ApiResponse::success([
            'items' => $items,
        ]);
    }

    public function publicList()
    {
        $items = Project::query()
            ->where('public_visible', true)
            ->whereIn('status', ['approved', 'in_progress', 'completed'])
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return ApiResponse::success([
            'items' => $items,
        ]);
    }
}
