<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The LMS is online only, so physical class rooms are gone: groups are enrolled by
 * department and year level. The content_* side tables were never read by the app;
 * lesson content lives in course_modules and content_lessons.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Children first: these four reference content_chapters.
        foreach (['content_videos', 'content_documents', 'content_assignments', 'content_resources', 'content_chapters'] as $table) {
            Schema::dropIfExists($table);
        }

        if (Schema::hasColumn('enrollments', 'class_room_id')) {
            Schema::table('enrollments', function (Blueprint $table) {
                $table->dropForeign(['class_room_id']);
            });
            Schema::table('enrollments', function (Blueprint $table) {
                $table->dropColumn('class_room_id');
            });
        }
        Schema::dropIfExists('class_rooms');
    }

    /** Restores the structure only; use a backup to get rows back. */
    public function down(): void
    {
        foreach ([
            '2026_09_04_041700_create_class_rooms_table',
            '2026_06_14_000021_create_content_chapters_table',
            '2026_06_14_000022_create_content_videos_table',
            '2026_06_14_000023_create_content_documents_table',
            '2026_06_14_000024_create_content_assignments_table',
            '2026_06_14_000025_create_content_resources_table',
        ] as $migration) {
            (require __DIR__."/{$migration}.php")->up();
        }

        Schema::table('enrollments', function (Blueprint $table) {
            $table->unsignedBigInteger('class_room_id')->nullable();
            $table->foreign('class_room_id')->references('class_room_id')->on('class_rooms')->cascadeOnUpdate()->nullOnDelete();
        });
    }
};
