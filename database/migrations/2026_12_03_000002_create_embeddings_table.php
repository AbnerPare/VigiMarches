<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One table holds the vectors of every searchable record (notices, texts, results,
     * responses, company profiles). The vector column has no fixed dimension, so the
     * embedding model can be chosen at setup. Without pgvector the column stays absent
     * and every search falls back to plain text.
     *
     * The vectors stored on notices are dropped: the command computes them again in this table.
     */
    public function up(): void
    {
        $vectors = $this->enableVectors();

        Schema::create('embeddings', function (Blueprint $table) use ($vectors) {
            $table->id();
            $table->string('embeddable_type', 32);
            $table->unsignedBigInteger('embeddable_id');
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();

            if ($vectors) {
                $table->vector('embedding');
            }

            $table->string('model');
            $table->char('content_hash', 64);
            $table->timestamp('embedded_at');
            $table->timestamps();

            $table->unique(['embeddable_type', 'embeddable_id']);
            $table->index(['embeddable_type', 'model', 'company_id']);
        });

        Schema::table('notices', function (Blueprint $table) {
            if (Schema::hasColumn('notices', 'embedding')) {
                $table->dropColumn('embedding');
            }

            if (Schema::hasColumn('notices', 'embedding_model')) {
                $table->dropColumn(['embedding_model', 'embedded_at']);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('embeddings');

        Schema::table('notices', function (Blueprint $table) {
            if ($this->vectorsInstalled()) {
                $table->vector('embedding')->nullable();
            }

            $table->string('embedding_model')->nullable();
            $table->timestamp('embedded_at')->nullable();
        });
    }

    private function enableVectors(): bool
    {
        if (DB::getDriverName() !== 'pgsql') {
            return false;
        }

        if (DB::select("select 1 from pg_available_extensions where name = 'vector'") === []) {
            return false;
        }

        DB::statement('create extension if not exists vector');

        return true;
    }

    private function vectorsInstalled(): bool
    {
        return DB::getDriverName() === 'pgsql'
            && DB::select("select 1 from pg_extension where extname = 'vector'") !== [];
    }
};
