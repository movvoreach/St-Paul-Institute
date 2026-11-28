<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Academic events (previously hard-coded in EventApiController), RSVPs,
 * and a link from media assets to events so each event has its own photo/video gallery.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('event_code')->unique();
            $table->string('title');
            $table->string('title_kh')->nullable();
            $table->string('category')->default('Campus'); // Workshop | Exam | Deadline | Campus | Sports | Culture
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('location')->nullable();
            $table->string('speaker')->nullable();
            $table->text('description')->nullable();
            $table->json('agenda')->nullable(); // [{time, title}]
            $table->string('cover_url')->nullable();
            $table->string('cover_path')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->unsignedInteger('base_attendees')->default(0); // historical sign-ups before the app
            $table->boolean('is_featured')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('event_rsvps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['event_id', 'user_id']);
        });

        Schema::table('media_assets', function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->after('course_id')->constrained('events')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('media_assets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('event_id');
        });
        Schema::dropIfExists('event_rsvps');
        Schema::dropIfExists('events');
    }
};
