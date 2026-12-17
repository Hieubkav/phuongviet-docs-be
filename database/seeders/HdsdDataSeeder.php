<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Company;
use App\Models\MediaFile;
use App\Models\Menu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HdsdDataSeeder extends Seeder
{
    public function run(): void
    {
        $dataRoot = database_path('seeders/data');
        $uploadsSource = database_path('seeders/uploads');
        $companiesFile = $dataRoot.'/companies.json';

        if (! File::exists($companiesFile)) {
            $this->command?->warn("Không tìm thấy file seed: {$companiesFile}");

            return;
        }

        $companiesPayload = json_decode(File::get($companiesFile), true) ?: [];
        $companies = $companiesPayload['companies'] ?? [];

        // 1. Khôi phục toàn bộ file uploads mẫu vào storage/app/public/uploads
        $disk = Storage::disk('public');
        if ($disk->exists('uploads')) {
            $disk->deleteDirectory('uploads');
        }
        $disk->makeDirectory('uploads');

        if (File::isDirectory($uploadsSource)) {
            foreach (File::allFiles($uploadsSource) as $file) {
                $relPath = str_replace('\\', '/', $file->getRelativePathname());
                $disk->put('uploads/'.$relPath, File::get($file->getPathname()));
            }
        }

        // 2. Xóa và nạp lại dữ liệu chuẩn từ snapshot FE (giữ nguyên toàn bộ ID, slug, nội dung, ảnh, file đính kèm)
        DB::transaction(function () use ($companies, $dataRoot, $disk): void {
            MediaFile::query()->delete();
            Article::query()->delete();
            Menu::query()->delete();
            Company::query()->delete();

            $pathMetaMap = []; // path => [id, companyId, articleId, type, name, mime, size]

            foreach ($companies as $c) {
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

                // Menu
                $menuFile = $dataRoot."/companies/{$companyId}/menu.json";
                $menuItems = Menu::defaultItems($companyId);
                if (File::exists($menuFile)) {
                    $menuPayload = json_decode(File::get($menuFile), true) ?: [];
                    $menuItems = $menuPayload['items'] ?? $menuItems;
                }

                Menu::query()->create([
                    'company_id' => $companyId,
                    'items' => $menuItems,
                ]);

                // Articles
                $articlesFile = $dataRoot."/companies/{$companyId}/articles.json";
                if (File::exists($articlesFile)) {
                    $articlesPayload = json_decode(File::get($articlesFile), true) ?: [];
                    $articles = $articlesPayload['articles'] ?? [];

                    foreach ($articles as $a) {
                        $articleId = (string) ($a['id'] ?? ('art_'.Str::random(10)));
                        $images = is_array($a['images'] ?? null) ? $a['images'] : [];
                        $attachments = is_array($a['attachments'] ?? null) ? $a['attachments'] : [];

                        Article::query()->create([
                            'id' => $articleId,
                            'company_id' => $companyId,
                            'menu_id' => (string) ($a['menuId'] ?? ''),
                            'title' => (string) ($a['title'] ?? ''),
                            'slug' => (string) ($a['slug'] ?? $articleId),
                            'description' => (string) ($a['description'] ?? ''),
                            'status' => (string) ($a['status'] ?? 'draft'),
                            'sort_order' => (int) ($a['order'] ?? 0),
                            'content' => $a['content'] ?? ['type' => 'doc', 'content' => [['type' => 'paragraph']]],
                            'images' => $images,
                            'attachments' => $attachments,
                            'created_at' => ! empty($a['createdAt']) ? Carbon::parse($a['createdAt']) : now(),
                            'updated_at' => ! empty($a['updatedAt']) ? Carbon::parse($a['updatedAt']) : now(),
                        ]);

                        foreach ($images as $img) {
                            if (empty($img['path'])) {
                                continue;
                            }
                            $pathMetaMap[(string) $img['path']] = [
                                'id' => (string) ($img['id'] ?? ('img_'.Str::lower(Str::random(10)))),
                                'company_id' => $companyId,
                                'article_id' => $articleId,
                                'type' => 'image',
                                'name' => (string) ($img['name'] ?? basename((string) $img['path'])),
                                'mime' => $img['mime'] ?? null,
                                'size' => isset($img['size']) ? (int) $img['size'] : null,
                            ];
                        }

                        foreach ($attachments as $att) {
                            if (empty($att['path'])) {
                                continue;
                            }
                            $pathMetaMap[(string) $att['path']] = [
                                'id' => (string) ($att['id'] ?? ('att_'.Str::lower(Str::random(10)))),
                                'company_id' => $companyId,
                                'article_id' => $articleId,
                                'type' => 'attachment',
                                'name' => (string) ($att['name'] ?? basename((string) $att['path'])),
                                'mime' => $att['mime'] ?? null,
                                'size' => isset($att['size']) ? (int) $att['size'] : null,
                            ];
                        }
                    }
                }
            }

            // 3. Đồng bộ bảng media_files từ toàn bộ file đã copy vào storage/app/public/uploads
            $usedIds = [];
            foreach ($disk->allFiles('uploads') as $diskPath) {
                $diskPath = str_replace('\\', '/', $diskPath);
                $publicPath = '/'.$diskPath;
                $parts = explode('/', $diskPath); // uploads/<company>/<article>/...
                $companyId = $parts[1] ?? null;

                if (! $companyId || ! Company::query()->whereKey($companyId)->exists()) {
                    continue;
                }

                $meta = $pathMetaMap[$publicPath] ?? null;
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
        });
    }
}
