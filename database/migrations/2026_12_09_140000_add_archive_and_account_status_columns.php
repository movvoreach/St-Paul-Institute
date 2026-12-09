<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Archive instead of delete (academic history must never be lost):
 *  - users.account_status: active | pending (awaiting approval) | archived (cannot sign in)
 *  - students.archived_at / archived_by: archived students keep every enrollment and result
 *  - courses.archived_at: archived courses keep their history but leave the catalogue
 * And a small key/value settings table (registration mode, later: institution, grading…).
 * Every existing row stays active and unarchived.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('account_status', 20)->default('active')->after('password')->index();
            $table->timestamp('archived_at')->nullable()->after('account_status');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('status')->index();
            $table->foreignId('archived_by')->nullable()->after('archived_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('visibility')->index();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable(); // JSON-encoded
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Public sign-up stays possible, but new accounts wait for an administrator.
        DB::table('settings')->insert([
            'key' => 'registration.mode',
            'value' => json_encode('approval'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');

        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex(['archived_at']);
            $table->dropColumn('archived_at');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('archived_by');
            $table->dropIndex(['archived_at']);
            $table->dropColumn('archived_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['account_status']);
            $table->dropColumn(['account_status', 'archived_at']);
        });
    }
};
