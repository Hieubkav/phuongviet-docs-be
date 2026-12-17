<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Menu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminMenuController extends Controller
{
    public function show(string $companyId): JsonResponse
    {
        $company = Company::query()->find($companyId);
        if (! $company) {
            return response()->json(['error' => 'Không tìm thấy công ty.'], 404);
        }

        $menu = Menu::query()->firstOrCreate(
            ['company_id' => $companyId],
            ['items' => Menu::defaultItems($companyId)],
        );

        return response()->json(['menu' => $menu->toApiArray()]);
    }

    public function update(Request $request, string $companyId): JsonResponse
    {
        $company = Company::query()->find($companyId);
        if (! $company) {
            return response()->json(['error' => 'Không tìm thấy công ty.'], 404);
        }

        $validated = $request->validate([
            'items' => ['required', 'array'],
        ]);

        $menu = Menu::query()->updateOrCreate(
            ['company_id' => $companyId],
            ['items' => $validated['items']],
        );

        return response()->json(['menu' => $menu->toApiArray()]);
    }
}
