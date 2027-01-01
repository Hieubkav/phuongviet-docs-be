<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AppSetting extends Model
{
    protected $table = 'app_settings';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
    ];

    public const DEFAULT_MAX_UPLOAD_MB = 30;

    public const DEFAULT_AUTO_PRUNE_MEDIA = true;

    public const DEFAULT_ALLOWED_ATTACHMENT_EXT = 'pdf,doc,docx,xls,xlsx,ppt,pptx,zip,rar,7z,txt,csv,rtf,jpg,jpeg,png,gif,webp';

    public static function defaults(): array
    {
        return [
            'maxUploadMb' => self::DEFAULT_MAX_UPLOAD_MB,
            'autoPruneMedia' => self::DEFAULT_AUTO_PRUNE_MEDIA,
            'allowedAttachmentExt' => self::DEFAULT_ALLOWED_ATTACHMENT_EXT,
        ];
    }

    public static function getConfig(): array
    {
        $defaults = self::defaults();

        try {
            if (! Schema::hasTable('app_settings')) {
                return $defaults;
            }

            $row = self::query()->find('general');
            if (! $row || ! $row->value) {
                return $defaults;
            }

            $decoded = json_decode((string) $row->value, true);
            if (! is_array($decoded)) {
                return $defaults;
            }

            return self::normalize($decoded);
        } catch (\Throwable) {
            return $defaults;
        }
    }

    public static function saveConfig(array $input): array
    {
        $normalized = self::normalize($input);

        self::query()->updateOrCreate(
            ['key' => 'general'],
            ['value' => json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
        );

        return $normalized;
    }

    public static function normalize(array $input): array
    {
        $maxUploadMb = isset($input['maxUploadMb']) && is_numeric($input['maxUploadMb'])
            ? (int) round((float) $input['maxUploadMb'])
            : self::DEFAULT_MAX_UPLOAD_MB;
        $maxUploadMb = max(1, min(500, $maxUploadMb));

        $autoPruneMedia = array_key_exists('autoPruneMedia', $input)
            ? (bool) $input['autoPruneMedia']
            : self::DEFAULT_AUTO_PRUNE_MEDIA;

        $extRaw = array_key_exists('allowedAttachmentExt', $input)
            ? (string) ($input['allowedAttachmentExt'] ?? '')
            : self::DEFAULT_ALLOWED_ATTACHMENT_EXT;

        $exts = self::parseExtensions($extRaw);

        return [
            'maxUploadMb' => $maxUploadMb,
            'autoPruneMedia' => $autoPruneMedia,
            'allowedAttachmentExt' => implode(',', $exts),
        ];
    }

    /**
     * @return list<string>
     */
    public static function parseExtensions(string $raw): array
    {
        $parts = preg_split('/[\s,;]+/', strtolower(trim($raw))) ?: [];
        $clean = [];
        foreach ($parts as $part) {
            $ext = ltrim(trim($part), '.');
            if ($ext !== '' && preg_match('/^[a-z0-9]{1,15}$/', $ext)) {
                $clean[$ext] = $ext;
            }
        }

        return array_values($clean);
    }
}
