<?php

namespace App\Support;

class ApiDocsSpec
{
    public static function baseUrl(): string
    {
        return rtrim(url('/'), '/');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function groups(): array
    {
        return [
            [
                'id' => 'health',
                'title' => 'Health & Media',
                'description' => 'Service health check and direct static asset serving from Laravel Storage.',
                'endpoints' => [
                    [
                        'method' => 'GET',
                        'path' => '/api/health',
                        'auth' => false,
                        'summary' => 'Health check',
                        'notes' => 'Verify that the Laravel backend is reachable and healthy.',
                        'responseStatus' => 200,
                        'response' => [
                            'ok' => true,
                            'service' => 'PV HDSD ERP API',
                            'time' => '2026-12-16T07:00:00.000000Z',
                        ],
                    ],
                    [
                        'method' => 'GET',
                        'path' => '/uploads/{path}',
                        'auth' => false,
                        'summary' => 'Serve uploaded media & attachments',
                        'notes' => 'Streams directly from storage/app/public/uploads/{path} (works on shared PHP hosting without symlinks). Store relative /uploads/... paths in Tiptap JSON and proxy /uploads/:path* from the frontend.',
                        'responseStatus' => 200,
                        'responseRaw' => 'Binary file stream (Content-Type auto-detected, Cache-Control: public, max-age=31536000, immutable)',
                    ],
                ],
            ],
            [
                'id' => 'auth',
                'title' => 'Authentication',
                'description' => 'Laravel Sanctum personal access tokens (7-day TTL). Pass Authorization: Bearer <token> for all /api/admin/* endpoints.',
                'endpoints' => [
                    [
                        'method' => 'POST',
                        'path' => '/api/auth/login',
                        'auth' => false,
                        'summary' => 'Sign in & issue token',
                        'notes' => 'Accepts case-insensitive username or email. Default seeded admin: ntnhan / Nhan6483@4836483.',
                        'request' => [
                            'username' => 'ntnhan',
                            'password' => 'Nhan6483@4836483',
                        ],
                        'responseStatus' => 200,
                        'response' => [
                            'ok' => true,
                            'token' => '1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
                            'user' => [
                                'id' => 1,
                                'name' => 'Quản trị viên',
                                'username' => 'ntnhan',
                                'email' => 'ntnhan@pv-hdsd.local',
                            ],
                        ],
                        'errors' => [
                            '401' => '{"error": "Tài khoản hoặc mật khẩu không đúng."}',
                        ],
                    ],
                    [
                        'method' => 'GET',
                        'path' => '/api/auth/me',
                        'auth' => true,
                        'summary' => 'Get current authenticated user',
                        'notes' => 'Returns 401 when the token is missing, revoked, or expired.',
                        'responseStatus' => 200,
                        'response' => [
                            'ok' => true,
                            'user' => [
                                'id' => 1,
                                'name' => 'Quản trị viên',
                                'username' => 'ntnhan',
                                'email' => 'ntnhan@pv-hdsd.local',
                            ],
                        ],
                    ],
                    [
                        'method' => 'POST',
                        'path' => '/api/auth/logout',
                        'auth' => true,
                        'summary' => 'Sign out & revoke token',
                        'notes' => 'Deletes the active personal access token from the database.',
                        'responseStatus' => 200,
                        'response' => ['ok' => true],
                    ],
                ],
            ],
            [
                'id' => 'public',
                'title' => 'Public Docs',
                'description' => 'Unauthenticated read endpoints for the home portal and /c/[company] reader pages. Only active companies and published articles are returned.',
                'endpoints' => [
                    [
                        'method' => 'GET',
                        'path' => '/api/public/companies',
                        'auth' => false,
                        'summary' => 'List active companies',
                        'notes' => 'Sorted ascending by order, then name.',
                        'responseStatus' => 200,
                        'response' => [
                            'companies' => [
                                [
                                    'id' => 'minh-duc',
                                    'slug' => '7fk9xp2mq8vn5al3wr6zt1by4cd9hj2s',
                                    'name' => 'CÔNG TY MINH ĐỨC',
                                    'description' => 'ERP user guide documentation.',
                                    'status' => 'active',
                                    'order' => 1,
                                    'createdAt' => '2026-01-01T00:00:00.000000Z',
                                    'updatedAt' => '2026-12-15T02:23:16.000000Z',
                                ],
                            ],
                        ],
                    ],
                    [
                        'method' => 'GET',
                        'path' => '/api/public/companies/{slug}',
                        'auth' => false,
                        'summary' => 'Get public company bundle',
                        'notes' => 'Resolves by company.slug (NOT company.id). Returns company, navigation menu tree, and all published articles in a single request.',
                        'responseStatus' => 200,
                        'response' => [
                            'company' => [
                                'id' => 'minh-duc',
                                'slug' => '7fk9xp2mq8vn5al3wr6zt1by4cd9hj2s',
                                'name' => 'CÔNG TY MINH ĐỨC',
                                'description' => '...',
                                'status' => 'active',
                                'order' => 1,
                                'createdAt' => '2026-01-01T00:00:00.000000Z',
                                'updatedAt' => '2026-12-15T02:23:16.000000Z',
                            ],
                            'menu' => [
                                'companyId' => 'minh-duc',
                                'items' => [
                                    ['id' => 'md-toc', 'type' => 'toc', 'title' => 'Mục lục', 'slug' => 'muc-luc', 'order' => 0],
                                    [
                                        'id' => 'md-mua-hang',
                                        'type' => 'group',
                                        'title' => 'Phân hệ Mua hàng',
                                        'slug' => 'mua-hang',
                                        'order' => 1,
                                        'children' => [
                                            ['id' => 'md-mh-tao-don-hang', 'type' => 'article', 'title' => 'Tạo đơn mua hàng', 'slug' => 'tao-don-hang', 'order' => 0, 'articleId' => 'md-mh-tao-don-hang', 'hidden' => false],
                                        ],
                                    ],
                                ],
                            ],
                            'articles' => [
                                [
                                    'id' => 'md-mh-tao-don-hang',
                                    'companyId' => 'minh-duc',
                                    'menuId' => 'md-mua-hang',
                                    'title' => 'Tạo đơn mua hàng',
                                    'slug' => 'tao-don-hang',
                                    'description' => '...',
                                    'status' => 'published',
                                    'order' => 0,
                                    'content' => ['type' => 'doc', 'content' => []],
                                    'images' => [['id' => 'img_1', 'name' => 'img.png', 'path' => '/uploads/minh-duc/tao-don-hang/img.png', 'size' => 12345]],
                                    'attachments' => [['id' => 'att_1', 'name' => 'guide.pdf', 'path' => '/uploads/minh-duc/tao-don-hang/attachments/guide.pdf', 'size' => 283784, 'mime' => 'application/pdf']],
                                    'createdAt' => '2026-03-01T08:00:00.000000Z',
                                    'updatedAt' => '2026-05-10T09:30:00.000000Z',
                                ],
                            ],
                        ],
                        'errors' => [
                            '404' => '{"error": "Không tìm thấy công ty."}',
                        ],
                    ],
                ],
            ],
            [
                'id' => 'admin-dashboard',
                'title' => 'Admin · Dashboard',
                'description' => 'Aggregate counts for the admin overview.',
                'endpoints' => [
                    [
                        'method' => 'GET',
                        'path' => '/api/admin/dashboard',
                        'auth' => true,
                        'summary' => 'Get system statistics',
                        'responseStatus' => 200,
                        'response' => [
                            'companies' => 2,
                            'groups' => 7,
                            'articles' => 13,
                            'published' => 8,
                            'draft' => 5,
                            'media' => 17,
                        ],
                    ],
                ],
            ],
            [
                'id' => 'admin-companies',
                'title' => 'Admin · Companies',
                'description' => 'Manage companies. Creating a company initializes its default TOC menu; deleting cascades menus, articles, and uploads/{id}.',
                'endpoints' => [
                    [
                        'method' => 'GET',
                        'path' => '/api/admin/companies',
                        'auth' => true,
                        'summary' => 'List all companies',
                        'notes' => 'Includes both active and hidden companies sorted by order.',
                        'responseStatus' => 200,
                        'response' => ['companies' => ['...Company[]']],
                    ],
                    [
                        'method' => 'POST',
                        'path' => '/api/admin/companies',
                        'auth' => true,
                        'summary' => 'Create company',
                        'notes' => 'Requires name. Auto-generates slug and id if omitted, creates default TOC menu, and returns 422 on duplicate slug.',
                        'request' => [
                            'id' => 'acme-corp (optional)',
                            'slug' => 'acme-corp (optional, unique)',
                            'name' => 'ACME Corporation',
                            'description' => 'Short description',
                            'logo' => '/uploads/... (optional)',
                            'status' => 'active | hidden',
                            'order' => 3,
                        ],
                        'responseStatus' => 201,
                        'response' => ['company' => '...Company'],
                    ],
                    [
                        'method' => 'GET',
                        'path' => '/api/admin/companies/{id}',
                        'auth' => true,
                        'summary' => 'Get company by ID',
                        'responseStatus' => 200,
                        'response' => ['company' => '...Company'],
                    ],
                    [
                        'method' => 'PUT',
                        'path' => '/api/admin/companies/{id}',
                        'auth' => true,
                        'summary' => 'Update company',
                        'notes' => 'Supports partial updates. Validates slug uniqueness excluding self.',
                        'request' => [
                            'name' => 'ACME Corporation',
                            'slug' => 'acme-corp',
                            'description' => 'Updated description',
                            'status' => 'active',
                            'order' => 1,
                        ],
                        'responseStatus' => 200,
                        'response' => ['company' => '...Company'],
                    ],
                    [
                        'method' => 'DELETE',
                        'path' => '/api/admin/companies/{id}',
                        'auth' => true,
                        'summary' => 'Delete company',
                        'notes' => 'Permanently deletes the company, its menu, articles, media rows, and storage uploads/{id} directory.',
                        'responseStatus' => 200,
                        'response' => ['ok' => true],
                    ],
                ],
            ],
            [
                'id' => 'admin-menus',
                'title' => 'Admin · Menus',
                'description' => 'Recursive navigation tree per company supporting toc, group (nested children), and article nodes.',
                'endpoints' => [
                    [
                        'method' => 'GET',
                        'path' => '/api/admin/companies/{companyId}/menu',
                        'auth' => true,
                        'summary' => 'Get company menu tree',
                        'notes' => 'Auto-initializes a default TOC menu if none exists yet.',
                        'responseStatus' => 200,
                        'response' => [
                            'menu' => [
                                'companyId' => 'minh-duc',
                                'items' => ['...MenuNode[]'],
                            ],
                        ],
                    ],
                    [
                        'method' => 'PUT',
                        'path' => '/api/admin/companies/{companyId}/menu',
                        'auth' => true,
                        'summary' => 'Replace company menu tree',
                        'notes' => 'Atomically replaces the company menu items array.',
                        'request' => [
                            'items' => [
                                ['id' => 'minh-duc-toc', 'type' => 'toc', 'title' => 'Mục lục', 'slug' => 'muc-luc', 'order' => 0],
                                [
                                    'id' => 'grp_inv',
                                    'type' => 'group',
                                    'title' => 'Inventory',
                                    'slug' => 'inventory',
                                    'order' => 1,
                                    'children' => [
                                        ['id' => 'mn_1', 'type' => 'article', 'title' => 'Stock In', 'slug' => 'stock-in', 'order' => 0, 'articleId' => 'art_1', 'hidden' => false],
                                    ],
                                ],
                            ],
                        ],
                        'responseStatus' => 200,
                        'response' => ['menu' => ['companyId' => 'minh-duc', 'items' => ['...MenuNode[]']]],
                    ],
                ],
            ],
            [
                'id' => 'admin-articles',
                'title' => 'Admin · Articles',
                'description' => 'Rich Tiptap JSON article CRUD with automatic unused-media pruning, deep duplication, and menu cleanup.',
                'endpoints' => [
                    [
                        'method' => 'GET',
                        'path' => '/api/admin/articles',
                        'auth' => true,
                        'summary' => 'List articles',
                        'query' => [
                            'companyId' => 'Filter by company ID (optional)',
                            'status' => 'draft | published | hidden (optional)',
                            'q' => 'Search by title or slug (optional)',
                        ],
                        'responseStatus' => 200,
                        'response' => ['articles' => ['...Article[]']],
                    ],
                    [
                        'method' => 'POST',
                        'path' => '/api/admin/articles',
                        'auth' => true,
                        'summary' => 'Create article',
                        'notes' => 'Requires companyId and title. Auto-generates id (art_...) and slug if omitted. Links referenced media records to the article.',
                        'request' => [
                            'id' => 'art_xxx (optional)',
                            'companyId' => 'minh-duc',
                            'menuId' => 'md-mua-hang',
                            'title' => 'Create Purchase Order',
                            'slug' => 'create-purchase-order',
                            'description' => 'Short summary',
                            'status' => 'draft | published | hidden',
                            'order' => 0,
                            'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph']]],
                            'images' => [],
                            'attachments' => [],
                            'pruneUnusedMedia' => false,
                        ],
                        'responseStatus' => 201,
                        'response' => ['article' => '...Article'],
                    ],
                    [
                        'method' => 'GET',
                        'path' => '/api/admin/articles/{id}',
                        'auth' => true,
                        'summary' => 'Get article by ID',
                        'responseStatus' => 200,
                        'response' => ['article' => '...Article'],
                    ],
                    [
                        'method' => 'PUT',
                        'path' => '/api/admin/articles/{id}',
                        'auth' => true,
                        'summary' => 'Upsert article & prune unused media',
                        'notes' => 'Upserts by {id}. When pruneUnusedMedia is true (default), deletes any stored media owned by this article no longer referenced in content, images, or attachments.',
                        'request' => [
                            'companyId' => 'minh-duc',
                            'menuId' => 'md-mua-hang',
                            'title' => 'Updated Title',
                            'slug' => 'updated-title',
                            'description' => '...',
                            'status' => 'published',
                            'order' => 1,
                            'content' => ['type' => 'doc', 'content' => []],
                            'images' => [['id' => 'img_1', 'name' => 'a.png', 'path' => '/uploads/minh-duc/updated-title/a.png', 'size' => 1234]],
                            'attachments' => [['id' => 'att_1', 'name' => 'doc.pdf', 'path' => '/uploads/minh-duc/updated-title/attachments/doc.pdf', 'size' => 5678, 'mime' => 'application/pdf']],
                            'pruneUnusedMedia' => true,
                        ],
                        'responseStatus' => 200,
                        'response' => [
                            'article' => '...Article',
                            'mediaRemoved' => 0,
                        ],
                    ],
                    [
                        'method' => 'POST',
                        'path' => '/api/admin/articles/{id}/duplicate',
                        'auth' => true,
                        'summary' => 'Duplicate article (with images)',
                        'notes' => 'Creates an independent draft copy with unique slug, physically copies images to the new slug folder, remaps Tiptap image src paths, and appends the node to the company menu.',
                        'responseStatus' => 201,
                        'response' => ['article' => '...Article'],
                    ],
                    [
                        'method' => 'DELETE',
                        'path' => '/api/admin/articles/{id}',
                        'auth' => true,
                        'summary' => 'Delete article',
                        'notes' => 'Deletes the article, unlinks its menu node, removes all associated media files from disk, and prunes empty directories.',
                        'responseStatus' => 200,
                        'response' => [
                            'ok' => true,
                            'mediaRemoved' => 3,
                        ],
                    ],
                ],
            ],
            [
                'id' => 'admin-media',
                'title' => 'Admin · Media & Storage',
                'description' => 'Upload and manage images and attachments stored under storage/app/public/uploads/.',
                'endpoints' => [
                    [
                        'method' => 'GET',
                        'path' => '/api/admin/media',
                        'auth' => true,
                        'summary' => 'List media files',
                        'query' => [
                            'companyId' => 'Filter by company ID (optional)',
                            'articleId' => 'Filter by article ID (optional)',
                            'type' => 'image | attachment (optional)',
                        ],
                        'responseStatus' => 200,
                        'response' => [
                            'items' => [
                                [
                                    'id' => 'img_abc123',
                                    'companyId' => 'minh-duc',
                                    'articleId' => 'md-mh-tao-don-hang',
                                    'type' => 'image',
                                    'name' => 'mxodf6f8-img_xxx-image.png',
                                    'storedName' => 'mxodf6f8-img_xxx-image.png',
                                    'path' => '/uploads/minh-duc/tao-don-hang/mxodf6f8-img_xxx-image.png',
                                    'url' => 'http://127.0.0.1:8000/uploads/minh-duc/tao-don-hang/mxodf6f8-img_xxx-image.png',
                                    'mime' => 'image/png',
                                    'size' => 145200,
                                    'updatedAt' => '2026-12-16T07:00:00.000000Z',
                                ],
                            ],
                        ],
                    ],
                    [
                        'method' => 'POST',
                        'path' => '/api/admin/media/upload',
                        'auth' => true,
                        'contentType' => 'multipart/form-data',
                        'summary' => 'Upload image or attachment',
                        'notes' => 'image: jpg,jpeg,png,gif,webp,svg,bmp,avif (max 15 MB). attachment: pdf,doc,docx,xls,xlsx,ppt,pptx,zip (max 30 MB). Always embed item.path in Tiptap content.',
                        'formFields' => [
                            'file' => 'Binary file (required)',
                            'companyId' => 'Company ID (required)',
                            'articleId' => 'Article ID (optional)',
                            'articleSlug' => 'Article slug used as subfolder (optional)',
                            'type' => 'image | attachment (default: image)',
                        ],
                        'responseStatus' => 201,
                        'response' => ['item' => '...MediaItem'],
                    ],
                    [
                        'method' => 'DELETE',
                        'path' => '/api/admin/media/{id}',
                        'auth' => true,
                        'summary' => 'Delete media by ID',
                        'notes' => 'Removes DB row, deletes physical file, and prunes empty parent directories.',
                        'responseStatus' => 200,
                        'response' => ['ok' => true],
                    ],
                    [
                        'method' => 'DELETE',
                        'path' => '/api/admin/media/by-path',
                        'auth' => true,
                        'summary' => 'Delete media by public path',
                        'request' => ['path' => '/uploads/minh-duc/tao-don-hang/attachments/file.pdf'],
                        'responseStatus' => 200,
                        'response' => ['ok' => true],
                    ],
                ],
            ],
            [
                'id' => 'admin-backup',
                'title' => 'Admin · Backup & Reseed',
                'description' => 'Full database + storage export/import (ZIP or JSON) and one-click reset back to initial seed snapshot.',
                'endpoints' => [
                    [
                        'method' => 'GET',
                        'path' => '/api/admin/export/json',
                        'auth' => true,
                        'summary' => 'Export JSON manifest',
                        'notes' => 'Exports full hdsd-workspace-v1 JSON snapshot.',
                        'responseStatus' => 200,
                        'response' => [
                            'exportedAt' => '2026-12-16T07:00:00.000000Z',
                            'format' => 'hdsd-workspace-v1',
                            'companies' => ['...Company[]'],
                            'menus' => ['minh-duc' => '...MenuData'],
                            'articles' => ['minh-duc' => ['...Article[]']],
                            'images' => [],
                            'attachments' => [],
                        ],
                    ],
                    [
                        'method' => 'GET',
                        'path' => '/api/admin/export/zip',
                        'auth' => true,
                        'summary' => 'Download full ZIP archive',
                        'notes' => 'Includes hdsd-workspace.json, data/*, and all public/uploads/* files.',
                        'responseStatus' => 200,
                        'responseRaw' => 'Binary application/zip (Content-Disposition: attachment; filename="hdsd-export-YYYY-MM-DD.zip")',
                    ],
                    [
                        'method' => 'POST',
                        'path' => '/api/admin/import/json',
                        'auth' => true,
                        'contentType' => 'multipart/form-data | application/json',
                        'summary' => 'Import JSON manifest',
                        'notes' => 'Replaces all DB records inside a transaction. Accepts file upload (.json) or raw JSON body.',
                        'responseStatus' => 200,
                        'response' => ['ok' => true, 'companies' => 2, 'articles' => 13],
                    ],
                    [
                        'method' => 'POST',
                        'path' => '/api/admin/import/zip',
                        'auth' => true,
                        'contentType' => 'multipart/form-data',
                        'summary' => 'Import full ZIP archive',
                        'notes' => 'Replaces DB records, extracts public/uploads/* into Laravel Storage, and rebuilds media_files.',
                        'formFields' => [
                            'file' => 'Backup .zip archive, max 100 MB (required)',
                        ],
                        'responseStatus' => 200,
                        'response' => ['ok' => true, 'companies' => 2, 'articles' => 13, 'files' => 17],
                    ],
                    [
                        'method' => 'POST',
                        'path' => '/api/admin/reseed',
                        'auth' => true,
                        'summary' => 'Reset to initial seeder snapshot',
                        'notes' => 'Runs HdsdDataSeeder to wipe and restore both MySQL tables and storage/app/public/uploads.',
                        'responseStatus' => 200,
                        'response' => ['ok' => true, 'companies' => 2, 'articles' => 13, 'media' => 17],
                    ],
                ],
            ],
        ];
    }

    public static function typeScriptTypes(): string
    {
        return <<<'TS'
export type CompanyStatus = "active" | "hidden";

export interface Company {
  id: string;
  slug: string;
  name: string;
  description: string;
  logo?: string;
  status: CompanyStatus;
  order: number;
  createdAt: string;
  updatedAt: string;
}

export type MenuNodeType = "toc" | "group" | "article";

export interface MenuNodeBase {
  id: string;
  type: MenuNodeType;
  title: string;
  slug: string;
  order: number;
  hidden?: boolean;
}

export interface TocNode extends MenuNodeBase {
  type: "toc";
}

export interface GroupNode extends MenuNodeBase {
  type: "group";
  children: MenuNode[];
}

export interface ArticleNode extends MenuNodeBase {
  type: "article";
  articleId: string;
}

export type MenuNode = TocNode | GroupNode | ArticleNode;

export interface MenuData {
  companyId: string;
  items: MenuNode[];
}

export type ArticleStatus = "draft" | "published" | "hidden";

export interface ArticleImage {
  id: string;
  name: string;
  path: string; // "/uploads/<company>/<article>/<file>"
  size?: number;
}

export interface ArticleAttachment {
  id: string;
  name: string;
  path: string; // "/uploads/<company>/<article>/attachments/<file>"
  size?: number;
  mime?: string;
}

export interface Article {
  id: string;
  companyId: string;
  menuId: string;
  title: string;
  slug: string;
  description: string;
  status: ArticleStatus;
  order: number;
  content: Record<string, unknown>; // Tiptap / ProseMirror JSON
  images: ArticleImage[];
  attachments: ArticleAttachment[];
  createdAt: string;
  updatedAt: string;
}

export interface MediaItem {
  id: string;
  companyId: string;
  articleId: string;
  type: "image" | "attachment";
  name: string;
  storedName: string;
  path: string; // "/uploads/..."
  url: string;  // Full URL: "{BASE_URL}/uploads/..."
  mime?: string | null;
  size?: number | null;
  updatedAt: string;
}

export interface DashboardStats {
  companies: number;
  groups: number;
  articles: number;
  published: number;
  draft: number;
  media: number;
}
TS;
    }

    public static function toMarkdown(): string
    {
        $baseUrl = self::baseUrl();
        $lines = [];

        $lines[] = '# PV HDSD ERP — Laravel Backend API Contract';
        $lines[] = '';
        $lines[] = '> **Purpose:** Single source of truth between any Frontend client and the existing Laravel 13 Backend.';
        $lines[] = '> **AI Agent Rule:** Modify **Frontend code only** to conform to this contract. Do **NOT** invent endpoints/fields and do **NOT** modify the Backend.';
        $lines[] = '';
        $lines[] = '## Connection & Conventions';
        $lines[] = '';
        $lines[] = "- **Base URL (local):** `{$baseUrl}`";
        $lines[] = "- **API Prefix:** `{$baseUrl}/api`";
        $lines[] = "- **Media URL:** `{$baseUrl}/uploads/{path}` (or rewrite `/uploads/:path* -> {$baseUrl}/uploads/:path*`)";
        $lines[] = '- **JSON Headers:** `Accept: application/json` and `Content-Type: application/json` (omit `Content-Type` for `multipart/form-data`).';
        $lines[] = '- **Admin Auth:** `Authorization: Bearer <sanctum_token>` (7-day TTL from `POST /api/auth/login`).';
        $lines[] = '- **Default Seeded Admin:** `username: "ntnhan"`, `password: "Nhan6483@4836483"`.';
        $lines[] = '- **JSON Casing:** Strict **`camelCase`** across all requests and responses (`companyId`, `menuId`, `articleId`, `createdAt`, `updatedAt`, `order`).';
        $lines[] = '- **Error Payloads:**';
        $lines[] = '  - `401 Unauthorized`: `{"message": "Unauthenticated."}` or `{"error": "..."}` → redirect to `/login`.';
        $lines[] = '  - `404 Not Found`: `{"error": "..."}`';
        $lines[] = '  - `422 Unprocessable Entity`: `{"error": "..."}` or `{"message": "...", "errors": { "field": ["..."] }}`.';
        $lines[] = '';
        $lines[] = '## Integration Rules (Do Not Violate)';
        $lines[] = '';
        $lines[] = '1. **Store relative `/uploads/...` paths** (from `item.path`) inside Tiptap JSON `content`, `images`, and `attachments` — never hardcode `http://127.0.0.1:8000`.';
        $lines[] = '2. **Distinguish `company.id` vs `company.slug`:** `GET /api/public/companies/{slug}` takes `company.slug`; all `/api/admin/*` endpoints take `company.id`.';
        $lines[] = '3. **Article + Menu Sync:** Save article via `PUT /api/admin/articles/{id}`, then call `PUT /api/admin/companies/{companyId}/menu` to sync its sidebar node if needed.';
        $lines[] = '4. **Auto Media Pruning:** `PUT /api/admin/articles/{id}` defaults to `pruneUnusedMedia: true` and deletes unreferenced files owned by the article.';
        $lines[] = '5. **Recommended Next.js Pattern:** Keep the Sanctum token in an `httpOnly` cookie and forward calls through a server-side proxy `/api/backend/[...path]`.';
        $lines[] = '';
        $lines[] = '## TypeScript Interfaces';
        $lines[] = '';
        $lines[] = '```ts';
        $lines[] = self::typeScriptTypes();
        $lines[] = '```';
        $lines[] = '';
        $lines[] = '---';
        $lines[] = '';
        $lines[] = '## Endpoints';
        $lines[] = '';

        foreach (self::groups() as $group) {
            $lines[] = '### '.$group['title'];
            $lines[] = '';
            $lines[] = $group['description'];
            $lines[] = '';

            foreach ($group['endpoints'] as $ep) {
                $authLabel = $ep['auth'] ? 'Bearer Token (Admin)' : 'Public';
                $lines[] = "#### `{$ep['method']} {$ep['path']}` — {$ep['summary']}";
                $lines[] = '';
                $lines[] = "- **Auth:** {$authLabel}";
                if (! empty($ep['contentType'])) {
                    $lines[] = "- **Content-Type:** `{$ep['contentType']}`";
                }
                if (! empty($ep['notes'])) {
                    $lines[] = "- **Notes:** {$ep['notes']}";
                }

                if (! empty($ep['query'])) {
                    $lines[] = '- **Query Parameters:**';
                    foreach ($ep['query'] as $k => $desc) {
                        $lines[] = "  - `{$k}`: {$desc}";
                    }
                }

                if (! empty($ep['formFields'])) {
                    $lines[] = '- **Form Data (`multipart/form-data`):**';
                    foreach ($ep['formFields'] as $k => $desc) {
                        $lines[] = "  - `{$k}`: {$desc}";
                    }
                }

                if (! empty($ep['request'])) {
                    $lines[] = '- **Request Body (JSON):**';
                    $lines[] = '```json';
                    $lines[] = json_encode($ep['request'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    $lines[] = '```';
                }

                $status = $ep['responseStatus'] ?? 200;
                if (! empty($ep['responseRaw'])) {
                    $lines[] = "- **Response (`{$status}`):** {$ep['responseRaw']}";
                } elseif (isset($ep['response'])) {
                    $lines[] = "- **Response (`{$status}` JSON):**";
                    $lines[] = '```json';
                    $lines[] = json_encode($ep['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    $lines[] = '```';
                }

                if (! empty($ep['errors'])) {
                    $lines[] = '- **Errors:**';
                    foreach ($ep['errors'] as $code => $body) {
                        $lines[] = "  - `{$code}`: `{$body}`";
                    }
                }

                $lines[] = '';
            }
        }

        return implode("\n", $lines)."\n";
    }

    public static function aiAgentPrompt(): string
    {
        $md = self::toMarkdown();

        return <<<PROMPT
Below is the complete, production-ready Laravel Backend API contract (MySQL + Storage + Sanctum) for the PV HDSD ERP project.
Read it carefully and ONLY modify Frontend code to match this exact contract (do NOT change the Backend and do NOT invent undocumented endpoints or fields).

{$md}
PROMPT;
    }

    /**
     * OpenAPI 3.1.0 specification for Postman, Insomnia, Orval, and code generators.
     *
     * @return array<string, mixed>
     */
    public static function toOpenApi(): array
    {
        $baseUrl = self::baseUrl();

        $description = <<<MD
Laravel 13 REST API + Storage for **PV HDSD ERP**.

- **Raw Markdown Spec (AI Agent Ready):** [`/docs.md`]({$baseUrl}/docs.md)
- **Default Seeded Admin:** `ntnhan` / `Nhan6483@4836483`
- **Auth:** `Authorization: Bearer <sanctum_token>` (7-day TTL)
MD;

        $tags = [];
        $paths = [];

        foreach (self::groups() as $group) {
            $tagName = $group['title'];
            $tags[] = [
                'name' => $tagName,
                'description' => $group['description'],
            ];

            foreach ($group['endpoints'] as $ep) {
                $path = $ep['path'];
                $method = strtolower($ep['method']);

                $operation = [
                    'tags' => [$tagName],
                    'summary' => $ep['summary'],
                    'description' => $ep['notes'] ?? $ep['summary'],
                    'operationId' => $method.'_'.trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $path), '_'),
                    'responses' => [],
                ];

                if (! empty($ep['auth'])) {
                    $operation['security'] = [['bearerAuth' => []]];
                }

                $parameters = [];
                if (preg_match_all('/\{([^}]+)\}/', $path, $matches)) {
                    foreach ($matches[1] as $paramName) {
                        $paramDesc = match ($paramName) {
                            'slug' => 'Public company slug (company.slug)',
                            'companyId' => 'Company ID (company.id)',
                            'path' => 'Relative file path under /uploads/',
                            default => 'Resource identifier',
                        };
                        $parameters[] = [
                            'name' => $paramName,
                            'in' => 'path',
                            'required' => true,
                            'description' => $paramDesc,
                            'schema' => ['type' => 'string'],
                        ];
                    }
                }

                if (! empty($ep['query'])) {
                    foreach ($ep['query'] as $qName => $qDesc) {
                        $parameters[] = [
                            'name' => $qName,
                            'in' => 'query',
                            'required' => false,
                            'description' => $qDesc,
                            'schema' => ['type' => 'string'],
                        ];
                    }
                }

                if (count($parameters) > 0) {
                    $operation['parameters'] = $parameters;
                }

                if (! empty($ep['formFields'])) {
                    $props = [];
                    $required = [];
                    foreach ($ep['formFields'] as $field => $desc) {
                        if (str_contains($desc, 'required')) {
                            $required[] = $field;
                        }
                        if ($field === 'file') {
                            $props[$field] = ['type' => 'string', 'format' => 'binary', 'description' => $desc];
                        } elseif ($field === 'type') {
                            $props[$field] = ['type' => 'string', 'enum' => ['image', 'attachment'], 'default' => 'image', 'description' => $desc];
                        } else {
                            $props[$field] = ['type' => 'string', 'description' => $desc];
                        }
                    }
                    $schema = ['type' => 'object', 'properties' => $props];
                    if (count($required) > 0) {
                        $schema['required'] = $required;
                    }
                    $operation['requestBody'] = [
                        'required' => true,
                        'content' => ['multipart/form-data' => ['schema' => $schema]],
                    ];
                } elseif (! empty($ep['request'])) {
                    $operation['requestBody'] = [
                        'required' => true,
                        'content' => [
                            'application/json' => [
                                'schema' => self::inferJsonSchema($ep['request']),
                                'example' => $ep['request'],
                            ],
                        ],
                    ];
                }

                $status = (string) ($ep['responseStatus'] ?? 200);
                if (! empty($ep['responseRaw'])) {
                    $ct = str_contains($ep['responseRaw'], 'zip') ? 'application/zip' : 'application/octet-stream';
                    $operation['responses'][$status] = [
                        'description' => $ep['responseRaw'],
                        'content' => [$ct => ['schema' => ['type' => 'string', 'format' => 'binary']]],
                    ];
                } else {
                    $operation['responses'][$status] = [
                        'description' => 'Success',
                        'content' => [
                            'application/json' => [
                                'schema' => self::inferJsonSchema($ep['response'] ?? ['ok' => true]),
                                'example' => $ep['response'] ?? ['ok' => true],
                            ],
                        ],
                    ];
                }

                if (! empty($ep['auth'])) {
                    $operation['responses']['401'] = [
                        'description' => 'Unauthenticated',
                        'content' => [
                            'application/json' => [
                                'schema' => ['$ref' => '#/components/schemas/ErrorResponse'],
                                'example' => ['message' => 'Unauthenticated.'],
                            ],
                        ],
                    ];
                }

                $paths[$path][$method] = $operation;
            }
        }

        return [
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'PV HDSD ERP — Laravel API',
                'version' => '2.0.0',
                'description' => $description,
            ],
            'servers' => [['url' => $baseUrl, 'description' => 'Active Laravel Server']],
            'tags' => $tags,
            'paths' => $paths,
            'components' => [
                'securitySchemes' => [
                    'bearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'Sanctum Token',
                    ],
                ],
                'schemas' => [
                    'Company' => [
                        'type' => 'object',
                        'required' => ['id', 'slug', 'name', 'status', 'order', 'createdAt', 'updatedAt'],
                        'properties' => [
                            'id' => ['type' => 'string'],
                            'slug' => ['type' => 'string'],
                            'name' => ['type' => 'string'],
                            'description' => ['type' => 'string'],
                            'logo' => ['type' => ['string', 'null']],
                            'status' => ['type' => 'string', 'enum' => ['active', 'hidden']],
                            'order' => ['type' => 'integer'],
                            'createdAt' => ['type' => 'string', 'format' => 'date-time'],
                            'updatedAt' => ['type' => 'string', 'format' => 'date-time'],
                        ],
                    ],
                    'MenuNode' => [
                        'type' => 'object',
                        'required' => ['id', 'type', 'title', 'slug', 'order'],
                        'properties' => [
                            'id' => ['type' => 'string'],
                            'type' => ['type' => 'string', 'enum' => ['toc', 'group', 'article']],
                            'title' => ['type' => 'string'],
                            'slug' => ['type' => 'string'],
                            'order' => ['type' => 'integer'],
                            'hidden' => ['type' => 'boolean'],
                            'articleId' => ['type' => 'string'],
                            'children' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/MenuNode']],
                        ],
                    ],
                    'MenuData' => [
                        'type' => 'object',
                        'required' => ['companyId', 'items'],
                        'properties' => [
                            'companyId' => ['type' => 'string'],
                            'items' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/MenuNode']],
                        ],
                    ],
                    'Article' => [
                        'type' => 'object',
                        'required' => ['id', 'companyId', 'menuId', 'title', 'slug', 'status', 'order', 'content', 'images', 'attachments'],
                        'properties' => [
                            'id' => ['type' => 'string'],
                            'companyId' => ['type' => 'string'],
                            'menuId' => ['type' => 'string'],
                            'title' => ['type' => 'string'],
                            'slug' => ['type' => 'string'],
                            'description' => ['type' => 'string'],
                            'status' => ['type' => 'string', 'enum' => ['draft', 'published', 'hidden']],
                            'order' => ['type' => 'integer'],
                            'content' => ['type' => 'object'],
                            'images' => ['type' => 'array', 'items' => ['type' => 'object']],
                            'attachments' => ['type' => 'array', 'items' => ['type' => 'object']],
                            'createdAt' => ['type' => 'string', 'format' => 'date-time'],
                            'updatedAt' => ['type' => 'string', 'format' => 'date-time'],
                        ],
                    ],
                    'MediaItem' => [
                        'type' => 'object',
                        'required' => ['id', 'companyId', 'type', 'name', 'storedName', 'path', 'url'],
                        'properties' => [
                            'id' => ['type' => 'string'],
                            'companyId' => ['type' => 'string'],
                            'articleId' => ['type' => 'string'],
                            'type' => ['type' => 'string', 'enum' => ['image', 'attachment']],
                            'name' => ['type' => 'string'],
                            'storedName' => ['type' => 'string'],
                            'path' => ['type' => 'string'],
                            'url' => ['type' => 'string', 'format' => 'uri'],
                            'mime' => ['type' => ['string', 'null']],
                            'size' => ['type' => ['integer', 'null']],
                            'updatedAt' => ['type' => 'string', 'format' => 'date-time'],
                        ],
                    ],
                    'ErrorResponse' => [
                        'type' => 'object',
                        'properties' => [
                            'error' => ['type' => 'string'],
                            'message' => ['type' => 'string'],
                            'errors' => ['type' => 'object'],
                        ],
                    ],
                ],
            ],
        ];
    }

    private static function inferJsonSchema(mixed $value): array
    {
        if (is_bool($value)) {
            return ['type' => 'boolean', 'example' => $value];
        }
        if (is_int($value)) {
            return ['type' => 'integer', 'example' => $value];
        }
        if (is_float($value)) {
            return ['type' => 'number', 'example' => $value];
        }
        if (is_string($value)) {
            return match ($value) {
                '...Company' => ['$ref' => '#/components/schemas/Company'],
                '...Article' => ['$ref' => '#/components/schemas/Article'],
                '...MediaItem' => ['$ref' => '#/components/schemas/MediaItem'],
                '...MenuData' => ['$ref' => '#/components/schemas/MenuData'],
                default => ['type' => 'string', 'example' => $value],
            };
        }
        if (is_array($value)) {
            if ($value === []) {
                return ['type' => 'array', 'items' => ['type' => 'object']];
            }
            if (array_is_list($value)) {
                $first = $value[0];

                return match ($first) {
                    '...Company[]' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/Company']],
                    '...Article[]' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/Article']],
                    '...MenuNode[]' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/MenuNode']],
                    default => ['type' => 'array', 'items' => self::inferJsonSchema($first)],
                };
            }
            $props = [];
            foreach ($value as $k => $v) {
                $props[(string) $k] = self::inferJsonSchema($v);
            }

            return ['type' => 'object', 'properties' => $props];
        }

        return ['type' => 'object'];
    }
}
