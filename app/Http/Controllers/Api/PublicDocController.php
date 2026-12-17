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

        return response()->json([
            'company' => $company->toApiArray(),
            'menu' => $menuData,
            'articles' => $articles,
        ]);
    }
}
