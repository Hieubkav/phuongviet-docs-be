<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Company;
use App\Models\MediaFile;
use App\Support\StorageCleanup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminMediaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = MediaFile::query();

        if ($companyId = $request->query('companyId')) {
            $query->where('company_id', (string) $companyId);
        }
        if ($articleId = $request->query('articleId')) {
            $query->where('article_id', (string) $articleId);
        }
        if ($type = $request->query('type')) {
            $query->where('type', (string) $type);
        }

        $items = $query
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (MediaFile $m) => $m->toApiArray())
            ->values();

        return response()->json(['items' => $items]);
    }

    public function upload(Request $request): JsonResponse
    {
        $type = $request->input('type', 'image');
        $settings = AppSetting::getConfig();
        $maxMb = max(1, (int) $settings['maxUploadMb']);
        $maxKb = $maxMb * 1024;

        $validated = $request->validate([
            'file' => ['required', 'file', "max:{$maxKb}"],
            'companyId' => ['required', 'string', 'max:100'],
            'articleId' => ['nullable', 'string', 'max:100'],
            'articleSlug' => ['nullable', 'string', 'max:191'],
            'type' => ['nullable', Rule::in(['image', 'attachment'])],
        ], [
            'file.uploaded' => 'Tải file lên thất bại (file có thể bị ngắt kết nối hoặc vượt giới hạn máy chủ).',
            'file.max' => "File vượt quá dung lượng tối đa {$maxMb} MB.",
        ]);

        $file = $request->file('file');
        $ext = strtolower((string) $file->getClientOriginalExtension());

        $blockedExts = ['php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'exe', 'bat', 'cmd', 'sh', 'cgi', 'pl', 'htaccess'];
        if (in_array($ext, $blockedExts, true)) {
            return response()->json(['error' => "Định dạng .{$ext} không được phép tải lên vì lý do bảo mật."], 422);
        }

        if ($type === 'image') {
            $allowedImages = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp', 'avif'];
            if (! in_array($ext, $allowedImages, true)) {
                return response()->json(['error' => 'Ảnh chỉ hỗ trợ định dạng: '.implode(', ', $allowedImages).'.'], 422);
            }
        } else {
            $allowedExts = AppSetting::parseExtensions((string) ($settings['allowedAttachmentExt'] ?? ''));
            if (count($allowedExts) > 0 && ! in_array($ext, $allowedExts, true)) {
                return response()->json([
                    'error' => 'Định dạng file không được phép. Cho phép: '.implode(', ', $allowedExts).'.',
                ], 422);
            }
        }

        $company = Company::query()->find($validated['companyId']);
        if (! $company) {
            return response()->json(['error' => 'Đơn vị không tồn tại.'], 422);
        }

        $originalName = $file->getClientOriginalName() ?: ($type === 'attachment' ? 'attachment' : 'image.png');
        $safeName = strtolower(preg_replace('/[^a-zA-Z0-9._-]+/', '-', $originalName) ?: 'file');
        $prefix = $type === 'attachment' ? 'att' : 'img';
        $mediaId = $prefix.'_'.Str::lower(Str::random(10));
        $timeTag = base_convert((string) ((int) (microtime(true) * 1000)), 10, 36);
        $storedName = "{$timeTag}-{$mediaId}-{$safeName}";

        $folderSegment = Str::slug((string) ($validated['articleSlug'] ?? ''))
            ?: ($validated['articleId'] ?? 'general');
        $folderSegment = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $folderSegment) ?: 'general';

        $dir = $type === 'attachment'
            ? "uploads/{$company->id}/{$folderSegment}/attachments"
            : "uploads/{$company->id}/{$folderSegment}";

        $disk = Storage::disk('public');
        $diskPath = $disk->putFileAs($dir, $file, $storedName);
        if (! $diskPath) {
            return response()->json(['error' => 'Không lưu được file vào storage.'], 500);
        }

        $diskPath = str_replace('\\', '/', $diskPath);
        $publicPath = '/'.$diskPath;

        $record = MediaFile::query()->create([
            'id' => $mediaId,
            'company_id' => $company->id,
            'article_id' => $validated['articleId'] ?: null,
            'type' => $type,
            'name' => $type === 'attachment' ? $originalName : $storedName,
            'stored_name' => $storedName,
            'path' => $publicPath,
            'path_hash' => MediaFile::hashPath($publicPath),
            'disk_path' => $diskPath,
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize(),
        ]);

        return response()->json(['item' => $record->toApiArray()], 201);
    }

    public function destroy(string $id): JsonResponse
    {
        $media = MediaFile::query()->find($id);
        if (! $media) {
            return response()->json(['error' => 'Không tìm thấy file.'], 404);
        }

        StorageCleanup::deletePublicPath($media->path);
        $media->delete();

        return response()->json(['ok' => true]);
    }

    public function destroyByPath(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'path' => ['required', 'string', 'max:500'],
        ]);

        $path = $validated['path'];
        $media = MediaFile::query()->where('path_hash', MediaFile::hashPath($path))->first();
        if ($media) {
            $media->delete();
        }
        StorageCleanup::deletePublicPath($path);

        return response()->json(['ok' => true]);
    }
}
