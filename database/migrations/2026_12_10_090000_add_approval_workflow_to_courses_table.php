<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Course approval workflow: draft → pending → approved | rejected (archived = archived_at).
 * Every course that already exists is live today, so it is recorded as approved:
 * nothing changes for current students.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('approval_status', 20)->default('approved')->after('visibility')->index();
            $table->timestamp('submitted_at')->nullable()->after('approval_status');
            $table->unsignedBigInteger('submitted_by')->nullable()->after('submitted_at');
            $table->timestamp('reviewed_at')->nullable()->after('submitted_by');
            $table->unsignedBigInteger('reviewed_by')->nullable()->after('reviewed_at');
            $table->text('review_note')->nullable()->after('reviewed_by');

            $table->foreign('submitted_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();
        });

        DB::table('courses')->update(['approval_status' => 'approved']);
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropForeign(['submitted_by']);
            $table->dropForeign(['reviewed_by']);
            $table->dropIndex(['approval_status']);
            $table->dropColumn(['approval_status', 'submitted_at', 'submitted_by', 'reviewed_at', 'reviewed_by', 'review_note']);
        });
    }
};
