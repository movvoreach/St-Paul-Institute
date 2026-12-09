<?php

/*
 * Academic transcript settings.
 *
 * Letters, scores and the pass mark come from the institute's existing grading
 * rule (App\Support\GradingPolicy, the same rule the Scores gradebook uses).
 *
 * Grade points and credit hours are NOT defined anywhere in the system yet, so
 * they are empty here and the transcript shows GPA / CGPA / credits as
 * "not available" instead of inventing a scale. Fill them in to enable GPA:
 *
 *   'grade_points' => ['A' => 4.0, 'B' => 3.0, 'C' => 2.0, 'D' => 1.0, 'F' => 0.0],
 *   'credits' => ['default' => 3, 'by_course_code' => ['CRS-107' => 4]],
 */
return [
    'institution' => [
        'name_kh' => env('INSTITUTION_NAME_KH', 'វិទ្យាស្ថាន សន្តប៉ូល'),
        'name_en' => env('INSTITUTION_NAME_EN', 'Saint Paul Institute'),
        'logo' => 'backend/dist/img/spilogo.png', // the institute's existing logo
        'address' => env('INSTITUTION_ADDRESS'),
        'registrar_title' => 'Registrar / ប្រធានការិយាល័យសិក្សា',
        'director_title' => 'Director / នាយកវិទ្យាស្ថាន',
    ],

    // Letter => grade points. Empty = GPA is not calculated.
    'grade_points' => [],

    'credits' => [
        'default' => null,        // credit hours for every course, or null
        'by_course_code' => [],   // per-course overrides, e.g. ['CRS-107' => 4]
    ],

    // Largest number of transcripts printed in one go.
    'bulk_print_limit' => 200,
];
