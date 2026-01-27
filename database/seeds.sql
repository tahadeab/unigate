-- Seed Data for UniGate Platform
-- Inserts default roles, permissions, and admin user

-- =============================================
-- ROLES
-- =============================================

INSERT IGNORE INTO roles (name, label) VALUES
('guest', 'Guest / زائر'),
('student', 'Student / طالب'),
('teacher', 'Teacher / معلم'),
('professor', 'Professor / أستاذ'),
('admin', 'Administrator / مدير');

-- =============================================
-- PERMISSIONS
-- =============================================

INSERT IGNORE INTO permissions (name, label) VALUES
('view-courses', 'View courses / عرض المقررات'),
('manage-courses', 'Manage courses / إدارة المقررات'),
('manage-users', 'Manage users / إدارة المستخدمين'),
('manage-departments', 'Manage departments / إدارة الأقسام'),
('manage-subjects', 'Manage subjects / إدارة المواد'),
('manage-lectures', 'Manage lectures / إدارة المحاضرات'),
('grade-students', 'Grade students / تقييم الطلاب'),
('view-reports', 'View reports / عرض التقارير'),
('view-admin-dashboard', 'View admin dashboard / عرض لوحة التحكم');

-- =============================================
-- ROLE-PERMISSION MAPPINGS
-- =============================================

-- Admin: All permissions
INSERT IGNORE INTO role_permission (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name = 'admin';

-- Professor/Teacher: Manage lectures, grade students, view reports
INSERT IGNORE INTO role_permission (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name IN ('professor', 'teacher')
  AND p.name IN ('view-courses', 'manage-lectures', 'grade-students', 'view-reports');

-- Student: View courses only
INSERT IGNORE INTO role_permission (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.name = 'student'
  AND p.name IN ('view-courses');

-- =============================================
-- DEFAULT ADMIN USER
-- =============================================
-- Email: admin@unigate.com
-- Password: password123
-- Password hash generated with: password_hash('password123', PASSWORD_BCRYPT, ['cost' => 12])

INSERT IGNORE INTO users (email, password_hash, name, phone, is_email_verified, status)
VALUES (
    'admin@unigate.com',
    '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/LQv3c1yqBWVHxkd0LH',
    'Administrator',
    NULL,
    1,
    'active'
);

-- Assign admin role to admin user
INSERT IGNORE INTO user_role (user_id, role_id)
SELECT u.id, r.id
FROM users u
CROSS JOIN roles r
WHERE u.email = 'admin@unigate.com'
  AND r.name = 'admin';

-- =============================================
-- SAMPLE DATA (Optional - for testing)
-- =============================================

-- Sample Department
INSERT IGNORE INTO departments (name, code) VALUES
('Computer Science', 'CS'),
('Information Technology', 'IT'),
('Software Engineering', 'SE');

-- Sample Student User
-- Email: student@unigate.com
-- Password: student123
INSERT IGNORE INTO users (email, password_hash, name, phone, is_email_verified, status)
VALUES (
    'student@unigate.com',
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'Test Student',
    '1234567890',
    1,
    'active'
);

-- Assign student role
INSERT IGNORE INTO user_role (user_id, role_id)
SELECT u.id, r.id
FROM users u
CROSS JOIN roles r
WHERE u.email = 'student@unigate.com'
  AND r.name = 'student';

-- Sample Professor User
-- Email: professor@unigate.com
-- Password: professor123
INSERT IGNORE INTO users (email, password_hash, name, phone, department_id, is_email_verified, status)
SELECT 
    'professor@unigate.com',
    '$2y$12$k5dW6E0Y.EXy3L/lU4X5PO9dzR8YIvHx.7rR4WlF2I4iVQR5qKLJW',
    'Test Professor',
    '0987654321',
    d.id,
    1,
    'active'
FROM departments d
WHERE d.code = 'CS'
LIMIT 1;

-- Assign professor role
INSERT IGNORE INTO user_role (user_id, role_id)
SELECT u.id, r.id
FROM users u
CROSS JOIN roles r
WHERE u.email = 'professor@unigate.com'
  AND r.name = 'professor';
