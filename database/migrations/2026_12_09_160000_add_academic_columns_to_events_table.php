<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Academic calendar on top of the existing events table (the mobile app keeps
 * using /api/events and the "category" column, which stays filled in).
 *
 *  event_type: semester | exam | holiday | academic | event
 *  audience:   all | students | staff
 *  academic_year_id / semester_id / course_id: optional links (course = only that course's people)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('event_type', 20)->default('event')->after('category')->index();
            $table->boolean('all_day')->default(false)->after('ends_at');
            $table->string('audience', 20)->default('all')->after('all_day');
            $table->unsignedBigInteger('academic_year_id')->nullable()->after('audience');
            $table->unsignedBigInteger('semester_id')->nullable()->after('academic_year_id');
            $table->unsignedBigInteger('course_id')->nullable()->after('semester_id');

            $table->foreign('academic_year_id')->references('academic_year_id')->on('academic_years')->nullOnDelete();
            $table->foreign('semester_id')->references('semester_id')->on('semesters')->nullOnDelete();
            $table->foreign('course_id')->references('course_id')->on('courses')->cascadeOnDelete();
            $table->index(['starts_at', 'event_type']);
        });

        // Existing events: type from their category; academic year from their date (only when exactly one year covers it).
        DB::table('events')->where('category', 'Exam')->update(['event_type' => 'exam']);
        DB::table('events')->where('category', 'Deadline')->update(['event_type' => 'academic']);

        $years = DB::table('academic_years')->whereNotNull('start_date')->whereNotNull('end_date')->get();
        foreach (DB::table('events')->get(['id', 'starts_at']) as $event) {
            $day = substr((string) $event->starts_at, 0, 10);
            $matches = $years->filter(fn ($y) => $day >= $y->start_date && $day <= $y->end_date);
            if ($matches->count() === 1) {
                DB::table('events')->where('id', $event->id)->update(['academic_year_id' => $matches->first()->academic_year_id]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropForeign(['academic_year_id']);
            $table->dropForeign(['semester_id']);
            $table->dropForeign(['course_id']);
            $table->dropIndex(['starts_at', 'event_type']);
            $table->dropIndex(['event_type']);
            $table->dropColumn(['event_type', 'all_day', 'audience', 'academic_year_id', 'semester_id', 'course_id']);
        });
    }
};
