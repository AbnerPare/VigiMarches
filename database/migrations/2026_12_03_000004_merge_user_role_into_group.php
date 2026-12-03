<?php

use App\Enums\UserRole;
use App\Support\Access;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The group alone carries the permissions of an account: the role column repeated its slug.
     * Every account keeps a group, and a group still holding accounts cannot be deleted.
     */
    public function up(): void
    {
        $reader = $this->readerGroup();

        foreach (DB::table('user_groups')->pluck('id', 'slug') as $slug => $id) {
            DB::table('users')->whereNull('group_id')->where('role', $slug)->update(['group_id' => $id]);
        }

        DB::table('users')->whereNull('group_id')->update(['group_id' => $reader]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['group_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('group_id')->nullable(false)->change();
            $table->foreign('group_id')->references('id')->on('user_groups')->restrictOnDelete();
            $table->dropColumn('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('lecteur');
            $table->dropForeign(['group_id']);
        });

        foreach (DB::table('user_groups')->pluck('slug', 'id') as $id => $slug) {
            DB::table('users')->where('group_id', $id)->update(['role' => $slug]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('group_id')->nullable()->change();
            $table->foreign('group_id')->references('id')->on('user_groups')->nullOnDelete();
        });
    }

    /**
     * Public sign-ups join the reader group: it comes back with its default rights if it was deleted.
     */
    private function readerGroup(): int
    {
        $slug = UserRole::Lecteur->value;
        $existing = DB::table('user_groups')->where('slug', $slug)->value('id');

        if ($existing !== null) {
            return (int) $existing;
        }

        $now = now();
        $id = DB::table('user_groups')->insertGetId([
            'name' => UserRole::Lecteur->label(),
            'slug' => $slug,
            'protected' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach (Access::defaultGrants()[$slug] as [$module, $action]) {
            DB::table('group_permissions')->insert([
                'user_group_id' => $id,
                'module' => $module,
                'action' => $action,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $id;
    }
};
