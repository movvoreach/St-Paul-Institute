<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Academic records (additive only, nothing is back-filled or guessed):
 *  - courses.credits          (null = the default 3 credits from config/academic.php)
 *  - students: program (department), year level, admission year
 *  - enrollments: the saved final result (score, letter, grade points, credits) once finalized
 *  - student_promotions: history of year-level changes
 *  - permissions grades.finalize and students.promote (admins)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->decimal('credits', 4, 1)->nullable()->after('approval_status');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->unsignedBigInteger('department_id')->nullable()->after('status');
            $table->unsignedTinyInteger('year_level')->nullable()->after('department_id');
            $table->unsignedBigInteger('admission_year_id')->nullable()->after('year_level');
            $table->foreign('department_id')->references('department_id')->on('departments')->nullOnDelete();
            $table->foreign('admission_year_id')->references('academic_year_id')->on('academic_years')->nullOnDelete();
            $table->index(['department_id', 'year_level']);
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->unsignedTinyInteger('final_score')->nullable()->after('status');
            $table->string('final_letter', 3)->nullable()->after('final_score');
            $table->decimal('grade_points', 3, 2)->nullable()->after('final_letter');
            $table->decimal('credits', 4, 1)->nullable()->after('grade_points');
            $table->timestamp('result_finalized_at')->nullable()->after('credits');
            $table->unsignedBigInteger('result_finalized_by')->nullable()->after('result_finalized_at');
            $table->foreign('result_finalized_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('student_promotions', function (Blueprint $table) {
            $table->bigIncrements('student_promotion_id');
            $table->unsignedBigInteger('student_id');
            $table->unsignedTinyInteger('from_level')->nullable();
            $table->unsignedTinyInteger('to_level');
            $table->unsignedBigInteger('academic_year_id')->nullable();
            $table->string('note', 500)->nullable();
            $table->unsignedBigInteger('promoted_by')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->foreign('student_id')->references('student_id')->on('students')->restrictOnDelete();
            $table->foreign('academic_year_id')->references('academic_year_id')->on('academic_years')->nullOnDelete();
            $table->foreign('promoted_by')->references('id')->on('users')->nullOnDelete();
            $table->index('student_id');
        });

        $now = now();
        foreach ([
            'grades.finalize' => ['Grades Finalize', 'Grades', 'Finalize (save) official course results'],
            'students.promote' => ['Students Promote', 'Students', 'Promote students to the next year level'],
        ] as $slug => [$name, $module, $description]) {
            if (! DB::table('permissions')->where('slug', $slug)->exists()) {
                DB::table('permissions')->insert(['name' => $name, 'slug' => $slug, 'module' => $module, 'guard_name' => 'web',
                    'description' => $description, 'created_at' => $now, 'updated_at' => $now]);
            }
            $permissionId = DB::table('permissions')->where('slug', $slug)->value('id');
            foreach (DB::table('roles')->whereIn('slug', ['super-admin', 'admin'])->pluck('id') as $roleId) {
                if (! DB::table('role_permissions')->where('role_id', $roleId)->where('permission_id', $permissionId)->exists()) {
                    DB::table('role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId, 'created_at' => $now, 'updated_at' => $now]);
                }
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('slug', ['grades.finalize', 'students.promote'])->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();

        Schema::dropIfExists('student_promotions');
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropForeign(['result_finalized_by']);
            $table->dropColumn(['final_score', 'final_letter', 'grade_points', 'credits', 'result_finalized_at', 'result_finalized_by']);
        });
        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropForeign(['admission_year_id']);
            $table->dropIndex(['department_id', 'year_level']);
            $table->dropColumn(['department_id', 'year_level', 'admission_year_id']);
        });
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('credits');
        });
    }
};
