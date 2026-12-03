<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tables whose records were saved with the current company but allowed an empty one. */
    private const TABLES = ['outcomes', 'regulations'];

    /**
     * Every result and every text belongs to the company that wrote it, like the other records.
     * Rows without a company go to the main company, so none becomes unreachable.
     */
    public function up(): void
    {
        $main = DB::table('companies')->where('slug', config('vigimarches.companies.0.slug'))->value('id')
            ?? DB::table('companies')->orderBy('id')->value('id');

        foreach (self::TABLES as $tableName) {
            if ($main !== null) {
                DB::table($tableName)->whereNull('company_id')->update(['company_id' => $main]);
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['company_id']);
            });

            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('company_id')->nullable(false)->change();
                $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['company_id']);
            });

            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('company_id')->nullable()->change();
                $table->foreign('company_id')->references('id')->on('companies')->nullOnDelete();
            });
        }
    }
};
