<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Menu;
use Illuminate\Http\JsonResponse;

class PublicDocController extends Controller
{
    public function companies(): JsonResponse
    {
        $companies = Company::query()
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Company $c) => $c->toApiArray())
            ->values();

        return response()->json(['companies' => $companies]);
    }

    public function companyBySlug(string $slug): JsonResponse
    {
        $company = Company::query()
            ->where('slug', $slug)
            ->where('status', 'active')
            ->first();

        if (! $company) {
            return response()->json(['error' => 'Không tìm thấy công ty.'], 404);
        }

        $menu = $company->menu;
        $menuData = $menu ? $menu->toApiArray() : [
            'companyId' => $company->id,
            'items' => Menu::defaultItems($company->id),
        ];

        $articles = $company->articles()
            ->where('status', 'published')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get()
            ->map(fn ($a) => $a->toApiArray())
            ->values();

        $publishedIds = array_flip($articles->pluck('id')->all());
        $menuData['items'] = $this->filterPublicMenuItems($menuData['items'] ?? [], $publishedIds);

        return response()->json([
            'company' => $company->toApiArray(),
            'menu' => $menuData,
            'articles' => $articles,
        ]);
    }

    /**
     * Loại bỏ các mục ẩn và bài viết chưa xuất bản (draft/hidden) khỏi menu public.
     */
    private function filterPublicMenuItems(array $nodes, array $publishedIds): array
    {
        $filtered = [];

        foreach ($nodes as $node) {
            if (! is_array($node) || ! empty($node['hidden'])) {
                continue;
            }

            $type = $node['type'] ?? null;

            if ($type === 'toc') {
                $filtered[] = $node;

                continue;
            }

            if ($type === 'article') {
                $articleId = $node['articleId'] ?? null;
                if (is_string($articleId) && isset($publishedIds[$articleId])) {
                    $filtered[] = $node;
                }

                continue;
            }

            if ($type === 'group') {
                $children = $this->filterPublicMenuItems(
                    is_array($node['children'] ?? null) ? $node['children'] : [],
                    $publishedIds,
                );
                if (count($children) > 0) {
                    $node['children'] = $children;
                    $filtered[] = $node;
                }
            }
        }

        return $filtered;
    }
}
