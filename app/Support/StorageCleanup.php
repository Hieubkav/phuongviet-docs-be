<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class StorageCleanup
{
    public static function diskPathFromPublic(string $publicPath): ?string
    {
        $clean = ltrim(str_replace('\\', '/', $publicPath), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }
        if (str_starts_with($clean, 'public/')) {
            $clean = substr($clean, 7);
        }
        if (! str_starts_with($clean, 'uploads/')) {
            return null;
        }

        return $clean;
    }

    public static function deletePublicPath(string $publicPath): bool
    {
        $diskPath = self::diskPathFromPublic($publicPath);
        if (! $diskPath) {
            return false;
        }

        $disk = Storage::disk('public');
        $deleted = false;
        if ($disk->exists($diskPath)) {
            $deleted = $disk->delete($diskPath);
        }

        self::pruneEmptyParentDirs(dirname($diskPath));

        return $deleted;
    }

    public static function pruneEmptyParentDirs(string $dir): void
    {
        $disk = Storage::disk('public');
        $current = str_replace('\\', '/', trim($dir, '/'));

        while ($current !== '' && $current !== '.' && $current !== 'uploads' && str_starts_with($current, 'uploads/')) {
            if (! $disk->exists($current)) {
                $current = dirname($current);
                continue;
            }
            $files = $disk->files($current);
            $dirs = $disk->directories($current);
            if (count($files) === 0 && count($dirs) === 0) {
                $disk->deleteDirectory($current);
                $current = dirname($current);
            } else {
                break;
            }
        }
    }

    /**
     * Thu thập toàn bộ đường dẫn /uploads/... xuất hiện trong nội dung Tiptap JSON.
     *
     * @return list<string>
     */
    public static function extractUploadPathsFromContent(mixed $node): array
    {
        $paths = [];
        $walk = function (mixed $item) use (&$walk, &$paths): void {
            if (! is_array($item)) {
                return;
            }
            if (($item['type'] ?? null) === 'image' && is_string($item['attrs']['src'] ?? null)) {
                $src = $item['attrs']['src'];
                if (str_starts_with($src, '/uploads/')) {
                    $paths[] = $src;
                }
            }
            if (isset($item['content']) && is_array($item['content'])) {
                foreach ($item['content'] as $child) {
                    $walk($child);
                }
            }
        };
        $walk($node);

        return array_values(array_unique($paths));
    }

    public static function remapContentImages(mixed $node, array $pathMap): mixed
    {
        if (! is_array($node)) {
            return $node;
        }
        if (array_is_list($node)) {
            return array_map(fn ($child) => self::remapContentImages($child, $pathMap), $node);
        }
        $out = $node;
        if (($out['type'] ?? null) === 'image' && is_string($out['attrs']['src'] ?? null)) {
            $src = $out['attrs']['src'];
            if (isset($pathMap[$src])) {
                $out['attrs']['src'] = $pathMap[$src];
            }
        }
        if (isset($out['content']) && is_array($out['content'])) {
            $out['content'] = self::remapContentImages($out['content'], $pathMap);
        }

        return $out;
    }
}
