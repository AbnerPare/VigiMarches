<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Foreign key columns without an index of their own. PostgreSQL does not index them,
     * yet every join, company filter and cascading delete reads them.
     *
     * @var array<string, list<string>>
     */
    private const FOREIGN_INDEXES = [
        'users' => ['company_id', 'group_id'],
        'notice_sightings' => ['source_id', 'edition_id'],
        'qualifications' => ['notice_id'],
        'decisions' => ['notice_id'],
        'alerts' => ['notice_id'],
        'work_tasks' => ['notice_id'],
        'responses' => ['company_id', 'notice_id'],
        'registrations' => ['company_id', 'notice_id'],
        'regulations' => ['company_id'],
        'outcomes' => ['company_id', 'notice_id'],
        'contract_events' => ['company_id', 'outcome_id'],
        'appeals' => ['company_id', 'outcome_id'],
        'vault_items' => ['company_id'],
        'subscriber_alerts' => ['notice_id'],
        'participations' => ['competitor_id'],
        'buyer_touches' => ['buyer_id'],
        'embeddings' => ['company_id'],
        'relais_reports' => ['duplicate_of'],
    ];

    /**
     * Retro-planning tasks and deadline reminders belong to one company: two companies of the
     * group answering the same notice each keep their own. The duplicate of a field report
     * points to an existing report, and the unused role table gives way to group permissions.
     */
    public function up(): void
    {
        Schema::table('work_tasks', function (Blueprint $table) {
            $table->dropUnique(['notice_id', 'label']);
            $table->unique(['company_id', 'notice_id', 'label']);
        });

        Schema::table('alerts', function (Blueprint $table) {
            $table->dropUnique(['notice_id', 'channel', 'offset_days', 'remind_on']);
            $table->unique(['company_id', 'notice_id', 'channel', 'offset_days', 'remind_on']);
        });

        Schema::table('relais_reports', function (Blueprint $table) {
            $table->foreign('duplicate_of')->references('id')->on('relais_reports')->nullOnDelete();
        });

        foreach (self::FOREIGN_INDEXES as $tableName => $columns) {
            Schema::table($tableName, function (Blueprint $table) use ($columns) {
                foreach ($columns as $column) {
                    $table->index($column);
                }
            });
        }

        Schema::table('notices', function (Blueprint $table) {
            $table->index('deadline_on');
            $table->index('published_on');
        });

        Schema::dropIfExists('role_abilities');
    }

    public function down(): void
    {
        Schema::create('role_abilities', function (Blueprint $table) {
            $table->id();
            $table->string('role');
            $table->string('ability');
            $table->timestamps();
            $table->unique(['role', 'ability']);
        });

        Schema::table('notices', function (Blueprint $table) {
            $table->dropIndex(['deadline_on']);
            $table->dropIndex(['published_on']);
        });

        foreach (self::FOREIGN_INDEXES as $tableName => $columns) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName, $columns) {
                if ($tableName === 'relais_reports') {
                    $table->dropForeign(['duplicate_of']);
                }

                foreach ($columns as $column) {
                    $table->dropIndex([$column]);
                }
            });
        }

        Schema::table('alerts', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'notice_id', 'channel', 'offset_days', 'remind_on']);
            $table->unique(['notice_id', 'channel', 'offset_days', 'remind_on']);
        });

        Schema::table('work_tasks', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'notice_id', 'label']);
            $table->unique(['notice_id', 'label']);
        });
    }
};
