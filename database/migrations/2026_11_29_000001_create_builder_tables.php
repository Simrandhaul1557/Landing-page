<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('city')->nullable();
            $table->string('website')->nullable();
            $table->string('google_url')->nullable();
            $table->json('socials')->nullable();
            $table->string('status')->default('intake');
            $table->timestamps();
            $table->index(['name', 'city']);
        });

        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('kind');           // notes|website|social|google|upload|search|manual
            $table->string('label');
            $table->text('url')->nullable();
            $table->string('status')->default('pending'); // pending|ok|blocked|failed|needs_input
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->longText('content')->nullable();
            $table->json('meta')->nullable();
            $table->text('error')->nullable();
            $table->json('injection_flags')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
        });

        Schema::create('source_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('original_name');
            $table->string('mime');
            $table->unsignedBigInteger('size');
            $table->string('path');
            $table->boolean('is_image')->default(false);
            $table->text('error')->nullable();
            $table->timestamps();
        });

        Schema::create('facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('field', 40);
            $table->text('value');
            $table->string('normalized', 400);
            $table->text('quote')->nullable();
            $table->string('origin', 20)->default('source'); // source|user
            $table->decimal('confidence', 4, 2)->default(0.60);
            $table->string('status', 20)->default('proposed'); // proposed|chosen|rejected
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'field']);
            $table->unique(['business_id', 'field', 'normalized'], 'facts_unique_value');
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('field', 40);
            $table->text('prompt');
            $table->text('reason')->nullable();
            $table->json('options')->nullable();
            $table->text('answer')->nullable();
            $table->string('status', 20)->default('open'); // open|answered|dismissed
            $table->timestamps();
            $table->index(['business_id', 'status']);
        });

        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('status', 20)->default('draft'); // draft|published
            $table->string('mode', 20)->default('offline'); // ai|offline
            $table->json('theme')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('site_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('key', 40);
            $table->string('type', 40);
            $table->unsignedInteger('position')->default(0);
            $table->string('heading')->nullable();
            $table->string('subheading')->nullable();
            $table->longText('body')->nullable();
            $table->json('items')->nullable();
            $table->string('status', 20)->default('ready'); // ready|needs_input
            $table->json('flags')->nullable();
            $table->json('facts')->nullable();
            $table->timestamps();
            $table->index(['site_id', 'position']);
        });

        Schema::create('section_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_section_id')->constrained()->cascadeOnDelete();
            $table->json('payload');
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 40);
            $table->string('driver', 40);
            $table->string('status', 20); // ok|failed|skipped
            $table->text('error')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_runs');
        Schema::dropIfExists('section_revisions');
        Schema::dropIfExists('site_sections');
        Schema::dropIfExists('sites');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('facts');
        Schema::dropIfExists('source_files');
        Schema::dropIfExists('sources');
        Schema::dropIfExists('businesses');
    }
};
