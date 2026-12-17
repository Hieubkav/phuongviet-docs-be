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
}
