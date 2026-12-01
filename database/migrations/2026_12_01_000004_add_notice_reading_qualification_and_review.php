<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notices', function (Blueprint $table) {
            $table->json('details')->nullable();
        });

        Schema::table('editions', function (Blueprint $table) {
            $table->string('text_status', 40)->nullable();
            $table->string('text_note')->nullable();
        });

        Schema::create('qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('notice_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('score')->nullable();
            $table->text('justification');
            $table->unsignedTinyInteger('opportunity')->nullable();
            $table->string('status')->default('proposee');
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'notice_id']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->date('review_on');
            $table->string('status')->default('proposee');
            $table->string('document_path')->nullable();
            $table->unsignedInteger('notice_count')->default(0);
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'review_on']);
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('notice_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('offset_days');
            $table->string('channel');
            $table->date('remind_on');
            $table->string('status');
            $table->text('detail')->nullable();
            $table->timestamps();

            $table->unique(['notice_id', 'channel', 'offset_days', 'remind_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('qualifications');

        Schema::table('editions', function (Blueprint $table) {
            $table->dropColumn(['text_status', 'text_note']);
        });

        Schema::table('notices', function (Blueprint $table) {
            $table->dropColumn('details');
        });
    }
};
