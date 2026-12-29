<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('course_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained('courses', 'course_id')->cascadeOnDelete();
            $t->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $t->text('body');
            $t->timestamp('created_at');
            $t->index(['course_id', 'sender_id', 'recipient_id', 'id']);
        });
        Schema::create('course_meetings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained('courses', 'course_id')->cascadeOnDelete();
            $t->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $t->string('title');
            $t->text('url');
            $t->timestamp('starts_at');
            $t->timestamp('ends_at');
            $t->index(['course_id', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_meetings');
        Schema::dropIfExists('course_messages');
    }
};
