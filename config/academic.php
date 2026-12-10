<?php

/*
 * Academic transcript settings.
 *
 * Letters, scores and the pass mark come from the institute's existing grading
 * rule (App\Support\GradingPolicy, the same rule the Scores gradebook uses).
 *
 * Grade points and default credits below were confirmed by the institute.
 * A course's own "credits" field (Courses → edit) overrides the default.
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

    // Letter => grade points (the institute's 4.0 scale, confirmed 2026-12-10).
    'grade_points' => ['A' => 4.0, 'B' => 3.0, 'C' => 2.0, 'D' => 1.0, 'F' => 0.0],

    'credits' => [
        'default' => 3,           // every course counts 3 credits unless the course sets its own (courses.credits)
        'by_course_code' => [],   // optional overrides by code, e.g. ['CRS-107' => 4]
    ],

    // Largest number of transcripts printed in one go.
    'bulk_print_limit' => 200,
];
