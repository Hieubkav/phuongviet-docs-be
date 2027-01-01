<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HdsdApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    private function adminToken(): string
    {
        $res = $this->postJson('/api/auth/login', [
            'username' => 'ntnhan',
            'password' => 'Nhan6483@4836483',
        ]);

        $res->assertOk()->assertJson(['ok' => true]);

        return (string) $res->json('token');
    }

    public function test_health_and_public_endpoints(): void
    {
        $this->getJson('/api/health')->assertOk()->assertJson(['ok' => true]);

        $companiesRes = $this->getJson('/api/public/companies')->assertOk();
        $this->assertCount(2, $companiesRes->json('companies'));

        $detail = $this->getJson('/api/public/companies/7fk9xp2mq8vn5al3wr6zt1by4cd9hj2s')->assertOk();
        $detail->assertJsonPath('company.id', 'minh-duc');
        $this->assertGreaterThan(0, count($detail->json('articles')));
    }

    public function test_auth_protects_admin_routes(): void
    {
        $this->getJson('/api/admin/companies')->assertUnauthorized();

        $this->postJson('/api/auth/login', [
            'username' => 'ntnhan',
            'password' => 'wrong-pass',
        ])->assertUnauthorized();

        $token = $this->adminToken();

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.username', 'ntnhan');

        $this->withToken($token)
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('companies', 2);
    }

    public function test_company_menu_article_media_and_cleanup_flow(): void
    {
        $token = $this->adminToken();

        // Create company
        $this->withToken($token)
            ->postJson('/api/admin/companies', [
                'name' => 'Công ty Test',
                'slug' => 'cong-ty-test',
                'description' => 'Mô tả test',
                'status' => 'active',
                'order' => 3,
            ])
            ->assertCreated()
            ->assertJsonPath('company.id', 'cong-ty-test');

        // Auto-created default menu
        $this->withToken($token)
            ->getJson('/api/admin/companies/cong-ty-test/menu')
            ->assertOk()
            ->assertJsonPath('menu.items.0.type', 'toc');

        // Upload image & attachment
        $imgUpload = $this->withToken($token)->post('/api/admin/media/upload', [
            'file' => UploadedFile::fake()->image('huong-dan.png', 200, 100),
            'companyId' => 'cong-ty-test',
            'articleId' => 'art_test1',
            'articleSlug' => 'bai-test',
            'type' => 'image',
        ])->assertCreated();

        $imgPath = (string) $imgUpload->json('item.path');
        $this->assertStringStartsWith('/uploads/cong-ty-test/bai-test/', $imgPath);
        Storage::disk('public')->assertExists(ltrim($imgPath, '/'));

        // Serve file via /uploads/{path}
        $this->get($imgPath)->assertOk();

        // Create article referencing image
        $this->withToken($token)
            ->postJson('/api/admin/articles', [
                'id' => 'art_test1',
                'companyId' => 'cong-ty-test',
                'menuId' => 'grp_1',
                'title' => 'Bài test',
                'slug' => 'bai-test',
                'status' => 'published',
                'content' => [
                    'type' => 'doc',
                    'content' => [
                        ['type' => 'image', 'attrs' => ['src' => $imgPath]],
                    ],
                ],
                'images' => [
                    ['id' => $imgUpload->json('item.id'), 'name' => $imgUpload->json('item.name'), 'path' => $imgPath],
                ],
            ])
            ->assertCreated();

        // Duplicate article
        $dup = $this->withToken($token)
            ->postJson('/api/admin/articles/art_test1/duplicate')
            ->assertCreated();
        $dupId = (string) $dup->json('article.id');
        $this->assertNotEquals('art_test1', $dupId);

        // Update original article removing image -> should prune file from storage
        $this->withToken($token)
            ->putJson('/api/admin/articles/art_test1', [
                'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph']]],
                'images' => [],
                'pruneUnusedMedia' => true,
            ])
            ->assertOk()
            ->assertJsonPath('mediaRemoved', 1);

        Storage::disk('public')->assertMissing(ltrim($imgPath, '/'));

        // Delete duplicated article
        $this->withToken($token)
            ->deleteJson("/api/admin/articles/{$dupId}")
            ->assertOk()
            ->assertJson(['ok' => true]);

        // Export JSON
        $this->withToken($token)
            ->getJson('/api/admin/export/json')
            ->assertOk()
            ->assertJsonPath('format', 'hdsd-workspace-v1');
    }

    public function test_publish_preserves_tiptap_whitespace_text_nodes_and_empty_captions(): void
    {
        $token = $this->adminToken();

        $richContent = [
            'type' => 'doc',
            'content' => [
                [
                    'type' => 'paragraph',
                    'content' => [
                        ['type' => 'text', 'text' => 'Bước 1: '],
                        ['type' => 'text', 'marks' => [['type' => 'bold']], 'text' => 'Chọn PO'],
                        ['type' => 'text', 'text' => ' '],
                        ['type' => 'text', 'marks' => [['type' => 'italic']], 'text' => ' rồi xuất bản'],
                    ],
                ],
                [
                    'type' => 'image',
                    'attrs' => [
                        'src' => '/uploads/minh-duc/test/img.png',
                        'alt' => 'test',
                        'width' => '100%',
                        'align' => 'center',
                        'caption' => '',
                    ],
                ],
            ],
        ];

        // Direct publish (PUT upsert without prior draft save)
        $res = $this->withToken($token)
            ->putJson('/api/admin/articles/art_ws_test', [
                'id' => 'art_ws_test',
                'companyId' => 'minh-duc',
                'menuId' => '',
                'title' => '  Bài viết có khoảng trắng  ',
                'slug' => '',
                'description' => '',
                'status' => 'published',
                'order' => 0,
                'content' => $richContent,
                'images' => [],
                'attachments' => [],
                'pruneUnusedMedia' => true,
            ])
            ->assertOk();

        $res->assertJsonPath('article.title', 'Bài viết có khoảng trắng');
        $res->assertJsonPath('article.status', 'published');
        $res->assertJsonPath('article.content.content.0.content.0.text', 'Bước 1: ');
        $res->assertJsonPath('article.content.content.0.content.2.text', ' ');
        $res->assertJsonPath('article.content.content.0.content.3.text', ' rồi xuất bản');
        $res->assertJsonPath('article.content.content.1.attrs.caption', '');

        // Reload via GET admin & public API
        $reloaded = $this->withToken($token)
            ->getJson('/api/admin/articles/art_ws_test')
            ->assertOk();
        $reloaded->assertJsonPath('article.content.content.0.content.2.text', ' ');
        $reloaded->assertJsonPath('article.content.content.1.attrs.caption', '');

        $publicRes = $this->getJson('/api/public/companies/7fk9xp2mq8vn5al3wr6zt1by4cd9hj2s')->assertOk();
        $pubArticle = collect($publicRes->json('articles'))->firstWhere('id', 'art_ws_test');
        $this->assertNotNull($pubArticle);
        $this->assertSame(' ', $pubArticle['content']['content'][0]['content'][2]['text']);
    }

    public function test_legacy_null_text_nodes_are_self_healed_and_blank_titles_rejected(): void
    {
        $token = $this->adminToken();

        // Simulate legacy corrupted record in DB with "text": null and "caption": null
        \App\Models\Article::query()->create([
            'id' => 'art_corrupt_legacy',
            'company_id' => 'minh-duc',
            'menu_id' => 'md-mua-hang',
            'title' => 'Bài lỗi cũ',
            'slug' => 'bai-loi-cu',
            'status' => 'published',
            'sort_order' => 0,
            'content' => [
                'type' => 'doc',
                'content' => [
                    [
                        'type' => 'paragraph',
                        'content' => [
                            ['type' => 'text', 'text' => 'Trước'],
                            ['type' => 'text', 'text' => null],
                            ['type' => 'text', 'text' => ''],
                            ['type' => 'text', 'text' => 'Sau'],
                        ],
                    ],
                    [
                        'type' => 'image',
                        'attrs' => [
                            'src' => '/uploads/minh-duc/x.png',
                            'caption' => null,
                            'align' => null,
                            'width' => null,
                        ],
                    ],
                ],
            ],
            'images' => [],
            'attachments' => [],
        ]);

        $loaded = $this->withToken($token)
            ->getJson('/api/admin/articles/art_corrupt_legacy')
            ->assertOk();

        // null text recovered to single space, empty string text node stripped
        $nodes = $loaded->json('article.content.content.0.content');
        $this->assertCount(3, $nodes);
        $this->assertSame('Trước', $nodes[0]['text']);
        $this->assertSame(' ', $nodes[1]['text']);
        $this->assertSame('Sau', $nodes[2]['text']);
        $this->assertSame('', $loaded->json('article.content.content.1.attrs.caption'));
        $this->assertSame('center', $loaded->json('article.content.content.1.attrs.align'));
        $this->assertSame('100%', $loaded->json('article.content.content.1.attrs.width'));

        // Whitespace-only title must still fail validation with 422
        $this->withToken($token)
            ->putJson('/api/admin/articles/art_corrupt_legacy', [
                'title' => '   ',
            ])
            ->assertStatus(422);
    }

    public function test_public_menu_excludes_draft_and_hidden_articles(): void
    {
        $detail = $this->getJson('/api/public/companies/7fk9xp2mq8vn5al3wr6zt1by4cd9hj2s')->assertOk();

        $publishedIds = collect($detail->json('articles'))->pluck('id')->all();
        $menuArticleIds = [];
        $walk = function (array $nodes) use (&$walk, &$menuArticleIds): void {
            foreach ($nodes as $n) {
                if (($n['type'] ?? null) === 'article') {
                    $menuArticleIds[] = $n['articleId'] ?? null;
                }
                if (($n['type'] ?? null) === 'group' && is_array($n['children'] ?? null)) {
                    $walk($n['children']);
                }
            }
        };
        $walk($detail->json('menu.items') ?? []);

        $this->assertNotEmpty($menuArticleIds);
        foreach ($menuArticleIds as $aid) {
            $this->assertContains($aid, $publishedIds, "Unpublished article {$aid} leaked into public menu.");
        }
        // Draft article md-bh-tao-hoa-don from seeder must NOT appear in public menu
        $this->assertNotContains('md-bh-tao-hoa-don', $menuArticleIds);
    }

    public function test_settings_dynamic_upload_limits_company_logo_and_admin_users_crud(): void
    {
        $token = $this->adminToken();

        // 1. Settings GET/PUT
        $this->withToken($token)
            ->getJson('/api/admin/settings')
            ->assertOk()
            ->assertJsonPath('settings.maxUploadMb', 30)
            ->assertJsonPath('settings.autoPruneMedia', true);

        $this->withToken($token)
            ->putJson('/api/admin/settings', [
                'maxUploadMb' => 50,
                'autoPruneMedia' => false,
                'allowedAttachmentExt' => 'pdf,docx,txt,csv',
            ])
            ->assertOk()
            ->assertJsonPath('settings.maxUploadMb', 50)
            ->assertJsonPath('settings.autoPruneMedia', false)
            ->assertJsonPath('settings.allowedAttachmentExt', 'pdf,docx,txt,csv');

        // Allowed .txt attachment passes; disallowed .zip fails; blocked .php fails
        $this->withToken($token)->post('/api/admin/media/upload', [
            'file' => UploadedFile::fake()->create('guide.txt', 100, 'text/plain'),
            'companyId' => 'minh-duc',
            'articleId' => 'md-mh-tao-don-hang',
            'type' => 'attachment',
        ])->assertCreated();

        $this->withToken($token)->post('/api/admin/media/upload', [
            'file' => UploadedFile::fake()->create('archive.zip', 100, 'application/zip'),
            'companyId' => 'minh-duc',
            'type' => 'attachment',
        ])->assertStatus(422);

        $this->withToken($token)->post('/api/admin/media/upload', [
            'file' => UploadedFile::fake()->create('shell.php', 10, 'text/x-php'),
            'companyId' => 'minh-duc',
            'type' => 'attachment',
        ])->assertStatus(422);

        // 2. Company Logo upload & reset
        $logoRes = $this->withToken($token)->post('/api/admin/companies/minh-duc/logo', [
            'file' => UploadedFile::fake()->image('company-logo.png', 120, 120),
        ])->assertOk();

        $logoPath = (string) $logoRes->json('company.logo');
        $this->assertStringStartsWith('/uploads/minh-duc/logo/', $logoPath);
        Storage::disk('public')->assertExists(ltrim($logoPath, '/'));

        // Reset logo to empty -> old logo file removed from storage
        $this->withToken($token)->putJson('/api/admin/companies/minh-duc', [
            'logo' => '',
        ])->assertOk();
        Storage::disk('public')->assertMissing(ltrim($logoPath, '/'));

        // 3. Admin Users CRUD
        $listBefore = $this->withToken($token)->getJson('/api/admin/users')->assertOk();
        $this->assertCount(1, $listBefore->json('users'));
        $selfId = (string) $listBefore->json('users.0.id');

        // Cannot delete self
        $this->withToken($token)->deleteJson("/api/admin/users/{$selfId}")->assertStatus(422);

        // Create second admin user
        $createdUser = $this->withToken($token)->postJson('/api/admin/users', [
            'username' => 'qa_staff',
            'password' => 'Secret1234',
        ])->assertCreated();
        $newUserId = (string) $createdUser->json('user.id');
        $this->assertSame('qa_staff', $createdUser->json('user.username'));

        // Duplicate username -> 409
        $this->withToken($token)->postJson('/api/admin/users', [
            'username' => 'qa_staff',
            'password' => 'Secret1234',
        ])->assertStatus(409);

        // New user can log in
        $this->postJson('/api/auth/login', [
            'username' => 'qa_staff',
            'password' => 'Secret1234',
        ])->assertOk();

        // Change password
        $this->withToken($token)->patchJson("/api/admin/users/{$newUserId}", [
            'password' => 'NewPass9999',
        ])->assertOk();

        $this->postJson('/api/auth/login', [
            'username' => 'qa_staff',
            'password' => 'Secret1234',
        ])->assertUnauthorized();

        $this->postJson('/api/auth/login', [
            'username' => 'qa_staff',
            'password' => 'NewPass9999',
        ])->assertOk();

        // Delete new user
        $this->withToken($token)->deleteJson("/api/admin/users/{$newUserId}")->assertOk();
        $this->assertCount(1, $this->withToken($token)->getJson('/api/admin/users')->json('users'));
    }
}
