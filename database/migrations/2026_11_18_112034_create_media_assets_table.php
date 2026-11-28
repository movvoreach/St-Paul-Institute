<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('title_kh')->nullable();
            $table->enum('type', ['video', 'photo', 'document'])->default('photo');
            $table->string('file_url');
            $table->string('thumbnail_url')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->unsignedBigInteger('file_size_bytes')->nullable();
            $table->unsignedBigInteger('course_id')->nullable();
            $table->string('category')->default('campus_life'); // lecture, lab, campus_life, workshop, graduation
            $table->text('description')->nullable();
            $table->string('author_name')->default('Saint Paul Institute');
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('likes_count')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->timestamps();

            $table->foreign('course_id')->references('course_id')->on('courses')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_assets');
    }
};
