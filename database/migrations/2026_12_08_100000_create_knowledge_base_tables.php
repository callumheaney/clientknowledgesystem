<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('collection_organisation', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->unique(['collection_id', 'organisation_id']);
        });

        Schema::create('guides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('guides')->nullOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->longText('content')->nullable();
            $table->longText('content_html')->nullable();
            $table->json('toc')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['collection_id', 'slug']);
        });

        Schema::create('guide_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guide_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->longText('content')->nullable();
            $table->string('source', 20)->default('web');
            $table->timestamps();
        });

        Schema::create('guide_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guide_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('helpful');
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->unique(['guide_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guide_feedback');
        Schema::dropIfExists('guide_revisions');
        Schema::dropIfExists('guides');
        Schema::dropIfExists('collection_organisation');
        Schema::dropIfExists('collections');
    }
};
