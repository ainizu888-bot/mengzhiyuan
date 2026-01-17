<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use App\Support\ErrorCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminProjectController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', 'in:draft,pending,approved,rejected,in_progress,completed'],
        ]);

        $query = Project::query()->with('owner')->orderByDesc('id');
        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $items = $query->limit(100)->get();

        return ApiResponse::success([
            'items' => $items,
        ]);
    }

    public function approve(int $id, Request $request)
    {
        $validated = $request->validate([
            'approved_amount' => ['nullable', 'numeric', 'min:0'],
            'public_visible' => ['nullable', 'boolean'],
        ]);

        $audit = app(AuditLogService::class);

        $result = DB::transaction(function () use ($id, $validated, $request, $audit) {
            $project = Project::whereKey($id)->lockForUpdate()->first();
            if (! $project) {
                return ApiResponse::error(ErrorCode::NOT_FOUND, '项目不存在');
            }

            $project->status = 'approved';
            if (array_key_exists('approved_amount', $validated)) {
                $project->approved_amount = (float) $validated['approved_amount'];
            }
            if (array_key_exists('public_visible', $validated)) {
                $project->public_visible = (bool) $validated['public_visible'];
            }
            $project->save();

            $audit->log($request->user(), 'project.approved', 'project', $id, [
                'project_id' => $project->id,
                'approved_amount' => $project->approved_amount,
                'public_visible' => $project->public_visible,
            ]);

            return ApiResponse::success([
                'project' => $project,
            ], '项目已通过审核');
        });

        return $result;
    }

    public function reject(int $id, Request $request)
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        $audit = app(AuditLogService::class);

        $result = DB::transaction(function () use ($id, $validated, $request, $audit) {
            $project = Project::whereKey($id)->lockForUpdate()->first();
            if (! $project) {
                return ApiResponse::error(ErrorCode::NOT_FOUND, '项目不存在');
            }

            $project->status = 'rejected';
            $project->public_visible = false;
            $project->save();

            $audit->log($request->user(), 'project.rejected', 'project', $id, [
                'project_id' => $project->id,
                'reason' => $validated['reason'] ?? null,
            ]);

            return ApiResponse::success([
                'project' => $project,
            ], '项目已拒绝');
        });

        return $result;
    }

    public function update(int $id, Request $request)
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', 'in:draft,pending,approved,rejected,in_progress,completed'],
            'approved_amount' => ['nullable', 'numeric', 'min:0'],
            'progress_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'milestones_json' => ['nullable', 'array'],
            'public_visible' => ['nullable', 'boolean'],
        ]);

        $audit = app(AuditLogService::class);

        $result = DB::transaction(function () use ($id, $validated, $request, $audit) {
            $project = Project::whereKey($id)->lockForUpdate()->first();
            if (! $project) {
                return ApiResponse::error(ErrorCode::NOT_FOUND, '项目不存在');
            }

            foreach (['status', 'approved_amount', 'progress_percent', 'milestones_json', 'public_visible'] as $field) {
                if (array_key_exists($field, $validated)) {
                    $project->{$field} = $validated[$field];
                }
            }

            $project->save();

            $audit->log($request->user(), 'project.updated', 'project', $id, [
                'project_id' => $project->id,
                'status' => $project->status,
                'approved_amount' => $project->approved_amount,
                'progress_percent' => $project->progress_percent,
                'public_visible' => $project->public_visible,
            ]);

            return ApiResponse::success([
                'project' => $project,
            ], '项目已更新');
        });

        return $result;
    }
}
