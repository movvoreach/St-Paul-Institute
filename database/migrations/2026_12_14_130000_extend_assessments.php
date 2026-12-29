<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->string('kind', 16)->default('choice');
            $table->string('answer_text', 500)->nullable();
        });
        Schema::create('quiz_sessions', function (Blueprint $table) {
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->primary(['quiz_id', 'user_id']);
        });
        Schema::table('quiz_attempts', fn (Blueprint $table) => $table->index(['quiz_id', 'user_id']));
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', fn (Blueprint $table) => $table->dropIndex(['quiz_id', 'user_id']));
        Schema::dropIfExists('quiz_sessions');
        Schema::table('quiz_questions', fn (Blueprint $table) => $table->dropColumn(['kind', 'answer_text']));
    }
};
