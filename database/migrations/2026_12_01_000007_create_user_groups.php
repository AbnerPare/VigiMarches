<?php

use App\Enums\UserRole;
use App\Support\Access;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('protected')->default(false);
            $table->timestamps();
        });

        Schema::create('group_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_group_id')->constrained()->cascadeOnDelete();
            $table->string('module');
            $table->string('action');
            $table->timestamps();
            $table->unique(['user_group_id', 'module', 'action']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('group_id')->nullable()->constrained('user_groups')->nullOnDelete();
        });

        $now = now();
        $names = [
            UserRole::Administrateur->value => 'Administrateur',
            UserRole::Responsable->value => 'Responsable',
            UserRole::Contributeur->value => 'Contributeur',
            UserRole::Lecteur->value => 'Lecteur',
            UserRole::Abonne->value => 'Abonné',
            UserRole::Relais->value => 'Relais',
        ];

        foreach (Access::defaultGrants() as $slug => $pairs) {
            $id = DB::table('user_groups')->insertGetId([
                'name' => $names[$slug],
                'slug' => $slug,
                'protected' => $slug === UserRole::Administrateur->value,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($pairs as [$module, $action]) {
                DB::table('group_permissions')->insert([
                    'user_group_id' => $id,
                    'module' => $module,
                    'action' => $action,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('users')->where('role', $slug)->update(['group_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('group_id');
        });

        Schema::dropIfExists('group_permissions');
        Schema::dropIfExists('user_groups');
    }
};
