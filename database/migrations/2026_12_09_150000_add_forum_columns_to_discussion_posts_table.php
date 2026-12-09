<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Discussion forum: questions vs. discussions, locking, "solved" with a best answer,
 * and the time of the latest activity (for sorting). Existing posts stay as they
 * are and become plain discussions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('discussion_posts', function (Blueprint $table) {
            $table->string('type', 20)->default('discussion')->after('user_id')->index(); // question | discussion
            $table->boolean('is_locked')->default(false)->after('is_pinned');
            $table->timestamp('resolved_at')->nullable()->after('is_locked');
            $table->unsignedBigInteger('accepted_comment_id')->nullable()->after('resolved_at');
            $table->timestamp('last_activity_at')->nullable()->after('accepted_comment_id')->index();

            $table->foreign('accepted_comment_id')->references('discussion_comment_id')->on('discussion_comments')->nullOnDelete();
        });

        // Latest activity = newest comment, else the post itself.
        DB::table('discussion_posts')->orderBy('discussion_post_id')->each(function ($post) {
            $latest = DB::table('discussion_comments')->where('discussion_post_id', $post->discussion_post_id)->max('created_at');
            DB::table('discussion_posts')->where('discussion_post_id', $post->discussion_post_id)
                ->update(['last_activity_at' => max(array_filter([$post->created_at, $latest]))]);
        });
    }

    public function down(): void
    {
        Schema::table('discussion_posts', function (Blueprint $table) {
            $table->dropForeign(['accepted_comment_id']);
            $table->dropIndex(['type']);
            $table->dropIndex(['last_activity_at']);
            $table->dropColumn(['type', 'is_locked', 'resolved_at', 'accepted_comment_id', 'last_activity_at']);
        });
    }
};
