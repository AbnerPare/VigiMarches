<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The vector column has no fixed dimension, so the embedding model can be chosen at setup.
     * Without pgvector (SQLite tests, server without the package), the column stays absent
     * and the search falls back to plain text.
     */
    public function up(): void
    {
        $vectors = $this->enableVectors();

        Schema::table('notices', function (Blueprint $table) use ($vectors) {
            if ($vectors) {
                $table->vector('embedding')->nullable();
            }

            $table->string('embedding_model')->nullable();
            $table->timestamp('embedded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('notices', function (Blueprint $table) {
            if (Schema::hasColumn('notices', 'embedding')) {
                $table->dropColumn('embedding');
            }

            $table->dropColumn(['embedding_model', 'embedded_at']);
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
};
