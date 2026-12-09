<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Adds the forum and calendar permissions to an existing database and grants them
 * to the standard roles. Only adds: permissions an admin already changed on the
 * Roles page are left alone. (Fresh installs get the same from config/lms_permissions.php.)
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        'Discussions' => ['discussions.view', 'discussions.create', 'discussions.reply', 'discussions.report', 'discussions.moderate'],
        'Academic Calendar' => ['calendar.view', 'calendar.manage'],
    ];

    private const GRANTS = [
        'admin' => ['discussions.view', 'discussions.create', 'discussions.reply', 'discussions.report', 'discussions.moderate', 'calendar.view', 'calendar.manage'],
        'instructor' => ['discussions.view', 'discussions.create', 'discussions.reply', 'discussions.report', 'discussions.moderate', 'calendar.view'],
        'course-manager' => ['discussions.view', 'discussions.create', 'discussions.reply', 'discussions.report', 'discussions.moderate', 'calendar.view'],
        'student' => ['discussions.view', 'discussions.create', 'discussions.reply', 'discussions.report', 'calendar.view'],
        'reviewer' => ['discussions.view', 'calendar.view'],
        'support' => ['discussions.view', 'calendar.view'],
    ];

    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('permissions') || ! DB::getSchemaBuilder()->hasTable('role_permissions')) {
            return;
        }

        $ids = [];
        foreach (self::PERMISSIONS as $module => $slugs) {
            foreach ($slugs as $slug) {
                $id = DB::table('permissions')->where('slug', $slug)->value('id');
                if (! $id) {
                    $id = DB::table('permissions')->insertGetId([
                        'name' => Str::headline(str_replace('.', ' ', $slug)),
                        'slug' => $slug,
                        'module' => $module,
                        'description' => "Allows {$slug}.",
                        'guard_name' => 'web',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                $ids[$slug] = $id;
            }
        }

        $grants = self::GRANTS + ['super-admin' => array_keys($ids)];
        foreach ($grants as $roleSlug => $slugs) {
            $roleId = DB::table('roles')->where('slug', $roleSlug)->value('id');
            if (! $roleId) {
                continue;
            }
            foreach ($slugs as $slug) {
                $exists = DB::table('role_permissions')->where('role_id', $roleId)->where('permission_id', $ids[$slug])->exists();
                if (! $exists) {
                    DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $ids[$slug], 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }
    }

    public function down(): void
    {
        $slugs = collect(self::PERMISSIONS)->flatten();
        $ids = DB::table('permissions')->whereIn('slug', $slugs)->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
