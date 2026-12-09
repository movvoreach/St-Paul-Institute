<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Reports of inappropriate forum posts or comments, handled by teachers/admins. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discussion_reports', function (Blueprint $table) {
            $table->bigIncrements('discussion_report_id');
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('discussion_post_id');
            $table->unsignedBigInteger('discussion_comment_id')->nullable(); // null = the post itself
            $table->string('target_key', 40); // "post:12" or "comment:34": one report per person per item
            $table->string('reason', 30);     // spam | abuse | off_topic | other
            $table->text('details')->nullable();
            $table->string('status', 20)->default('open')->index(); // open | resolved | dismissed
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->string('action_taken', 30)->nullable(); // hidden | deleted | none
            $table->timestamps();

            $table->unique(['reporter_id', 'target_key']);
            $table->index(['discussion_post_id', 'status']);
            $table->foreign('discussion_post_id')->references('discussion_post_id')->on('discussion_posts')->cascadeOnDelete();
            $table->foreign('discussion_comment_id')->references('discussion_comment_id')->on('discussion_comments')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discussion_reports');
    }
};
