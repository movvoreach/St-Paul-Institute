<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Issued course-completion certificates. Names and course titles are copied at issue
 * time so a certificate keeps saying what it said even if the course is renamed.
 * A certificate is never deleted: it can only be revoked (and reinstated).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->bigIncrements('certificate_id');
            $table->string('certificate_no', 40)->unique();      // SPI-2026-000001
            $table->string('verification_code', 40)->unique();  // random, used in the QR link
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('enrollment_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('student_name', 191);
            $table->string('student_code', 50)->nullable();
            $table->string('course_code', 50);
            $table->string('course_name', 191);
            $table->unsignedInteger('lessons_completed')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('issued_at');
            $table->unsignedBigInteger('issued_by')->nullable(); // null = issued automatically
            $table->string('status', 20)->default('valid')->index(); // valid | revoked
            $table->timestamp('revoked_at')->nullable();
            $table->unsignedBigInteger('revoked_by')->nullable();
            $table->string('revoke_reason', 500)->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'course_id']);
            $table->foreign('student_id')->references('student_id')->on('students')->restrictOnDelete();
            $table->foreign('course_id')->references('course_id')->on('courses')->restrictOnDelete();
            $table->foreign('enrollment_id')->references('enrollment_id')->on('enrollments')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('issued_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('revoked_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
