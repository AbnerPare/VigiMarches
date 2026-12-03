<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $groupIds = DB::table('group_permissions')
            ->where('module', 'concurrents')
            ->where('action', 'lire')
            ->pluck('user_group_id');

        foreach ($groupIds as $groupId) {
            DB::table('group_permissions')->insertOrIgnore([
                'user_group_id' => $groupId,
                'module' => 'opportunites',
                'action' => 'lire',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('group_permissions')->where('module', 'opportunites')->delete();
    }
};
