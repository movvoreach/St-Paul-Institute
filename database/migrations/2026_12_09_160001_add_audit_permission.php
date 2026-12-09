<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** "audit.view" for Super Admin and Admin (added only; existing role choices are kept). */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('permissions')) {
            return;
        }
        $id = DB::table('permissions')->where('slug', 'audit.view')->value('id') ?? DB::table('permissions')->insertGetId([
            'name' => 'Audit View', 'slug' => 'audit.view', 'module' => 'Audit Log', 'description' => 'Allows audit.view.',
            'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (DB::table('roles')->whereIn('slug', ['super-admin', 'admin'])->pluck('id') as $roleId) {
            if (! DB::table('role_permissions')->where('role_id', $roleId)->where('permission_id', $id)->exists()) {
                DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        $id = DB::table('permissions')->where('slug', 'audit.view')->value('id');
        DB::table('role_permissions')->where('permission_id', $id)->delete();
        DB::table('permissions')->where('id', $id)->delete();
    }
};
