<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InvestmentPage;
use App\Models\InvestmentPageVersion;
use App\Services\AuditLogService;
use App\Support\ApiResponse;
use App\Support\ErrorCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminInvestPageController extends Controller
{
    private function ensurePage(): InvestmentPage
    {
        return InvestmentPage::firstOrCreate(
            ['key' => 'invest'],
            [
                'title' => '投资中心',
                'description' => '静态展示页（后台可编辑发布）',
                'hero_image' => null,
                'blocks_json' => [
                    [
                        'type' => 'text',
                        'title' => '分配规则概览',
                        'text' => '平台预留 10% / 创业池 30% / 慈善池 3% / 分润池 57%',
                        'order' => 1,
                    ],
                ],
            ]
        );
    }

    public function show(Request $request)
    {
        $page = $this->ensurePage();
        $published = null;
        if ($page->published_version_id) {
            $published = InvestmentPageVersion::whereKey($page->published_version_id)->first();
        }

        $versions = InvestmentPageVersion::query()
            ->where('page_key', $page->key)
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return ApiResponse::success([
            'draft' => $page,
            'published' => $published,
            'versions' => $versions,
        ]);
    }

    public function update(Request $request, AuditLogService $audit)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'hero_image' => ['nullable', 'string', 'max:500'],
            'blocks_json' => ['nullable', 'array'],
        ]);

        $page = $this->ensurePage();
        $page->title = $validated['title'];
        $page->description = $validated['description'] ?? null;
        $page->hero_image = $validated['hero_image'] ?? null;
        $page->blocks_json = $validated['blocks_json'] ?? [];
        $page->save();

        InvestmentPageVersion::create([
            'page_key' => $page->key,
            'action' => 'save',
            'editor_user_id' => $request->user()?->id,
            'title' => $page->title,
            'description' => $page->description,
            'hero_image' => $page->hero_image,
            'blocks_json' => $page->blocks_json,
        ]);

        $audit->log($request->user(), 'invest_page.saved', 'invest_page', $page->id, [
            'page_key' => $page->key,
        ]);

        return ApiResponse::success([
            'draft' => $page,
        ], '已保存');
    }

    public function publish(Request $request, AuditLogService $audit)
    {
        $page = $this->ensurePage();

        $version = InvestmentPageVersion::create([
            'page_key' => $page->key,
            'action' => 'publish',
            'editor_user_id' => $request->user()?->id,
            'title' => $page->title,
            'description' => $page->description,
            'hero_image' => $page->hero_image,
            'blocks_json' => $page->blocks_json,
        ]);

        $page->published_version_id = $version->id;
        $page->save();

        $audit->log($request->user(), 'invest_page.published', 'invest_page', $page->id, [
            'page_key' => $page->key,
            'version_id' => $version->id,
        ]);

        return ApiResponse::success([
            'published' => $version,
        ], '已发布');
    }

    public function uploadImage(Request $request, AuditLogService $audit)
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp'],
        ]);

        $path = $validated['file']->store('invest_page', 'public');

        $audit->log($request->user(), 'invest_page.image_uploaded', 'invest_page', null, [
            'path' => $path,
        ]);

        return ApiResponse::success([
            'path' => $path,
            'url' => Storage::disk('public')->url($path),
        ]);
    }
}

