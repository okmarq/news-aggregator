<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('news_provider_states', function (Blueprint $table) {
            $table->string('provider_key')->primary();
            $table->timestamp('last_synced_at')->nullable();
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->timestamp('backoff_until')->nullable();
            $table->timestamps();
        });

        Schema::create('user_preferred_sources', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_id')->constrained('sources')->cascadeOnDelete();
            $table->primary(['user_id', 'source_id']);
        });

        Schema::create('user_preferred_categories', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->primary(['user_id', 'category_id']);
        });

        Schema::create('user_preferred_authors', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('authors')->cascadeOnDelete();
            $table->primary(['user_id', 'author_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_preferred_authors');
        Schema::dropIfExists('user_preferred_categories');
        Schema::dropIfExists('user_preferred_sources');
        Schema::dropIfExists('news_provider_states');
    }
};
