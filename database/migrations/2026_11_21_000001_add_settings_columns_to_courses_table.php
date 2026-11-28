<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Extra course settings captured by the mobile "Add Course" form. */
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('course_type', 20)->default('course')->after('course_name');
            $table->text('requirements')->nullable()->after('description');
            $table->text('outcomes')->nullable()->after('requirements');
            $table->decimal('price', 10, 2)->default(0)->after('outcomes');
            $table->boolean('is_sequential')->default(false)->after('price');
            $table->boolean('in_app_purchase')->default(false)->after('is_sequential');
            $table->unsignedInteger('access_days')->nullable()->after('in_app_purchase');
            $table->boolean('drip_content')->default(false)->after('access_days');
            $table->string('meta_keywords')->nullable()->after('drip_content');
            $table->text('meta_description')->nullable()->after('meta_keywords');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn([
                'course_type', 'requirements', 'outcomes', 'price', 'is_sequential',
                'in_app_purchase', 'access_days', 'drip_content', 'meta_keywords', 'meta_description',
            ]);
        });
    }
};
