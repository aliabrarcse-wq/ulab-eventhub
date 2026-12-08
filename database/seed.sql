-- ============================================================================
-- Seed Data for ULAB EventHub (University of Liberal Arts Bangladesh)
-- Demo Passwords:
--   Admin  (admin@ulab.edu.bd):              Admin@2026
--   Students (*@ulab.edu.bd):                Student@2026
-- ============================================================================

USE `campus_events_db`;

-- Seed Users
INSERT INTO `users` (`university_id`, `full_name`, `email`, `password_hash`, `department`, `role`) VALUES
('OSA-001', 'Dr. Tanvir Ahmed (OSA Coordinator)', 'admin@ulab.edu.bd', '$2y$12$RURIE0wELuNzp3O0X6OVz.p5D91tVwgh0fo5geCBhA7uMQ2iCQCWC', 'Office of Student Affairs (OSA)', 'admin'),
('231014014', 'Ayesha Rahman', 'ayesha.rahman@ulab.edu.bd', '$2y$12$/DX0NcTiDkt4bL7jervBeeJA5zTOY8HA6oZc8c.8DzcVQ/Y.ap4lG', 'Computer Science & Engineering (CSE)', 'student'),
('232014029', 'Rafiqul Hasan', 'rafiq.hasan@ulab.edu.bd', '$2y$12$/DX0NcTiDkt4bL7jervBeeJA5zTOY8HA6oZc8c.8DzcVQ/Y.ap4lG', 'Media Studies & Journalism (MSJ)', 'student'),
('241011008', 'Nadia Karim', 'nadia.karim@ulab.edu.bd', '$2y$12$/DX0NcTiDkt4bL7jervBeeJA5zTOY8HA6oZc8c.8DzcVQ/Y.ap4lG', 'ULAB School of Business (BBA)', 'student');

-- Seed Categories
INSERT INTO `categories` (`name`, `slug`, `badge_color`, `description`) VALUES
('Technical & CSE Labs', 'technical-cse-labs', 'primary', 'Programming, AI/NLP, robotics, and web engineering workshops'),
('Liberal Arts & Seminars', 'liberal-arts-seminars', 'info', 'Guest lectures, media screenings, and research colloquia'),
('Career & Placement', 'career-placement', 'success', 'Career fairs, CV clinics, and industry networking sessions'),
('Cultural & Media Arts', 'cultural-media-arts', 'warning', 'ULAB TV showcases, debate, music, and cultural evenings'),
('Sports & Fair Play', 'sports-fair-play', 'danger', 'Fair Play Cup cricket, football, and campus wellness activities');

-- Seed Events (ULAB Permanent Campus, 688 Beribadh Road, Mohammadpur, Dhaka-1207)
INSERT INTO `events` (`category_id`, `created_by`, `title`, `description`, `venue`, `event_date`, `start_time`, `end_time`, `capacity`, `status`) VALUES
(1, 1, 'Full-Stack Web Security & OWASP Workshop',
 'Hands-on CSE 3120 lab session covering SQL injection defense with prepared statements, XSS escaping, and secure PHP session workflows on XAMPP.',
 'ULAB CSE Innovation Lab (Permanent Campus)', DATE_ADD(CURDATE(), INTERVAL 3 DAY), '14:00:00', '16:30:00', 40, 'upcoming'),

(2, 1, 'Bangla NLP, Digital Media & Liberal Arts Colloquium',
 'Joint faculty and researcher colloquium hosted by CSE and MSJ exploring ethical AI, Bangla natural language processing, and digital journalism.',
 'ULAB Permanent Campus Auditorium', DATE_ADD(CURDATE(), INTERVAL 5 DAY), '10:30:00', '12:30:00', 140, 'upcoming'),

(3, 1, 'ULAB Fall 2026 Career & Internship Fair',
 'Connect with leading software firms, media houses, and corporate recruiters organized by the ULAB Career Services Office and School of Business.',
 'ULAB Permanent Campus Plaza & Atrium', DATE_ADD(CURDATE(), INTERVAL 8 DAY), '09:30:00', '15:30:00', 220, 'upcoming'),

(1, 1, 'Competitive Programming & Robotics Lab Bootcamp',
 'Intensive small-cohort hands-on session in the ULAB CSE Competitive Programming and Robotics Lab covering algorithmic problem solving and embedded demos.',
 'ULAB Robotics & Programming Lab', DATE_ADD(CURDATE(), INTERVAL 11 DAY), '15:00:00', '17:30:00', 2, 'upcoming'),

(4, 1, 'Lake-View Terrace Cultural & Film Screening Night',
 'Evening showcase of student short films produced with ULAB TV & Media Labs followed by live acoustic music at the scenic lake-view terrace.',
 'ULAB Lake-View Terrace (Permanent Campus)', DATE_ADD(CURDATE(), INTERVAL 14 DAY), '17:00:00', '20:00:00', 180, 'upcoming'),

(5, 1, 'ULAB Fair Play Cup Pre-Tournament Cricket Clinic',
 'Selection trials, fitness briefing, and inter-departmental friendly matches ahead of the annual ULAB Fair Play Cup T-20 Cricket Tournament.',
 'ULAB Permanent Campus Playground, Mohammadpur', DATE_ADD(CURDATE(), INTERVAL 18 DAY), '13:00:00', '16:30:00', 44, 'upcoming'),

(2, 1, 'Liberal Arts Research Ethics & Citation Seminar',
 'Academic seminar on ethical data stewardship, avoiding plagiarism, and IEEE/APA citation standards for undergraduate capstone reports.',
 'ULAB Central Library Seminar Hall', DATE_ADD(CURDATE(), INTERVAL -6 DAY), '11:00:00', '12:30:00', 60, 'completed'),

(3, 1, 'ULAB Alumni Mentorship Mixer (Draft)',
 'Planning draft for upcoming alumni networking session with senior graduates from CSE, MSJ, DEH, and USB.',
 'ULAB Faculty & Lake-View Lounge', DATE_ADD(CURDATE(), INTERVAL 28 DAY), '16:00:00', '18:00:00', 50, 'draft');

-- Seed Initial Registrations
INSERT INTO `registrations` (`event_id`, `user_id`, `status`, `notes`) VALUES
(1, 2, 'registered', 'Bringing laptop with XAMPP ready'),
(1, 3, 'registered', NULL),
(2, 2, 'registered', NULL),
(3, 4, 'registered', 'Interested in business analytics roles'),
(4, 3, 'registered', 'Robotics team participant'),
(7, 2, 'registered', 'Attended for CSE 3120 lab prep'),
(5, 2, 'cancelled', 'Schedule overlap with lab class');

UPDATE `registrations`
SET `cancelled_at` = CURRENT_TIMESTAMP
WHERE `event_id` = 5 AND `user_id` = 2 AND `status` = 'cancelled';
