<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('notice_id')->constrained()->cascadeOnDelete();
            $table->text('interest')->nullable();
            $table->text('capacity')->nullable();
            $table->text('pieces_note')->nullable();
            $table->text('partners')->nullable();
            $table->text('risks')->nullable();
            $table->string('choice')->nullable();
            $table->text('motive')->nullable();
            $table->string('author_name')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->text('blocked_reason')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'notice_id']);
        });

        Schema::create('vault_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->string('label');
            $table->text('detail')->nullable();
            $table->unsignedBigInteger('amount')->nullable();
            $table->date('expires_on')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
        });

        Schema::create('vault_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vault_item_id')->constrained()->cascadeOnDelete();
            $table->date('remind_on');
            $table->string('status');
            $table->timestamps();
            $table->unique(['vault_item_id', 'remind_on']);
        });

        Schema::create('responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('notice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->longText('source_text')->nullable();
            $table->string('document_path')->nullable();
            $table->json('gaps')->nullable();
            $table->string('status')->default('proposee');
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('notice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('structure');
            $table->json('domains')->nullable();
            $table->date('deposited_on')->nullable();
            $table->date('valid_until')->nullable();
            $table->text('receipt')->nullable();
            $table->string('document_path')->nullable();
            $table->string('status')->default('proposee');
            $table->timestamps();
        });

        Schema::create('work_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('notice_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->date('due_on');
            $table->string('status')->default('a_faire');
            $table->timestamps();
            $table->unique(['notice_id', 'label']);
        });

        Schema::create('regulations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('source')->nullable();
            $table->date('published_on')->nullable();
            $table->text('summary')->nullable();
            $table->text('obligations')->nullable();
            $table->longText('body')->nullable();
            $table->string('status')->default('proposee');
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('outcomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('notice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('authority')->nullable();
            $table->string('object');
            $table->string('result')->nullable();
            $table->unsignedSmallInteger('rank')->nullable();
            $table->text('motive')->nullable();
            $table->date('published_on')->nullable();
            $table->date('appeal_on')->nullable();
            $table->string('winner_name')->nullable();
            $table->text('source_text')->nullable();
            $table->timestamps();
        });

        Schema::create('contract_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('outcome_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('kind');
            $table->date('due_on')->nullable();
            $table->unsignedBigInteger('amount')->nullable();
            $table->text('note')->nullable();
            $table->date('done_on')->nullable();
            $table->timestamps();
        });

        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->json('domains')->nullable();
            $table->json('regions')->nullable();
            $table->string('status')->default('en_attente');
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('subscriber_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('notice_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('en_attente');
            $table->text('body')->nullable();
            $table->timestamps();
            $table->unique(['subscriber_id', 'notice_id']);
        });

        Schema::create('competitors', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('participations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competitor_id')->constrained()->cascadeOnDelete();
            $table->string('authority')->nullable();
            $table->string('object');
            $table->string('lot')->nullable();
            $table->unsignedBigInteger('forecast_amount')->nullable();
            $table->unsignedBigInteger('read_amount')->nullable();
            $table->unsignedBigInteger('corrected_amount')->nullable();
            $table->unsignedSmallInteger('rank')->nullable();
            $table->boolean('won')->default(false);
            $table->text('motive')->nullable();
            $table->string('grouping')->nullable();
            $table->string('source_note')->nullable();
            $table->timestamps();
        });

        Schema::create('buyers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('contact_name')->nullable();
            $table->string('function_name')->nullable();
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('withdrawal_place')->nullable();
            $table->string('submission_place')->nullable();
            $table->timestamps();
        });

        Schema::create('buyer_touches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->text('note');
            $table->date('happened_on')->nullable();
            $table->string('owner_name')->nullable();
            $table->timestamps();
        });

        Schema::create('appeals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('outcome_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('article')->nullable();
            $table->text('proof')->nullable();
            $table->string('source')->nullable();
            $table->string('document_path')->nullable();
            $table->string('status')->default('interne');
            $table->timestamps();
        });

        Schema::create('relais_reports', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            $table->string('place')->nullable();
            $table->text('note')->nullable();
            $table->text('read_text')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->string('status')->default('recu');
            $table->unsignedBigInteger('duplicate_of')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relais_reports');
        Schema::dropIfExists('appeals');
        Schema::dropIfExists('buyer_touches');
        Schema::dropIfExists('buyers');
        Schema::dropIfExists('participations');
        Schema::dropIfExists('competitors');
        Schema::dropIfExists('subscriber_alerts');
        Schema::dropIfExists('subscribers');
        Schema::dropIfExists('contract_events');
        Schema::dropIfExists('outcomes');
        Schema::dropIfExists('regulations');
        Schema::dropIfExists('work_tasks');
        Schema::dropIfExists('registrations');
        Schema::dropIfExists('responses');
        Schema::dropIfExists('vault_reminders');
        Schema::dropIfExists('vault_items');
        Schema::dropIfExists('decisions');
    }
};
