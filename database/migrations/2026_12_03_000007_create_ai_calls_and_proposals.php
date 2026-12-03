<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Each call to a language model is logged with its real cost, and each answer
     * becomes a proposal that a person accepts or rejects before anything is written.
     */
    public function up(): void
    {
        Schema::create('ai_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('task', 40);
            $table->string('lane', 20);
            $table->string('model', 120);
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedBigInteger('cost_millionths')->default(0);
            $table->string('outcome', 20);
            $table->string('error', 120)->nullable();
            $table->timestamps();

            $table->index(['company_id', 'created_at']);
            $table->index(['lane', 'created_at']);
        });

        Schema::create('ai_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ai_call_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('notice_id')->constrained()->cascadeOnDelete();
            $table->string('task', 40);
            $table->string('verdict', 20);
            $table->unsignedTinyInteger('confidence')->nullable();
            $table->text('motive');
            $table->text('quote');
            $table->string('status', 20)->default('en_attente');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'task', 'notice_id']);
            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_proposals');
        Schema::dropIfExists('ai_calls');
    }
};
