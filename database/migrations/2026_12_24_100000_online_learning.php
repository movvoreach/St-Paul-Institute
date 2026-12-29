<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('lesson_progress', function (Blueprint $t) {
            $t->boolean('bookmarked')->default(false);
            $t->text('notes')->nullable();
        });
        Schema::create('lesson_visits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->constrained('courses','course_id')->cascadeOnDelete();
            $t->foreignId('content_lesson_id')->constrained('content_lessons','content_lesson_id')->cascadeOnDelete();
            $t->date('study_day');
            $t->dateTime('started_at');
            $t->dateTime('last_seen');
            $t->unsignedInteger('seconds')->default(0);
            $t->index(['course_id','user_id','study_day']);
        });
        foreach (['course_reviews','course_announcements'] as $name) {
            Schema::create($name, function (Blueprint $t) use ($name) {
                $t->id();
                $t->foreignId('course_id')->constrained('courses','course_id')->cascadeOnDelete();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->text('body')->nullable();
                $t->timestamps();
                if ($name === 'course_reviews') {
                    $t->unsignedTinyInteger('rating');
                    $t->unique(['course_id','user_id']);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('course_announcements');
        Schema::dropIfExists('course_reviews');
        Schema::dropIfExists('lesson_visits');
        Schema::table('lesson_progress', fn (Blueprint $t) => $t->dropColumn(['bookmarked','notes']));
    }
};
