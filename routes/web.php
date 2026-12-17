<?php

use App\Http\Controllers\ApiDocsController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return response()->json([
        'ok' => true,
        'service' => config('app.name', 'PV HDSD ERP API'),
        'version' => '2.0.0',
        'api' => url('/api/health'),
        'docs' => url('/docs'),
        'openapi' => url('/docs/openapi.json'),
        'docs_markdown' => url('/docs.md'),
    ]);
});

// Tài liệu API chuẩn OpenAPI 3.1 (Scalar UI + OpenAPI JSON + Full Markdown cho AI Agent)
Route::get('/docs', [ApiDocsController::class, 'index']);
Route::get('/docs/openapi.json', [ApiDocsController::class, 'openapi']);
Route::get('/docs.md', [ApiDocsController::class, 'markdown']);

// Phục vụ trực tiếp ảnh và file đính kèm từ storage/app/public/uploads/...
// Hoạt động ổn định cả trên shared PHP hosting kể cả khi không bật symlink().
Route::get('/uploads/{path}', function (string $path) {
    $clean = ltrim(str_replace('\\', '/', $path), '/');
    if ($clean === '' || str_contains($clean, '..')) {
        abort(404);
    }

    $diskPath = 'uploads/'.$clean;
    $disk = Storage::disk('public');

    if (! $disk->exists($diskPath)) {
        abort(404);
    }

    $fullPath = $disk->path($diskPath);
    $mime = $disk->mimeType($diskPath) ?: 'application/octet-stream';

    return response()->file($fullPath, [
        'Content-Type' => $mime,
        'Cache-Control' => 'public, max-age=31536000, immutable',
    ]);
})->where('path', '.*');
