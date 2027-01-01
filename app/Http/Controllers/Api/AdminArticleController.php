<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Article;
use App\Models\Company;
use App\Models\MediaFile;
use App\Models\Menu;
use App\Support\StorageCleanup;
use App\Support\TiptapContentSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminArticleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Article::query();

        if ($companyId = $request->query('companyId')) {
            $query->where('company_id', (string) $companyId);
        }
        if ($status = $request->query('status')) {
            $query->where('status', (string) $status);
        }
        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%");
            });
        }

        $articles = $query
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get()
            ->map(fn (Article $a) => $a->toApiArray())
            ->values();

        return response()->json(['articles' => $articles]);
    }

    public function show(string $id): JsonResponse
    {
        $article = Article::query()->find($id);
        if (! $article) {
            return response()->json(['error' => 'Không tìm thấy bài viết.'], 404);
        }

        return response()->json(['article' => $article->toApiArray()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateArticlePayload($request, false);
        $companyId = trim((string) $validated['companyId']);
        $company = Company::query()->find($companyId);
        if (! $company) {
            return response()->json(['error' => 'Công ty không tồn tại.'], 422);
        }

        $title = trim((string) $validated['title']);
        if ($title === '') {
            return response()->json(['error' => 'Tiêu đề không được để trống.'], 422);
        }

        $id = ! empty($validated['id']) && trim((string) $validated['id']) !== ''
            ? trim((string) $validated['id'])
            : ('art_'.Str::lower(Str::random(10)));
        $slugInput = trim((string) ($validated['slug'] ?? ''));
        $slug = Str::slug($slugInput !== '' ? $slugInput : $title) ?: $id;
        $content = TiptapContentSanitizer::sanitize($validated['content'] ?? null);

        $article = DB::transaction(function () use ($id, $companyId, $title, $slug, $content, $validated): Article {
            $article = Article::query()->updateOrCreate(
                ['id' => $id],
                [
                    'company_id' => $companyId,
                    'menu_id' => trim((string) ($validated['menuId'] ?? '')),
                    'title' => $title,
                    'slug' => $slug,
                    'description' => trim((string) ($validated['description'] ?? '')),
                    'status' => ! empty($validated['status']) ? $validated['status'] : 'draft',
                    'sort_order' => (int) ($validated['order'] ?? 0),
                    'content' => $content,
                    'images' => $validated['images'] ?? [],
                    'attachments' => $validated['attachments'] ?? [],
                ],
            );

            $autoPrune = (bool) (AppSetting::getConfig()['autoPruneMedia'] ?? true);
            $this->syncArticleMedia($article, $autoPrune && (bool) ($validated['pruneUnusedMedia'] ?? false));

            return $article->fresh();
        });

        return response()->json(['article' => $article->toApiArray()], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $validated = $this->validateArticlePayload($request, true);
        $existing = Article::query()->find($id);

        $companyId = trim((string) ($validated['companyId'] ?? $existing?->company_id ?? ''));
        if ($companyId === '' || ! Company::query()->whereKey($companyId)->exists()) {
            return response()->json(['error' => 'Công ty không tồn tại.'], 422);
        }

        $title = array_key_exists('title', $validated) ? trim((string) $validated['title']) : ($existing?->title ?? 'Bài viết mới');
        if ($title === '') {
            return response()->json(['error' => 'Tiêu đề không được để trống.'], 422);
        }

        $slug = array_key_exists('slug', $validated)
            ? (Str::slug(trim((string) $validated['slug'])) ?: Str::slug($title) ?: $id)
            : ($existing?->slug ?? (Str::slug($title) ?: $id));

        $content = array_key_exists('content', $validated)
            ? TiptapContentSanitizer::sanitize($validated['content'])
            : TiptapContentSanitizer::sanitize($existing?->content);

        $result = DB::transaction(function () use ($id, $companyId, $title, $slug, $content, $validated, $existing): array {
            $article = Article::query()->updateOrCreate(
                ['id' => $id],
                [
                    'company_id' => $companyId,
                    'menu_id' => array_key_exists('menuId', $validated) ? trim((string) ($validated['menuId'] ?? '')) : ($existing?->menu_id ?? ''),
                    'title' => $title,
                    'slug' => $slug,
                    'description' => array_key_exists('description', $validated) ? trim((string) ($validated['description'] ?? '')) : ($existing?->description ?? ''),
                    'status' => ! empty($validated['status']) ? $validated['status'] : ($existing?->status ?? 'draft'),
                    'sort_order' => array_key_exists('order', $validated) ? (int) $validated['order'] : ($existing?->sort_order ?? 0),
                    'content' => $content,
                    'images' => array_key_exists('images', $validated) ? ($validated['images'] ?? []) : ($existing?->images ?? []),
                    'attachments' => array_key_exists('attachments', $validated) ? ($validated['attachments'] ?? []) : ($existing?->attachments ?? []),
                ],
            );

            $autoPrune = (bool) (AppSetting::getConfig()['autoPruneMedia'] ?? true);
            $removedCount = $this->syncArticleMedia($article, $autoPrune && (bool) ($validated['pruneUnusedMedia'] ?? true));

            return ['article' => $article->fresh(), 'mediaRemoved' => $removedCount];
        });

        return response()->json([
            'article' => $result['article']->toApiArray(),
            'mediaRemoved' => $result['mediaRemoved'],
        ]);
    }

    public function duplicate(string $id): JsonResponse
    {
        $source = Article::query()->find($id);
        if (! $source) {
            return response()->json(['error' => 'Không tìm thấy bài viết gốc.'], 404);
        }

        $copy = DB::transaction(function () use ($source): Article {
            $newId = 'art_'.Str::lower(Str::random(10));
            $baseSlug = $source->slug.'-copy';
            $slug = $baseSlug;
            $n = 2;
            while (Article::query()->where('company_id', $source->company_id)->where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$n}";
                $n++;
            }

            $disk = Storage::disk('public');
            $srcMedia = MediaFile::query()
                ->where('article_id', $source->id)
                ->where('type', 'image')
                ->get();

            $pathMap = [];
            $copiedImages = [];

            foreach ($srcMedia as $media) {
                $newDiskPath = "uploads/{$source->company_id}/{$slug}/{$media->stored_name}";
                $newPublicPath = '/'.$newDiskPath;

                if ($disk->exists($media->disk_path)) {
                    $disk->put($newDiskPath, $disk->get($media->disk_path));
                }

                $newMediaId = 'img_'.Str::lower(Str::random(10));
                MediaFile::query()->create([
                    'id' => $newMediaId,
                    'company_id' => $source->company_id,
                    'article_id' => $newId,
                    'type' => 'image',
                    'name' => $media->name,
                    'stored_name' => $media->stored_name,
                    'path' => $newPublicPath,
                    'path_hash' => MediaFile::hashPath($newPublicPath),
                    'disk_path' => $newDiskPath,
                    'mime' => $media->mime,
                    'size' => $media->size,
                ]);

                $pathMap[$media->path] = $newPublicPath;
                $copiedImages[] = [
                    'id' => $newMediaId,
                    'name' => $media->name,
                    'path' => $newPublicPath,
                    'size' => $media->size,
                ];
            }

            $newContent = StorageCleanup::remapContentImages($source->content ?? ['type' => 'doc', 'content' => [['type' => 'paragraph']]], $pathMap);

            $copy = Article::query()->create([
                'id' => $newId,
                'company_id' => $source->company_id,
                'menu_id' => $source->menu_id,
                'title' => $source->title.' (bản sao)',
                'slug' => $slug,
                'description' => $source->description,
                'status' => 'draft',
                'sort_order' => $source->sort_order,
                'content' => $newContent,
                'images' => $copiedImages,
                'attachments' => [],
            ]);

            // Gắn bản sao vào menu công ty
            $menu = Menu::query()->find($source->company_id);
            if ($menu) {
                $items = $menu->items ?? [];
                $added = false;
                $addToGroup = function (array &$nodes) use (&$addToGroup, &$added, $source, $copy): void {
                    foreach ($nodes as &$node) {
                        if (($node['type'] ?? null) === 'group') {
                            if (($node['id'] ?? null) === $source->menu_id) {
                                $children = $node['children'] ?? [];
                                $children[] = [
                                    'id' => 'mn_'.Str::lower(Str::random(10)),
                                    'type' => 'article',
                                    'title' => $copy->title,
                                    'slug' => $copy->slug,
                                    'order' => count($children),
                                    'articleId' => $copy->id,
                                    'hidden' => false,
                                ];
                                $node['children'] = $children;
                                $added = true;

                                return;
                            }
                            if (! empty($node['children']) && is_array($node['children'])) {
                                $addToGroup($node['children']);
                                if ($added) {
                                    return;
                                }
                            }
                        }
                    }
                };
                $addToGroup($items);

                if (! $added) {
                    foreach ($items as &$node) {
                        if (($node['type'] ?? null) === 'group') {
                            $children = $node['children'] ?? [];
                            $children[] = [
                                'id' => 'mn_'.Str::lower(Str::random(10)),
                                'type' => 'article',
                                'title' => $copy->title,
                                'slug' => $copy->slug,
                                'order' => count($children),
                                'articleId' => $copy->id,
                                'hidden' => false,
                            ];
                            $node['children'] = $children;
                            break;
                        }
                    }
                }

                $menu->items = $items;
                $menu->save();
            }

            return $copy;
        });

        return response()->json(['article' => $copy->toApiArray()], 201);
    }

    public function destroy(string $id): JsonResponse
    {
        $article = Article::query()->find($id);
        if (! $article) {
            return response()->json(['error' => 'Không tìm thấy bài viết.'], 404);
        }

        $companyId = $article->company_id;
        $slug = $article->slug;

        $removedFiles = DB::transaction(function () use ($article): int {
            // Gỡ node bài viết khỏi menu
            $menu = Menu::query()->find($article->company_id);
            if ($menu) {
                $removeFrom = function (array $nodes) use (&$removeFrom, $article): array {
                    $out = [];
                    foreach ($nodes as $node) {
                        if (($node['type'] ?? null) === 'article' && ($node['articleId'] ?? null) === $article->id) {
                            continue;
                        }
                        if (($node['type'] ?? null) === 'group' && isset($node['children']) && is_array($node['children'])) {
                            $node['children'] = $removeFrom($node['children']);
                        }
                        $out[] = $node;
                    }

                    return $out;
                };
                $menu->items = $removeFrom($menu->items ?? []);
                $menu->save();
            }

            // Xóa media của bài viết
            $mediaRecords = MediaFile::query()->where('article_id', $article->id)->get();
            $paths = $mediaRecords->pluck('path')->all();

            foreach ($article->images ?? [] as $img) {
                if (! empty($img['path'])) {
                    $paths[] = (string) $img['path'];
                }
            }
            foreach ($article->attachments ?? [] as $att) {
                if (! empty($att['path'])) {
                    $paths[] = (string) $att['path'];
                }
            }

            $paths = array_values(array_unique($paths));
            $removed = 0;
            foreach ($paths as $path) {
                if (StorageCleanup::deletePublicPath($path)) {
                    $removed++;
                }
            }

            MediaFile::query()->where('article_id', $article->id)->delete();
            $article->delete();

            return $removed;
        });

        // Dọn thư mục bài viết nếu còn trống
        StorageCleanup::pruneEmptyParentDirs("uploads/{$companyId}/{$slug}/attachments");
        StorageCleanup::pruneEmptyParentDirs("uploads/{$companyId}/{$slug}");
        StorageCleanup::pruneEmptyParentDirs("uploads/{$companyId}/{$id}/attachments");
        StorageCleanup::pruneEmptyParentDirs("uploads/{$companyId}/{$id}");

        return response()->json([
            'ok' => true,
            'mediaRemoved' => $removedFiles,
        ]);
    }

    private function validateArticlePayload(Request $request, bool $isUpdate): array
    {
        return $request->validate([
            'id' => ['nullable', 'string', 'max:100'],
            'companyId' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:100'],
            'menuId' => ['nullable', 'string', 'max:100'],
            'title' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:191'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', Rule::in(['draft', 'published', 'hidden'])],
            'order' => ['nullable', 'integer'],
            'content' => ['nullable', 'array'],
            'images' => ['nullable', 'array'],
            'attachments' => ['nullable', 'array'],
            'pruneUnusedMedia' => ['nullable', 'boolean'],
        ]);
    }

    private function syncArticleMedia(Article $article, bool $pruneUnused): int
    {
        $contentImagePaths = StorageCleanup::extractUploadPathsFromContent($article->content ?? []);
        $metaImagePaths = collect($article->images ?? [])->pluck('path')->filter()->all();
        $keepImagePaths = array_values(array_unique(array_merge($contentImagePaths, $metaImagePaths)));

        $keepAttachmentPaths = array_values(array_unique(
            collect($article->attachments ?? [])->pluck('path')->filter()->all()
        ));

        $allKeepPaths = array_values(array_unique(array_merge($keepImagePaths, $keepAttachmentPaths)));

        // Gắn article_id cho các media vừa upload thuộc bài viết này
        if (count($allKeepPaths) > 0) {
            $hashes = array_map(fn ($p) => MediaFile::hashPath((string) $p), $allKeepPaths);
            MediaFile::query()
                ->whereIn('path_hash', $hashes)
                ->update([
                    'company_id' => $article->company_id,
                    'article_id' => $article->id,
                ]);
        }

        if (! $pruneUnused) {
            return 0;
        }

        $removed = 0;
        $keepSet = array_flip($allKeepPaths);

        $existingMedia = MediaFile::query()->where('article_id', $article->id)->get();
        foreach ($existingMedia as $media) {
            if (! isset($keepSet[$media->path])) {
                StorageCleanup::deletePublicPath($media->path);
                $media->delete();
                $removed++;
            }
        }

        return $removed;
    }
}
