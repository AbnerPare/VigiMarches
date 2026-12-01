<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('category');
            $table->string('url', 500)->unique();
            $table->string('collector');
            $table->boolean('official')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamp('last_collected_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('editions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained()->cascadeOnDelete();
            $table->string('external_key');
            $table->unsignedInteger('number')->nullable();
            $table->string('title');
            $table->date('published_on')->nullable();
            $table->timestamp('retrieved_at');
            $table->string('document_url', 500);
            $table->timestamps();

            $table->unique(['source_id', 'external_key']);
        });

        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->string('fingerprint')->unique();
            $table->string('kind');
            $table->string('reference')->nullable();
            $table->string('authority')->nullable();
            $table->text('object');
            $table->string('procedure_type')->nullable();
            $table->unsignedInteger('quotidien_number')->nullable();
            $table->date('published_on')->nullable();
            $table->date('deadline_on')->nullable();
            $table->timestamps();
        });

        Schema::create('notice_sightings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_id')->constrained()->cascadeOnDelete();
            $table->foreignId('edition_id')->nullable()->constrained()->nullOnDelete();
            $table->string('url', 500);
            $table->text('discrepancy')->nullable();
            $table->timestamp('retrieved_at');
            $table->timestamps();

            $table->unique(['notice_id', 'source_id', 'url']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notice_sightings');
        Schema::dropIfExists('notices');
        Schema::dropIfExists('editions');
        Schema::dropIfExists('sources');
    }
};
