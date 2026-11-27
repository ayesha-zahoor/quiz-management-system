SET FOREIGN_KEY_CHECKS = 0;

-- 1 & 2. Institutes & Configurations (use INSERT IGNORE since these already ran)
INSERT IGNORE INTO quiz_management.institutes (id, name, phone, logo, license_key, license_expires_at, status, created_at, updated_at)
SELECT id, name, Contact, logo, license_key, license_expires_at, status, created_at, updated_at
FROM quiz_project.institutes;

INSERT IGNORE INTO quiz_management.institute_configurations
SELECT * FROM quiz_project.institute_configurations;

-- 3. Users (explicitly lists the 10 columns; recovery_email fields use defaults)
INSERT IGNORE INTO quiz_management.users (id, institute_id, role_id, name, email, student_roll_no, password, profile_image, created_at, updated_at)
SELECT id, institute_id, role_id, name, email, student_roll_no, password, profile_image, created_at, updated_at
FROM quiz_project.users;

-- 4. Classes (extracts numeric grade from class_name for class_number)
INSERT IGNORE INTO quiz_management.classes (id, institute_id, class_number, created_at, updated_at)
SELECT 
    id, 
    institute_id, 
    COALESCE(NULLIF(CAST(REGEXP_REPLACE(class_name, '[^0-9]', '') AS UNSIGNED), 0), 1),
    created_at, 
    updated_at
FROM quiz_project.classes;

-- 5. Subjects
INSERT IGNORE INTO quiz_management.subjects
SELECT * FROM quiz_project.subjects;

-- 6. Class Pivot Tables
INSERT IGNORE INTO quiz_management.class_student
SELECT * FROM quiz_project.class_student;

INSERT IGNORE INTO quiz_management.class_teacher
SELECT * FROM quiz_project.class_teacher;

-- 7. Quizzes (copies real total_marks and omits old institute_id)
INSERT IGNORE INTO quiz_management.quizzes (id, class_id, subject_id, created_by, title, time_limit_minutes, pass_marks, total_marks, is_published, created_at, updated_at)
SELECT id, class_id, subject_id, created_by, title, time_limit_minutes, pass_marks, total_marks, is_published, created_at, updated_at
FROM quiz_project.quizzes;

-- 8. Questions, Options, Attempts & Student Answers
INSERT IGNORE INTO quiz_management.questions
SELECT * FROM quiz_project.questions;

INSERT IGNORE INTO quiz_management.options
SELECT * FROM quiz_project.options;

INSERT IGNORE INTO quiz_management.quiz_attempts
SELECT * FROM quiz_project.quiz_attempts;

INSERT IGNORE INTO quiz_management.student_answers
SELECT * FROM quiz_project.student_answers;

-- 9. Tokens & System Logs
INSERT IGNORE INTO quiz_management.password_reset_tokens
SELECT * FROM quiz_project.password_reset_tokens;

INSERT IGNORE INTO quiz_management.personal_access_tokens
SELECT * FROM quiz_project.personal_access_tokens;

INSERT IGNORE INTO quiz_management.system_logs
SELECT * FROM quiz_project.system_logs;

SET FOREIGN_KEY_CHECKS = 1;
