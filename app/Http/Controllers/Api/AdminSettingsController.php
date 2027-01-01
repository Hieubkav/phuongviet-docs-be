<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'settings' => AppSetting::getConfig(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'maxUploadMb' => ['required', 'integer', 'min:1', 'max:500'],
            'autoPruneMedia' => ['required', 'boolean'],
            'allowedAttachmentExt' => ['nullable', 'string', 'max:500'],
        ]);

        $settings = AppSetting::saveConfig($validated);

        return response()->json([
            'settings' => $settings,
        ]);
    }
}
