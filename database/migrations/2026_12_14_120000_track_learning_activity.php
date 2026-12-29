<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lesson_progress', function (Blueprint $table) {
            $table->unsignedInteger('study_seconds')->default(0);
            $table->unsignedTinyInteger('watched_percent')->default(0);
            $table->timestamp('last_activity_at')->nullable();
            $table->index(['course_id','user_id','status']);
        });
    }

    public function down(): void
    {
        Schema::table('lesson_progress', function (Blueprint $table) {
            $table->dropIndex(['course_id','user_id','status']);
            $table->dropColumn(['study_seconds','watched_percent','last_activity_at']);
        });
    }
};
