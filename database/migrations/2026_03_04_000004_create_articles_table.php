<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $isMysql = Schema::getConnection()->getDriverName() === 'mysql';

        Schema::create('articles', function (Blueprint $table) use ($isMysql) {
            // MySQL optimization: store UUID PK as fixed-width BINARY(16) (smaller + faster indexes).
            // API continues to expose canonical UUID strings.
            if ($isMysql) {
                $table->binary('id');
            } else {
                $table->uuid('id')->primary();
            }

            $table->foreignId('source_id')->constrained('sources');
            $table->string('external_id')->nullable()->index();

            $table->string('title');
            $table->text('description')->nullable();
            $table->longText('content')->nullable();

           $table->string('url', 2048);
            if ($isMysql) {
                // We'll ALTER this column to BINARY(32) below for efficient unique indexing.
                $table->binary('url_hash');
            } else {
                $table->char('url_hash', 64)->unique();
            }
            $table->text('image_url')->nullable();

            $table->foreignId('author_id')->nullable()->constrained('authors');
            $table->foreignId('category_id')->nullable()->constrained('categories');

            $table->string('language', 10)->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('fetched_at')->nullable()->index();

            $table->json('raw')->nullable();
            $table->timestamps();

            // Helpful composite indices for listing pages.
            // NOTE: on MySQL, these include id, so they are added after id is altered to BINARY(16).
            if (!$isMysql) {
                $table->index(['source_id', 'published_at', 'id'], 'articles_source_published_id_idx');
                $table->index(['published_at', 'id'], 'articles_published_id_idx');
            }
        });

        if ($isMysql) {
            // Convert BLOB to fixed-width BINARY(16) so MySQL can index it efficiently.
            DB::statement('ALTER TABLE articles MODIFY id BINARY(16) NOT NULL');
            DB::statement('ALTER TABLE articles ADD PRIMARY KEY (id)');

            // Convert BLOB to fixed-width BINARY(32) so MySQL can index it efficiently.
            DB::statement('ALTER TABLE articles MODIFY url_hash BINARY(32) NOT NULL');

            Schema::table('articles', function (Blueprint $table) {
                $table->unique('url_hash', 'articles_url_hash_unique');
                $table->fullText(['title', 'description', 'content'], 'articles_fulltext');

                // Add the id-including composite indexes now that id is fixed-width.
                $table->index(['source_id', 'published_at', 'id'], 'articles_source_published_id_idx');
                $table->index(['published_at', 'id'], 'articles_published_id_idx');
            });
        } else {
            // Full-text index (MySQL only). On other DBs this will be skipped.
            // (kept empty intentionally for portability)
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
