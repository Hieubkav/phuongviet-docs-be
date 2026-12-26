<?php

namespace App\Support;

class TiptapContentSanitizer
{
    /**
     * Block container nodes whose ProseMirror schema requires at least one child block (block+).
     */
    private const BLOCK_PLUS_TYPES = [
        'doc',
        'blockquote',
        'callout',
        'listItem',
        'tableCell',
        'tableHeader',
    ];

    public static function defaultDocument(): array
    {
        return [
            'type' => 'doc',
            'content' => [
                ['type' => 'paragraph'],
            ],
        ];
    }

    /**
     * Sanitize a Tiptap/ProseMirror JSON document so it never contains invalid nodes
     * (such as text nodes with null/empty text that crash ProseMirror Node.fromJSON).
     */
    public static function sanitize(mixed $doc): array
    {
        if (! is_array($doc) || ($doc['type'] ?? null) !== 'doc') {
            return self::defaultDocument();
        }

        $sanitized = self::sanitizeNode($doc);
        if (! is_array($sanitized) || ($sanitized['type'] ?? null) !== 'doc') {
            return self::defaultDocument();
        }

        if (empty($sanitized['content']) || ! is_array($sanitized['content'])) {
            $sanitized['content'] = [['type' => 'paragraph']];
        }

        return $sanitized;
    }

    private static function sanitizeNode(mixed $node): ?array
    {
        if (! is_array($node)) {
            return null;
        }

        $type = $node['type'] ?? null;
        if (! is_string($type) || $type === '') {
            return null;
        }

        if ($type === 'text') {
            $text = $node['text'] ?? null;

            // Recover whitespace text nodes previously corrupted to null by ConvertEmptyStringsToNull.
            if ($text === null) {
                $text = ' ';
            }

            if (! is_string($text) || $text === '') {
                return null;
            }

            $out = $node;
            $out['text'] = $text;

            if (array_key_exists('marks', $out)) {
                if (is_array($out['marks'])) {
                    $validMarks = array_values(array_filter(
                        $out['marks'],
                        fn ($m) => is_array($m) && is_string($m['type'] ?? null) && $m['type'] !== '',
                    ));
                    if (count($validMarks) > 0) {
                        $out['marks'] = $validMarks;
                    } else {
                        unset($out['marks']);
                    }
                } else {
                    unset($out['marks']);
                }
            }

            return $out;
        }

        $out = $node;

        if ($type === 'image' && isset($out['attrs']) && is_array($out['attrs'])) {
            if (array_key_exists('caption', $out['attrs']) && $out['attrs']['caption'] === null) {
                $out['attrs']['caption'] = '';
            }
            if (array_key_exists('align', $out['attrs']) && ($out['attrs']['align'] === null || $out['attrs']['align'] === '')) {
                $out['attrs']['align'] = 'center';
            }
            if (array_key_exists('width', $out['attrs']) && ($out['attrs']['width'] === null || $out['attrs']['width'] === '')) {
                $out['attrs']['width'] = '100%';
            }
        }

        if (array_key_exists('content', $out)) {
            if (is_array($out['content'])) {
                $children = [];
                foreach ($out['content'] as $child) {
                    $cleanChild = self::sanitizeNode($child);
                    if ($cleanChild !== null) {
                        $children[] = $cleanChild;
                    }
                }

                if (count($children) > 0) {
                    $out['content'] = $children;
                } elseif (in_array($type, self::BLOCK_PLUS_TYPES, true)) {
                    $out['content'] = [['type' => 'paragraph']];
                } else {
                    unset($out['content']);
                }
            } elseif (in_array($type, self::BLOCK_PLUS_TYPES, true)) {
                $out['content'] = [['type' => 'paragraph']];
            } else {
                unset($out['content']);
            }
        } elseif (in_array($type, self::BLOCK_PLUS_TYPES, true)) {
            $out['content'] = [['type' => 'paragraph']];
        }

        return $out;
    }
}
