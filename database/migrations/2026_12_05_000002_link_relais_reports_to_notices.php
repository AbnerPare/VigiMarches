<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A validated relais becomes a notice; the report keeps the link to it.
     */
    public function up(): void
    {
        Schema::table('relais_reports', function (Blueprint $table) {
            $table->foreignId('notice_id')->nullable()->after('duplicate_of')->constrained()->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('notice_id');
        });
    }

    public function down(): void
    {
        Schema::table('relais_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('notice_id');
            $table->dropColumn('reviewed_at');
        });
    }
};
