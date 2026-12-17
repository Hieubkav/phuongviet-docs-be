<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Company;
use App\Models\MediaFile;
use App\Models\Menu;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        $menus = Menu::query()->get();
        $groups = 0;
        foreach ($menus as $menu) {
            $groups += $this->countGroups($menu->items ?? []);
        }

        return response()->json([
            'companies' => Company::query()->count(),
            'groups' => $groups,
            'articles' => Article::query()->count(),
            'published' => Article::query()->where('status', 'published')->count(),
            'draft' => Article::query()->where('status', 'draft')->count(),
            'media' => MediaFile::query()->count(),
        ]);
    }

    private function countGroups(array $nodes): int
    {
        $count = 0;
        foreach ($nodes as $node) {
            if (($node['type'] ?? null) === 'group') {
                $count++;
                if (! empty($node['children']) && is_array($node['children'])) {
                    $count += $this->countGroups($node['children']);
                }
            }
        }

        return $count;
    }
}
