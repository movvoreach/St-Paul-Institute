<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_assets', function (Blueprint $table) {
            // Path on the "public" disk when the file was uploaded (null for external URLs)
            $table->string('file_path')->nullable()->after('file_url');
            $table->string('thumbnail_path')->nullable()->after('thumbnail_url');
            $table->string('mime_type')->nullable()->after('file_size_bytes');
            $table->foreignId('uploaded_by')->nullable()->after('author_name')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('media_assets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('uploaded_by');
            $table->dropColumn(['file_path', 'thumbnail_path', 'mime_type']);
        });
    }
};
