CREATE TABLE `academic_years` (
  `academic_year_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `year_name` varchar(50) NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `is_active` boolean NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`academic_year_id`),
  UNIQUE KEY `academic_years_year_name_unique` (`year_name`)
);

CREATE TABLE `attendances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint unsigned NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `attended_on` date NOT NULL,
  `status` enum('present','absent','late','excused') NOT NULL,
  `recorded_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attendances_course_id_student_id_attended_on_unique` (`course_id`,`student_id`,`attended_on`)
);

CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(60) NOT NULL,
  `auditable_type` varchar(60) DEFAULT NULL,
  `auditable_id` bigint unsigned DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);

CREATE TABLE `certificates` (
  `certificate_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `certificate_no` varchar(40) NOT NULL,
  `verification_code` varchar(40) NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `course_id` bigint unsigned NOT NULL,
  `enrollment_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `student_name` varchar(191) NOT NULL,
  `student_code` varchar(50) DEFAULT NULL,
  `course_code` varchar(50) NOT NULL,
  `course_name` varchar(191) NOT NULL,
  `lessons_completed` int unsigned NOT NULL DEFAULT 0,
  `completed_at` timestamp NULL DEFAULT NULL,
  `issued_at` timestamp NOT NULL,
  `issued_by` bigint unsigned DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'valid',
  `revoked_at` timestamp NULL DEFAULT NULL,
  `revoked_by` bigint unsigned DEFAULT NULL,
  `revoke_reason` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`certificate_id`),
  UNIQUE KEY `certificates_student_id_course_id_unique` (`student_id`,`course_id`),
  UNIQUE KEY `certificates_certificate_no_unique` (`certificate_no`),
  UNIQUE KEY `certificates_verification_code_unique` (`verification_code`)
);

CREATE TABLE `content_lessons` (
  `content_lesson_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint unsigned NOT NULL,
  `course_module_id` bigint unsigned DEFAULT NULL,
  `module_number` int unsigned NOT NULL DEFAULT 1,
  `module_title` varchar(255) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `content_type` enum('lesson','page','video','file','url','assignment','quiz','forum') NOT NULL DEFAULT 'lesson',
  `summary` text DEFAULT NULL,
  `body` longtext DEFAULT NULL,
  `external_url` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `duration_minutes` int unsigned DEFAULT NULL,
  `position` int unsigned NOT NULL DEFAULT 1,
  `available_from` datetime DEFAULT NULL,
  `available_until` datetime DEFAULT NULL,
  `completion_required` boolean NOT NULL DEFAULT 0,
  `visibility` enum('visible','hidden','scheduled') NOT NULL DEFAULT 'visible',
  `max_score` decimal(8,2) DEFAULT NULL,
  `passing_score` decimal(8,2) DEFAULT NULL,
  `allow_comments` boolean NOT NULL DEFAULT 0,
  `metadata` json DEFAULT NULL,
  `is_published` boolean NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`content_lesson_id`),
  UNIQUE KEY `content_lessons_slug_unique` (`slug`)
);

CREATE TABLE `course_announcements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `body` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
);

CREATE TABLE `course_categories` (
  `course_category_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_code` varchar(30) NOT NULL,
  `category_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`course_category_id`),
  UNIQUE KEY `course_categories_category_code_unique` (`category_code`)
);

CREATE TABLE `course_meetings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint unsigned NOT NULL,
  `host_id` bigint unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `url` text NOT NULL,
  `starts_at` timestamp NOT NULL,
  `ends_at` timestamp NOT NULL,
  PRIMARY KEY (`id`)
);

CREATE TABLE `course_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint unsigned NOT NULL,
  `sender_id` bigint unsigned NOT NULL,
  `recipient_id` bigint unsigned NOT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NOT NULL,
  PRIMARY KEY (`id`)
);

CREATE TABLE `course_modules` (
  `course_module_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint unsigned NOT NULL,
  `module_number` int unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`course_module_id`),
  UNIQUE KEY `course_modules_course_id_module_number_unique` (`course_id`,`module_number`)
);

CREATE TABLE `course_prerequisites` (
  `course_id` bigint unsigned NOT NULL,
  `required_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`course_id`,`required_id`)
);

CREATE TABLE `course_reviews` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `body` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `rating` tinyint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_reviews_course_id_user_id_unique` (`course_id`,`user_id`)
);

CREATE TABLE `course_teacher` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint unsigned NOT NULL,
  `teacher_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_teacher_course_id_teacher_id_unique` (`course_id`,`teacher_id`)
);

CREATE TABLE `courses` (
  `course_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_category_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `course_code` varchar(30) NOT NULL,
  `course_name` varchar(150) NOT NULL,
  `course_type` varchar(20) NOT NULL DEFAULT 'course',
  `description` text DEFAULT NULL,
  `requirements` text DEFAULT NULL,
  `outcomes` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_sequential` boolean NOT NULL DEFAULT 0,
  `in_app_purchase` boolean NOT NULL DEFAULT 0,
  `access_days` int unsigned DEFAULT NULL,
  `drip_content` boolean NOT NULL DEFAULT 0,
  `meta_keywords` varchar(255) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `thumbnail_url` varchar(255) DEFAULT NULL,
  `visibility` enum('public','private','university_students') NOT NULL DEFAULT 'private',
  `approval_status` varchar(20) NOT NULL DEFAULT 'approved',
  `credits` decimal(4,1) DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `submitted_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `level` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`course_id`),
  UNIQUE KEY `courses_course_code_unique` (`course_code`)
);

CREATE TABLE `departments` (
  `department_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `faculty_id` bigint unsigned DEFAULT NULL,
  `department_code` varchar(30) NOT NULL,
  `department_name` varchar(150) NOT NULL,
  `deans` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`department_id`),
  UNIQUE KEY `departments_department_code_unique` (`department_code`)
);

CREATE TABLE `discussion_comments` (
  `discussion_comment_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `discussion_post_id` bigint unsigned NOT NULL,
  `parent_comment_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `body` longtext NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `status` enum('published','hidden') NOT NULL DEFAULT 'published',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`discussion_comment_id`)
);

CREATE TABLE `discussion_posts` (
  `discussion_post_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint unsigned NOT NULL,
  `content_lesson_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'discussion',
  `title` varchar(180) DEFAULT NULL,
  `body` longtext NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `status` enum('published','hidden') NOT NULL DEFAULT 'published',
  `is_pinned` boolean NOT NULL DEFAULT 0,
  `is_locked` boolean NOT NULL DEFAULT 0,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `accepted_comment_id` bigint unsigned DEFAULT NULL,
  `last_activity_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`discussion_post_id`)
);

CREATE TABLE `discussion_reactions` (
  `discussion_reaction_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `discussion_post_id` bigint unsigned DEFAULT NULL,
  `discussion_comment_id` bigint unsigned DEFAULT NULL,
  `type` varchar(24) NOT NULL DEFAULT 'like',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`discussion_reaction_id`),
  UNIQUE KEY `discussion_reactions_user_id_discussion_post_id_unique` (`user_id`,`discussion_post_id`),
  UNIQUE KEY `discussion_reactions_user_id_discussion_comment_id_unique` (`user_id`,`discussion_comment_id`)
);

CREATE TABLE `discussion_reports` (
  `discussion_report_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reporter_id` bigint unsigned NOT NULL,
  `discussion_post_id` bigint unsigned NOT NULL,
  `discussion_comment_id` bigint unsigned DEFAULT NULL,
  `target_key` varchar(40) NOT NULL,
  `reason` varchar(30) NOT NULL,
  `details` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'open',
  `handled_by` bigint unsigned DEFAULT NULL,
  `handled_at` timestamp NULL DEFAULT NULL,
  `action_taken` varchar(30) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`discussion_report_id`),
  UNIQUE KEY `discussion_reports_reporter_id_target_key_unique` (`reporter_id`,`target_key`)
);

CREATE TABLE `enrollments` (
  `enrollment_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `course_id` bigint unsigned NOT NULL,
  `academic_year_id` bigint unsigned DEFAULT NULL,
  `semester_id` bigint unsigned DEFAULT NULL,
  `enrollment_date` date DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'studying',
  `final_score` tinyint unsigned DEFAULT NULL,
  `final_letter` varchar(3) DEFAULT NULL,
  `grade_points` decimal(3,2) DEFAULT NULL,
  `credits` decimal(4,1) DEFAULT NULL,
  `result_finalized_at` timestamp NULL DEFAULT NULL,
  `result_finalized_by` bigint unsigned DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`enrollment_id`)
);

CREATE TABLE `event_rsvps` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_rsvps_event_id_user_id_unique` (`event_id`,`user_id`)
);

CREATE TABLE `events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_code` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `title_kh` varchar(255) DEFAULT NULL,
  `category` varchar(255) NOT NULL DEFAULT 'Campus',
  `event_type` varchar(20) NOT NULL DEFAULT 'event',
  `starts_at` timestamp NOT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `all_day` boolean NOT NULL DEFAULT 0,
  `audience` varchar(20) NOT NULL DEFAULT 'all',
  `academic_year_id` bigint unsigned DEFAULT NULL,
  `semester_id` bigint unsigned DEFAULT NULL,
  `course_id` bigint unsigned DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `speaker` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `agenda` json DEFAULT NULL,
  `cover_url` varchar(255) DEFAULT NULL,
  `cover_path` varchar(255) DEFAULT NULL,
  `capacity` int unsigned DEFAULT NULL,
  `base_attendees` int unsigned NOT NULL DEFAULT 0,
  `is_featured` boolean NOT NULL DEFAULT 0,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `events_event_code_unique` (`event_code`)
);

CREATE TABLE `faculties` (
  `faculty_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `faculty_code` varchar(30) NOT NULL,
  `faculty_name` varchar(150) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`faculty_id`),
  UNIQUE KEY `faculties_faculty_code_unique` (`faculty_code`)
);

CREATE TABLE `homework_submissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `homework_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `answer_text` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'submitted',
  `grade` int unsigned DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `graded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `homework_submissions_homework_id_user_id_unique` (`homework_id`,`user_id`)
);

CREATE TABLE `homeworks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint unsigned NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `title_kh` varchar(255) DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `due_at` timestamp NULL DEFAULT NULL,
  `max_points` int unsigned NOT NULL DEFAULT 100,
  `attachment_path` varchar(255) DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL,
  `is_published` boolean NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `allow_late` boolean NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
);

CREATE TABLE `lesson_progress` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `course_id` bigint unsigned NOT NULL,
  `content_lesson_id` bigint unsigned NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'completed',
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `study_seconds` int unsigned NOT NULL DEFAULT 0,
  `watched_percent` tinyint unsigned NOT NULL DEFAULT 0,
  `last_activity_at` timestamp NULL DEFAULT NULL,
  `bookmarked` boolean NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lesson_progress_user_id_content_lesson_id_unique` (`user_id`,`content_lesson_id`)
);

CREATE TABLE `lesson_visits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `course_id` bigint unsigned NOT NULL,
  `content_lesson_id` bigint unsigned NOT NULL,
  `study_day` date NOT NULL,
  `started_at` datetime NOT NULL,
  `last_seen` datetime NOT NULL,
  `seconds` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
);

CREATE TABLE `media_assets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `title_kh` varchar(255) DEFAULT NULL,
  `type` enum('video','photo','document') NOT NULL DEFAULT 'photo',
  `file_url` varchar(255) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `thumbnail_url` varchar(255) DEFAULT NULL,
  `thumbnail_path` varchar(255) DEFAULT NULL,
  `duration_seconds` int unsigned DEFAULT NULL,
  `file_size_bytes` bigint unsigned DEFAULT NULL,
  `mime_type` varchar(255) DEFAULT NULL,
  `course_id` bigint unsigned DEFAULT NULL,
  `event_id` bigint unsigned DEFAULT NULL,
  `category` varchar(255) NOT NULL DEFAULT 'campus_life',
  `description` text DEFAULT NULL,
  `author_name` varchar(255) NOT NULL DEFAULT 'Saint Paul Institute',
  `uploaded_by` bigint unsigned DEFAULT NULL,
  `views_count` int unsigned NOT NULL DEFAULT 0,
  `likes_count` int unsigned NOT NULL DEFAULT 0,
  `is_featured` boolean NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
);

CREATE TABLE `model_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`)
);

CREATE TABLE `model_has_roles` (
  `role_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`)
);

CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
);

CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `module` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`),
  UNIQUE KEY `permissions_slug_unique` (`slug`)
);

CREATE TABLE `quiz_attempts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `quiz_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `score` int unsigned NOT NULL,
  `total_points` int unsigned NOT NULL,
  `percent` tinyint unsigned NOT NULL,
  `passed` boolean NOT NULL DEFAULT 0,
  `answers` json NOT NULL,
  `duration_seconds` int unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
);

CREATE TABLE `quiz_questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `quiz_id` bigint unsigned NOT NULL,
  `question` text NOT NULL,
  `options` json NOT NULL,
  `correct_index` tinyint unsigned NOT NULL,
  `explanation` text DEFAULT NULL,
  `points` int unsigned NOT NULL DEFAULT 1,
  `position` int unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `kind` varchar(16) NOT NULL DEFAULT 'choice',
  `answer_text` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`)
);

CREATE TABLE `quiz_sessions` (
  `quiz_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `started_at` timestamp NOT NULL,
  PRIMARY KEY (`quiz_id`,`user_id`)
);

CREATE TABLE `quizzes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint unsigned NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `title_kh` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `time_limit_minutes` int unsigned NOT NULL DEFAULT 10,
  `pass_percent` int unsigned NOT NULL DEFAULT 60,
  `due_at` timestamp NULL DEFAULT NULL,
  `is_published` boolean NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
);

CREATE TABLE `role_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`)
);

CREATE TABLE `role_permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint unsigned NOT NULL,
  `permission_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_permissions_role_id_permission_id_unique` (`role_id`,`permission_id`)
);

CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_system` boolean NOT NULL DEFAULT 0,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`),
  UNIQUE KEY `roles_slug_unique` (`slug`)
);

CREATE TABLE `semesters` (
  `semester_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `academic_year_id` bigint unsigned NOT NULL,
  `semester_name` varchar(100) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_active` boolean NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`semester_id`),
  UNIQUE KEY `semesters_academic_year_id_semester_name_unique` (`academic_year_id`,`semester_name`)
);

CREATE TABLE `settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`)
);

CREATE TABLE `student_promotions` (
  `student_promotion_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `from_level` tinyint unsigned DEFAULT NULL,
  `to_level` tinyint unsigned NOT NULL,
  `academic_year_id` bigint unsigned DEFAULT NULL,
  `note` varchar(500) DEFAULT NULL,
  `promoted_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`student_promotion_id`)
);

CREATE TABLE `students` (
  `student_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_code` varchar(30) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `first_name_latin` varchar(100) DEFAULT NULL,
  `last_name_latin` varchar(100) DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `department_id` bigint unsigned DEFAULT NULL,
  `year_level` tinyint unsigned DEFAULT NULL,
  `admission_year_id` bigint unsigned DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT NULL,
  `archived_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`student_id`),
  UNIQUE KEY `students_student_code_unique` (`student_code`),
  UNIQUE KEY `students_email_unique` (`email`)
);

CREATE TABLE `teachers` (
  `teacher_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `teacher_code` varchar(30) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `first_name_latin` varchar(100) DEFAULT NULL,
  `last_name_latin` varchar(100) DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `specialization` varchar(150) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `address` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`teacher_id`),
  UNIQUE KEY `teachers_teacher_code_unique` (`teacher_code`),
  UNIQUE KEY `teachers_email_unique` (`email`)
);

CREATE TABLE `user_roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_roles_user_id_role_id_unique` (`user_id`,`role_id`)
);

CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `first_name_latin` varchar(100) DEFAULT NULL,
  `last_name_latin` varchar(100) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `avatar_path` varchar(255) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `must_change_password` boolean NOT NULL DEFAULT 0,
  `account_status` varchar(20) NOT NULL DEFAULT 'active',
  `archived_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `student_profile` json DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
);

ALTER TABLE `attendances` ADD CONSTRAINT `attendances_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE;
ALTER TABLE `attendances` ADD CONSTRAINT `attendances_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `attendances` ADD CONSTRAINT `attendances_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE;
ALTER TABLE `audit_logs` ADD CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `certificates` ADD CONSTRAINT `certificates_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`);
ALTER TABLE `certificates` ADD CONSTRAINT `certificates_enrollment_id_foreign` FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`enrollment_id`) ON DELETE SET NULL;
ALTER TABLE `certificates` ADD CONSTRAINT `certificates_issued_by_foreign` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `certificates` ADD CONSTRAINT `certificates_revoked_by_foreign` FOREIGN KEY (`revoked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `certificates` ADD CONSTRAINT `certificates_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`);
ALTER TABLE `certificates` ADD CONSTRAINT `certificates_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `content_lessons` ADD CONSTRAINT `content_lessons_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON UPDATE CASCADE;
ALTER TABLE `content_lessons` ADD CONSTRAINT `content_lessons_course_module_id_foreign` FOREIGN KEY (`course_module_id`) REFERENCES `course_modules` (`course_module_id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `course_announcements` ADD CONSTRAINT `course_announcements_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE;
ALTER TABLE `course_announcements` ADD CONSTRAINT `course_announcements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `course_meetings` ADD CONSTRAINT `course_meetings_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE;
ALTER TABLE `course_meetings` ADD CONSTRAINT `course_meetings_host_id_foreign` FOREIGN KEY (`host_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `course_messages` ADD CONSTRAINT `course_messages_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE;
ALTER TABLE `course_messages` ADD CONSTRAINT `course_messages_recipient_id_foreign` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `course_messages` ADD CONSTRAINT `course_messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `course_modules` ADD CONSTRAINT `course_modules_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `course_prerequisites` ADD CONSTRAINT `course_prerequisites_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE;
ALTER TABLE `course_prerequisites` ADD CONSTRAINT `course_prerequisites_required_id_foreign` FOREIGN KEY (`required_id`) REFERENCES `courses` (`course_id`);
ALTER TABLE `course_reviews` ADD CONSTRAINT `course_reviews_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE;
ALTER TABLE `course_reviews` ADD CONSTRAINT `course_reviews_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `course_teacher` ADD CONSTRAINT `course_teacher_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE;
ALTER TABLE `course_teacher` ADD CONSTRAINT `course_teacher_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`teacher_id`) ON DELETE CASCADE;
ALTER TABLE `courses` ADD CONSTRAINT `courses_course_category_id_foreign` FOREIGN KEY (`course_category_id`) REFERENCES `course_categories` (`course_category_id`) ON UPDATE CASCADE;
ALTER TABLE `courses` ADD CONSTRAINT `courses_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `courses` ADD CONSTRAINT `courses_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `courses` ADD CONSTRAINT `courses_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `departments` ADD CONSTRAINT `departments_faculty_id_foreign` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`faculty_id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `discussion_comments` ADD CONSTRAINT `discussion_comments_discussion_post_id_foreign` FOREIGN KEY (`discussion_post_id`) REFERENCES `discussion_posts` (`discussion_post_id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `discussion_comments` ADD CONSTRAINT `discussion_comments_parent_comment_id_foreign` FOREIGN KEY (`parent_comment_id`) REFERENCES `discussion_comments` (`discussion_comment_id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `discussion_comments` ADD CONSTRAINT `discussion_comments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `discussion_posts` ADD CONSTRAINT `discussion_posts_accepted_comment_id_foreign` FOREIGN KEY (`accepted_comment_id`) REFERENCES `discussion_comments` (`discussion_comment_id`) ON DELETE SET NULL;
ALTER TABLE `discussion_posts` ADD CONSTRAINT `discussion_posts_content_lesson_id_foreign` FOREIGN KEY (`content_lesson_id`) REFERENCES `content_lessons` (`content_lesson_id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `discussion_posts` ADD CONSTRAINT `discussion_posts_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `discussion_posts` ADD CONSTRAINT `discussion_posts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `discussion_reactions` ADD CONSTRAINT `discussion_reactions_discussion_comment_id_foreign` FOREIGN KEY (`discussion_comment_id`) REFERENCES `discussion_comments` (`discussion_comment_id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `discussion_reactions` ADD CONSTRAINT `discussion_reactions_discussion_post_id_foreign` FOREIGN KEY (`discussion_post_id`) REFERENCES `discussion_posts` (`discussion_post_id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `discussion_reactions` ADD CONSTRAINT `discussion_reactions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `discussion_reports` ADD CONSTRAINT `discussion_reports_discussion_comment_id_foreign` FOREIGN KEY (`discussion_comment_id`) REFERENCES `discussion_comments` (`discussion_comment_id`) ON DELETE CASCADE;
ALTER TABLE `discussion_reports` ADD CONSTRAINT `discussion_reports_discussion_post_id_foreign` FOREIGN KEY (`discussion_post_id`) REFERENCES `discussion_posts` (`discussion_post_id`) ON DELETE CASCADE;
ALTER TABLE `discussion_reports` ADD CONSTRAINT `discussion_reports_handled_by_foreign` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `discussion_reports` ADD CONSTRAINT `discussion_reports_reporter_id_foreign` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `enrollments` ADD CONSTRAINT `enrollments_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`academic_year_id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `enrollments` ADD CONSTRAINT `enrollments_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON UPDATE CASCADE;
ALTER TABLE `enrollments` ADD CONSTRAINT `enrollments_result_finalized_by_foreign` FOREIGN KEY (`result_finalized_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `enrollments` ADD CONSTRAINT `enrollments_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`semester_id`) ON DELETE SET NULL ON UPDATE CASCADE;
ALTER TABLE `enrollments` ADD CONSTRAINT `enrollments_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `event_rsvps` ADD CONSTRAINT `event_rsvps_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE;
ALTER TABLE `event_rsvps` ADD CONSTRAINT `event_rsvps_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `events` ADD CONSTRAINT `events_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`academic_year_id`) ON DELETE SET NULL;
ALTER TABLE `events` ADD CONSTRAINT `events_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE;
ALTER TABLE `events` ADD CONSTRAINT `events_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `events` ADD CONSTRAINT `events_semester_id_foreign` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`semester_id`) ON DELETE SET NULL;
ALTER TABLE `homework_submissions` ADD CONSTRAINT `homework_submissions_homework_id_foreign` FOREIGN KEY (`homework_id`) REFERENCES `homeworks` (`id`) ON DELETE CASCADE;
ALTER TABLE `homework_submissions` ADD CONSTRAINT `homework_submissions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `homeworks` ADD CONSTRAINT `homeworks_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE;
ALTER TABLE `homeworks` ADD CONSTRAINT `homeworks_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `lesson_progress` ADD CONSTRAINT `lesson_progress_content_lesson_id_foreign` FOREIGN KEY (`content_lesson_id`) REFERENCES `content_lessons` (`content_lesson_id`) ON DELETE CASCADE;
ALTER TABLE `lesson_progress` ADD CONSTRAINT `lesson_progress_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE;
ALTER TABLE `lesson_progress` ADD CONSTRAINT `lesson_progress_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `lesson_visits` ADD CONSTRAINT `lesson_visits_content_lesson_id_foreign` FOREIGN KEY (`content_lesson_id`) REFERENCES `content_lessons` (`content_lesson_id`) ON DELETE CASCADE;
ALTER TABLE `lesson_visits` ADD CONSTRAINT `lesson_visits_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE;
ALTER TABLE `lesson_visits` ADD CONSTRAINT `lesson_visits_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `media_assets` ADD CONSTRAINT `media_assets_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE SET NULL;
ALTER TABLE `media_assets` ADD CONSTRAINT `media_assets_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE SET NULL;
ALTER TABLE `media_assets` ADD CONSTRAINT `media_assets_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `model_has_permissions` ADD CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;
ALTER TABLE `model_has_roles` ADD CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;
ALTER TABLE `quiz_attempts` ADD CONSTRAINT `quiz_attempts_quiz_id_foreign` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;
ALTER TABLE `quiz_attempts` ADD CONSTRAINT `quiz_attempts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `quiz_questions` ADD CONSTRAINT `quiz_questions_quiz_id_foreign` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;
ALTER TABLE `quiz_sessions` ADD CONSTRAINT `quiz_sessions_quiz_id_foreign` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;
ALTER TABLE `quiz_sessions` ADD CONSTRAINT `quiz_sessions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `quizzes` ADD CONSTRAINT `quizzes_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE;
ALTER TABLE `quizzes` ADD CONSTRAINT `quizzes_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `role_has_permissions` ADD CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;
ALTER TABLE `role_has_permissions` ADD CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;
ALTER TABLE `role_permissions` ADD CONSTRAINT `role_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;
ALTER TABLE `role_permissions` ADD CONSTRAINT `role_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;
ALTER TABLE `semesters` ADD CONSTRAINT `semesters_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`academic_year_id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `settings` ADD CONSTRAINT `settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `student_promotions` ADD CONSTRAINT `student_promotions_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`academic_year_id`) ON DELETE SET NULL;
ALTER TABLE `student_promotions` ADD CONSTRAINT `student_promotions_promoted_by_foreign` FOREIGN KEY (`promoted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `student_promotions` ADD CONSTRAINT `student_promotions_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`);
ALTER TABLE `students` ADD CONSTRAINT `students_admission_year_id_foreign` FOREIGN KEY (`admission_year_id`) REFERENCES `academic_years` (`academic_year_id`) ON DELETE SET NULL;
ALTER TABLE `students` ADD CONSTRAINT `students_archived_by_foreign` FOREIGN KEY (`archived_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
ALTER TABLE `students` ADD CONSTRAINT `students_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`) ON DELETE SET NULL;
ALTER TABLE `user_roles` ADD CONSTRAINT `user_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;
ALTER TABLE `user_roles` ADD CONSTRAINT `user_roles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
