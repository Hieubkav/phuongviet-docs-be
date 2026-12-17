<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 100)->nullable()->unique()->after('name');
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->string('id', 100)->primary();
            $table->string('slug', 150)->unique();
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->string('logo', 500)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->integer('sort_order')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('menus', function (Blueprint $table) {
            $table->string('company_id', 100)->primary();
            $table->longText('items');
            $table->timestamps();

            $table->foreign('company_id')
                ->references('id')
                ->on('companies')
                ->cascadeOnDelete();
        });

        Schema::create('articles', function (Blueprint $table) {
            $table->string('id', 100)->primary();
            $table->string('company_id', 100)->index();
            $table->string('menu_id', 100)->nullable()->index();
            $table->string('title', 255);
            $table->string('slug', 191);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->integer('sort_order')->default(0);
            $table->longText('content')->nullable();
            $table->longText('images')->nullable();
            $table->longText('attachments')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'slug']);
            $table->foreign('company_id')
                ->references('id')
                ->on('companies')
                ->cascadeOnDelete();
        });

        Schema::create('media_files', function (Blueprint $table) {
            $table->string('id', 100)->primary();
            $table->string('company_id', 100)->index();
            $table->string('article_id', 100)->nullable()->index();
            $table->string('type', 20)->default('image')->index(); // image | attachment
            $table->string('name', 255);
            $table->string('stored_name', 255);
            $table->string('path', 500); // /uploads/<company>/<article>/...
            $table->string('path_hash', 64)->unique();
            $table->string('disk_path', 500); // uploads/<company>/<article>/...
            $table->string('mime', 150)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->timestamps();

            $table->foreign('company_id')
                ->references('id')
                ->on('companies')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_files');
        Schema::dropIfExists('articles');
        Schema::dropIfExists('menus');
        Schema::dropIfExists('companies');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
