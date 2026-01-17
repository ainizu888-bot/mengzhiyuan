<?php

namespace App\Http\Controllers;

use App\Models\InvestmentPage;
use App\Models\InvestmentPageVersion;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class InvestPageController extends Controller
{
    private function getPublished(): ?InvestmentPageVersion
    {
        $page = InvestmentPage::query()->where('key', 'invest')->first();
        if (! $page || ! $page->published_version_id) {
            return null;
        }

        return InvestmentPageVersion::whereKey($page->published_version_id)->first();
    }

    public function apiShow()
    {
        $published = $this->getPublished();
        $data = $published ? [
            'title' => $published->title,
            'description' => $published->description,
            'hero_image' => $published->hero_image,
            'blocks' => $published->blocks_json ?? [],
            'published_at' => $published->created_at,
        ] : [
            'title' => '投资中心',
            'description' => '静态展示页',
            'hero_image' => null,
            'blocks' => [],
            'published_at' => null,
        ];

        return ApiResponse::success($data)->header('Cache-Control', 'no-store');
    }

    public function webShow(Request $request)
    {
        $published = $this->getPublished();
        $data = $published ? [
            'title' => $published->title,
            'description' => $published->description,
            'hero_image' => $published->hero_image,
            'blocks' => $published->blocks_json ?? [],
        ] : [
            'title' => '投资中心',
            'description' => '静态展示页',
            'hero_image' => null,
            'blocks' => [],
        ];

        return Response::view('invest', $data)->header('Cache-Control', 'no-store');
    }
}

