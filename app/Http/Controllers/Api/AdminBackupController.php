<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Company;
use App\Models\MediaFile;
use App\Models\Menu;
use App\Support\TiptapContentSanitizer;
use Database\Seeders\HdsdDataSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class AdminBackupController extends Controller
{
    public function exportJson(): JsonResponse
    {
        return response()->json($this->buildManifest());
    }

    public function exportZip(): BinaryFileResponse|JsonResponse
    {
        if (! class_exists(ZipArchive::class)) {
            return response()->json(['error' => 'PHP ZipArchive extension chưa được bật trên server.'], 500);
        }

        $manifest = $this->buildManifest();
        $tmpFile = tempnam(sys_get_temp_dir(), 'hdsd_zip_');
        if (! $tmpFile) {
            return response()->json(['error' => 'Không tạo được file tạm.'], 500);
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($tmpFile);

            return response()->json(['error' => 'Không khởi tạo được file ZIP.'], 500);
        }

        $zip->addFromString(
            'data/companies.json',
            json_encode(['companies' => $manifest['companies']], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );

        foreach ($manifest['companies'] as $company) {
            $cid = $company['id'];
            $menu = $manifest['menus'][$cid] ?? ['companyId' => $cid, 'items' => Menu::defaultItems($cid)];
            $articles = $manifest['articles'][$cid] ?? [];
            $zip->addFromString(
                "data/companies/{$cid}/menu.json",
                json_encode($menu, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            );
            $zip->addFromString(
                "data/companies/{$cid}/articles.json",
                json_encode(['articles' => $articles], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            );
        }

        $zip->addFromString(
            'hdsd-workspace.json',
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );

        $disk = Storage::disk('public');
        if ($disk->exists('uploads')) {
            foreach ($disk->allFiles('uploads') as $diskPath) {
                $rel = str_replace('\\', '/', $diskPath);
                $full = $disk->path($diskPath);
                if (is_file($full)) {
                    $zip->addFile($full, 'public/'.$rel);
                }
            }
        }

        $zip->close();

        $filename = 'hdsd-export-'.now()->format('Y-m-d').'.zip';

        return response()->download($tmpFile, $filename, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    public function importJson(Request $request): JsonResponse
    {
        $payload = null;
        if ($request->hasFile('file')) {
            $raw = file_get_contents($request->file('file')->getRealPath());
            $payload = json_decode((string) $raw, true);
        } else {
            $payload = $request->all();
        }

        if (! is_array($payload) || ! isset($payload['companies'])) {
            return response()->json(['error' => 'File JSON không đúng định dạng HDSD.'], 422);
        }

        $stats = $this->applyManifestToDatabase($payload);

        return response()->json([
            'ok' => true,
            'companies' => $stats['companies'],
            'articles' => $stats['articles'],
        ]);
    }

    public function importZip(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:zip', 'max:102400'],
        ]);

        if (! class_exists(ZipArchive::class)) {
            return response()->json(['error' => 'PHP ZipArchive extension chưa được bật trên server.'], 500);
        }

        $zip = new ZipArchive();
        if ($zip->open($request->file('file')->getRealPath()) !== true) {
            return response()->json(['error' => 'Không mở được file ZIP.'], 422);
        }

        $manifest = null;
        $manifestRaw = $zip->getFromName('hdsd-workspace.json');
        if ($manifestRaw !== false) {
            $manifest = json_decode($manifestRaw, true);
        } else {
            $companiesRaw = $zip->getFromName('data/companies.json');
            if ($companiesRaw === false) {
                $zip->close();

                return response()->json(['error' => 'Không tìm thấy hdsd-workspace.json hoặc data/companies.json trong ZIP.'], 422);
            }
            $companiesJson = json_decode($companiesRaw, true) ?: [];
            $manifest = [
                'companies' => $companiesJson['companies'] ?? [],
                'menus' => [],
                'articles' => [],
            ];
            foreach ($manifest['companies'] as $c) {
                $cid = $c['id'];
                $mRaw = $zip->getFromName("data/companies/{$cid}/menu.json");
                $aRaw = $zip->getFromName("data/companies/{$cid}/articles.json");
                if ($mRaw !== false) {
                    $manifest['menus'][$cid] = json_decode($mRaw, true);
                }
                if ($aRaw !== false) {
                    $aJson = json_decode($aRaw, true) ?: [];
                    $manifest['articles'][$cid] = $aJson['articles'] ?? [];
                }
            }
        }

        if (! is_array($manifest) || ! isset($manifest['companies'])) {
            $zip->close();

            return response()->json(['error' => 'Dữ liệu trong file ZIP không hợp lệ.'], 422);
        }

        $stats = $this->applyManifestToDatabase($manifest);

        // Giải nén file public/uploads/... vào storage/app/public/uploads/...
        $disk = Storage::disk('public');
        if ($disk->exists('uploads')) {
            $disk->deleteDirectory('uploads');
        }
        $disk->makeDirectory('uploads');

        $filesExtracted = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if (str_ends_with($entryName, '/') || str_contains($entryName, '..')) {
                continue;
            }
            if (! str_starts_with($entryName, 'public/uploads/')) {
                continue;
            }
            $diskPath = substr($entryName, strlen('public/')); // uploads/...
            $contents = $zip->getFromIndex($i);
            if ($contents === false) {
                continue;
            }
            $disk->put($diskPath, $contents);
            $filesExtracted++;
        }
        $zip->close();

        $this->rebuildMediaTableFromStorage($manifest);

        return response()->json([
            'ok' => true,
            'companies' => $stats['companies'],
            'articles' => $stats['articles'],
            'files' => $filesExtracted,
        ]);
    }

    public function reseed(): JsonResponse
    {
        (new HdsdDataSeeder())->run();

        return response()->json([
            'ok' => true,
            'companies' => Company::query()->count(),
            'articles' => Article::query()->count(),
            'media' => MediaFile::query()->count(),
        ]);
    }

    private function buildManifest(): array
    {
        $companies = Company::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Company $c) => $c->toApiArray())
            ->values()
            ->all();

        $menus = [];
        foreach (Menu::query()->get() as $menu) {
            $menus[$menu->company_id] = $menu->toApiArray();
        }

        $articles = [];
        foreach (Article::query()->orderBy('sort_order')->orderBy('title')->get() as $article) {
            $articles[$article->company_id][] = $article->toApiArray();
        }

        $media = MediaFile::query()->get();
        $images = $media->where('type', 'image')->map(fn (MediaFile $m) => [
            'path' => $m->path,
            'companyId' => $m->company_id,
            'articleId' => $m->article_id ?? '',
            'name' => $m->name,
            'updatedAt' => $m->updated_at?->toISOString(),
        ])->values()->all();

        $attachments = $media->where('type', 'attachment')->map(fn (MediaFile $m) => [
            'path' => $m->path,
            'companyId' => $m->company_id,
            'articleId' => $m->article_id ?? '',
            'name' => $m->name,
            'updatedAt' => $m->updated_at?->toISOString(),
        ])->values()->all();

        return [
            'exportedAt' => now()->toISOString(),
            'format' => 'hdsd-workspace-v1',
            'companies' => $companies,
            'menus' => $menus,
            'articles' => $articles,
            'images' => $images,
            'attachments' => $attachments,
        ];
    }

    private function applyManifestToDatabase(array $manifest): array
    {
        $companiesCount = 0;
        $articlesCount = 0;

        DB::transaction(function () use ($manifest, &$companiesCount, &$articlesCount): void {
            Article::query()->delete();
            Menu::query()->delete();
            Company::query()->delete();

            foreach ($manifest['companies'] ?? [] as $c) {
                $companyId = (string) ($c['id'] ?? Str::slug((string) ($c['name'] ?? 'company')));
                Company::query()->create([
                    'id' => $companyId,
                    'slug' => (string) ($c['slug'] ?? $companyId),
                    'name' => (string) ($c['name'] ?? $companyId),
                    'description' => (string) ($c['description'] ?? ''),
                    'logo' => $c['logo'] ?? null,
                    'status' => (string) ($c['status'] ?? 'active'),
                    'sort_order' => (int) ($c['order'] ?? 0),
                    'created_at' => ! empty($c['createdAt']) ? Carbon::parse($c['createdAt']) : now(),
                    'updated_at' => ! empty($c['updatedAt']) ? Carbon::parse($c['updatedAt']) : now(),
                ]);
                $companiesCount++;

                $menuData = ($manifest['menus'] ?? [])[$companyId] ?? null;
                Menu::query()->create([
                    'company_id' => $companyId,
                    'items' => is_array($menuData['items'] ?? null) ? $menuData['items'] : Menu::defaultItems($companyId),
                ]);

                $companyArticles = ($manifest['articles'] ?? [])[$companyId] ?? [];
                foreach ($companyArticles as $a) {
                    $articleId = (string) ($a['id'] ?? ('art_'.Str::lower(Str::random(10))));
                    Article::query()->create([
                        'id' => $articleId,
                        'company_id' => $companyId,
                        'menu_id' => (string) ($a['menuId'] ?? ''),
                        'title' => (string) ($a['title'] ?? ''),
                        'slug' => (string) ($a['slug'] ?? $articleId),
                        'description' => (string) ($a['description'] ?? ''),
                        'status' => (string) ($a['status'] ?? 'draft'),
                        'sort_order' => (int) ($a['order'] ?? 0),
                        'content' => TiptapContentSanitizer::sanitize($a['content'] ?? null),
                        'images' => is_array($a['images'] ?? null) ? $a['images'] : [],
                        'attachments' => is_array($a['attachments'] ?? null) ? $a['attachments'] : [],
                        'created_at' => ! empty($a['createdAt']) ? Carbon::parse($a['createdAt']) : now(),
                        'updated_at' => ! empty($a['updatedAt']) ? Carbon::parse($a['updatedAt']) : now(),
                    ]);
                    $articlesCount++;
                }
            }
        });

        return ['companies' => $companiesCount, 'articles' => $articlesCount];
    }

    private function rebuildMediaTableFromStorage(array $manifest): void
    {
        $metaByPath = [];
        foreach ($manifest['articles'] ?? [] as $cid => $arts) {
            foreach ($arts as $a) {
                $aid = (string) ($a['id'] ?? '');
                foreach ($a['images'] ?? [] as $img) {
                    if (! empty($img['path'])) {
                        $metaByPath[(string) $img['path']] = [
                            'id' => (string) ($img['id'] ?? ('img_'.Str::lower(Str::random(10)))),
                            'company_id' => (string) $cid,
                            'article_id' => $aid,
                            'type' => 'image',
                            'name' => (string) ($img['name'] ?? basename((string) $img['path'])),
                            'mime' => $img['mime'] ?? null,
                            'size' => isset($img['size']) ? (int) $img['size'] : null,
                        ];
                    }
                }
                foreach ($a['attachments'] ?? [] as $att) {
                    if (! empty($att['path'])) {
                        $metaByPath[(string) $att['path']] = [
                            'id' => (string) ($att['id'] ?? ('att_'.Str::lower(Str::random(10)))),
                            'company_id' => (string) $cid,
                            'article_id' => $aid,
                            'type' => 'attachment',
                            'name' => (string) ($att['name'] ?? basename((string) $att['path'])),
                            'mime' => $att['mime'] ?? null,
                            'size' => isset($att['size']) ? (int) $att['size'] : null,
                        ];
                    }
                }
            }
        }

        $disk = Storage::disk('public');
        MediaFile::query()->delete();
        $usedIds = [];

        foreach ($disk->allFiles('uploads') as $diskPath) {
            $diskPath = str_replace('\\', '/', $diskPath);
            $publicPath = '/'.$diskPath;
            $parts = explode('/', $diskPath);
            $companyId = $parts[1] ?? null;
            if (! $companyId || ! Company::query()->whereKey($companyId)->exists()) {
                continue;
            }
            $meta = $metaByPath[$publicPath] ?? null;
            $type = $meta['type'] ?? (str_contains($diskPath, '/attachments/') ? 'attachment' : 'image');
            $id = $meta['id'] ?? (($type === 'attachment' ? 'att_' : 'img_').Str::lower(Str::random(10)));
            while (isset($usedIds[$id])) {
                $id = ($type === 'attachment' ? 'att_' : 'img_').Str::lower(Str::random(10));
            }
            $usedIds[$id] = true;

            MediaFile::query()->create([
                'id' => $id,
                'company_id' => $meta['company_id'] ?? $companyId,
                'article_id' => $meta['article_id'] ?? null,
                'type' => $type,
                'name' => $meta['name'] ?? basename($diskPath),
                'stored_name' => basename($diskPath),
                'path' => $publicPath,
                'path_hash' => MediaFile::hashPath($publicPath),
                'disk_path' => $diskPath,
                'mime' => $meta['mime'] ?? ($disk->mimeType($diskPath) ?: null),
                'size' => $meta['size'] ?? $disk->size($diskPath),
            ]);
        }
    }
}
