<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_prerequisites', function (Blueprint $table) {
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('required_id')->index();
            $table->primary(['course_id', 'required_id']);
            $table->foreign('course_id')->references('course_id')->on('courses')->cascadeOnDelete();
            $table->foreign('required_id')->references('course_id')->on('courses')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_prerequisites');
    }
};
