<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('schema_name')->unique();
            $table->string('logo_path')->nullable();
            $table->json('profile')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('lecteur');
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $available = DB::select("select 1 from pg_available_extensions where name = 'vector'");

        if ($available !== []) {
            DB::statement('create extension if not exists vector');
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_id');
            $table->dropColumn('role');
        });

        Schema::dropIfExists('companies');

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('drop extension if exists vector');
        }
    }
};
