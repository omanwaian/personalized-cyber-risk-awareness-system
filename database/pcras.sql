-- =============================================================================
-- PCRAS - Personalized Cyber Risk Awareness and Self-Assessment System
-- Database Schema and Seed Data
-- Engine: MySQL (InnoDB) | Compatible with XAMPP / phpMyAdmin
-- =============================================================================
-- Import instructions:
--   1. Open phpMyAdmin (http://localhost/phpmyadmin)
--   2. Click "Import" and select this file, OR run it from the SQL tab.
--   This script creates the database, all tables, indexes, foreign keys,
--   and inserts the default admin account, 30 questions, choices and
--   recommendations.
-- =============================================================================

-- Create and select the database -------------------------------------------
CREATE DATABASE IF NOT EXISTS `pcras`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE `pcras`;

-- Drop existing tables (safe re-import) ------------------------------------
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `user_recommendations`;
DROP TABLE IF EXISTS `responses`;
DROP TABLE IF EXISTS `assessments`;
DROP TABLE IF EXISTS `choices`;
DROP TABLE IF EXISTS `questions`;
DROP TABLE IF EXISTS `recommendations`;
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
-- TABLE: users
-- =============================================================================
CREATE TABLE `users` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `fullname`    VARCHAR(120)  NOT NULL,
    `email`       VARCHAR(160)  NOT NULL,
    `password`    VARCHAR(255)  NOT NULL,
    `role`        ENUM('student','admin') NOT NULL DEFAULT 'student',
    `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: questions
-- =============================================================================
CREATE TABLE `questions` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category`      VARCHAR(80)  NOT NULL,
    `question_text` VARCHAR(255) NOT NULL,
    `weight`        TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    KEY `idx_questions_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: choices
-- =============================================================================
CREATE TABLE `choices` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `question_id` INT UNSIGNED NOT NULL,
    `option_text` VARCHAR(160) NOT NULL,
    `score`       TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_choices_question` (`question_id`),
    CONSTRAINT `fk_choices_question`
        FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: assessments
-- =============================================================================
CREATE TABLE `assessments` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`         INT UNSIGNED NOT NULL,
    `total_score`     INT NOT NULL DEFAULT 0,
    `risk_level`      ENUM('Low','Medium','High') NOT NULL,
    `assessment_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_assessments_user` (`user_id`),
    KEY `idx_assessments_date` (`assessment_date`),
    KEY `idx_assessments_risk` (`risk_level`),
    CONSTRAINT `fk_assessments_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: responses
-- =============================================================================
CREATE TABLE `responses` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `assessment_id`   INT UNSIGNED NOT NULL,
    `question_id`     INT UNSIGNED NOT NULL,
    `selected_option` INT UNSIGNED NOT NULL,
    `score`           INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_responses_assessment` (`assessment_id`),
    KEY `idx_responses_question` (`question_id`),
    CONSTRAINT `fk_responses_assessment`
        FOREIGN KEY (`assessment_id`) REFERENCES `assessments` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_responses_question`
        FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: recommendations
-- =============================================================================
CREATE TABLE `recommendations` (
    `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `risk_level`          ENUM('Low','Medium','High','Category') NOT NULL,
    `category`            VARCHAR(80) NULL,
    `trigger_keyword`     VARCHAR(120) NULL,
    `recommendation_text` VARCHAR(400) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_reco_risk` (`risk_level`),
    KEY `idx_reco_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: user_recommendations
-- =============================================================================
CREATE TABLE `user_recommendations` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `assessment_id`     INT UNSIGNED NOT NULL,
    `recommendation_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_ur_assessment` (`assessment_id`),
    KEY `idx_ur_reco` (`recommendation_id`),
    CONSTRAINT `fk_ur_assessment`
        FOREIGN KEY (`assessment_id`) REFERENCES `assessments` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_ur_reco`
        FOREIGN KEY (`recommendation_id`) REFERENCES `recommendations` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE: audit_logs
-- =============================================================================
CREATE TABLE `audit_logs` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NULL,
    `action`     VARCHAR(255) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_audit_user` (`user_id`),
    KEY `idx_audit_date` (`created_at`),
    CONSTRAINT `fk_audit_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- SEED: Default users
-- Default admin login -> email: admin@pcras.test   password: Admin@123
-- Default demo student -> email: student@pcras.test password: Student@123
-- (Password hashes generated with PHP password_hash(..., PASSWORD_DEFAULT))
-- =============================================================================
INSERT INTO `users` (`fullname`, `email`, `password`, `role`) VALUES
('System Administrator', 'admin@pcras.test',
 '$2y$12$JxgRiKhUpQhWNz8FkRsOP.iFe28jgM5C18SDWU6V/6O.jSv.AdLZ.', 'admin'),
('Demo Student', 'student@pcras.test',
 '$2y$12$o88s0YYdDOlIPN4vavfM/O1AtRfUDVzE92XIOvmah2HZnd1Bg2SVG', 'student');

-- =============================================================================
-- SEED: Questions, Choices
-- Score convention per choice: 0 = Safe, 2 = Moderate, 5 = Risky, 10 = Critical
-- =============================================================================

-- ---- Category: Password Security ----------------------------------------
INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(1,'Password Security','Do you reuse the same password across multiple accounts?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(1,'Never - every account has a unique password',0),
(1,'Rarely - only for unimportant accounts',2),
(1,'Sometimes',5),
(1,'Always - I use one or two passwords everywhere',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(2,'Password Security','Do you enable Multi-Factor Authentication (MFA/2FA) where available?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(2,'Always - on all important accounts',0),
(2,'On some accounts',2),
(2,'Rarely',5),
(2,'Never - I do not use MFA',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(3,'Password Security','Do you use a password manager to store your passwords?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(3,'Yes - I use a reputable password manager',0),
(3,'Sometimes / for a few accounts',2),
(3,'No - I memorise them',5),
(3,'No - I write them in a notebook or text file',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(4,'Password Security','Do you share your passwords with friends, family or colleagues?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(4,'Never',0),
(4,'Rarely - only in emergencies',2),
(4,'Sometimes',5),
(4,'Often',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(5,'Password Security','How strong are the passwords you typically create?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(5,'Long passphrases with mixed characters',0),
(5,'8+ characters with some complexity',2),
(5,'Short but memorable words',5),
(5,'Simple words or numbers (e.g. 123456, name)',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(6,'Password Security','How often do you change passwords on critical accounts after a breach alert?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(6,'Immediately when notified',0),
(6,'Within a few days',2),
(6,'Eventually, if I remember',5),
(6,'Never',10);

-- ---- Category: Phishing Awareness ---------------------------------------
INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(7,'Phishing Awareness','Do you verify the sender address before acting on an email?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(7,'Always',0),
(7,'Usually',2),
(7,'Rarely',5),
(7,'Never',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(8,'Phishing Awareness','Do you click links in emails or messages from unknown senders?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(8,'Never',0),
(8,'Rarely',2),
(8,'Sometimes',5),
(8,'Often',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(9,'Phishing Awareness','Do you open email attachments from people you do not know?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(9,'Never',0),
(9,'Rarely',2),
(9,'Sometimes',5),
(9,'Often',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(10,'Phishing Awareness','Would you provide login details on a page reached from an email link?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(10,'Never - I navigate to the site manually',0),
(10,'Only if the site looks official',2),
(10,'Sometimes',5),
(10,'Yes, if the email looks urgent',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(11,'Phishing Awareness','Can you recognise common signs of a phishing message?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(11,'Yes - confidently',0),
(11,'Most of the time',2),
(11,'Sometimes unsure',5),
(11,'No - I cannot tell',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(12,'Phishing Awareness','Do you report suspicious emails to IT or mark them as phishing?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(12,'Always',0),
(12,'Usually',2),
(12,'Rarely',5),
(12,'Never - I just delete or ignore them',10);

-- ---- Category: Safe Browsing --------------------------------------------
INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(13,'Safe Browsing','Do you check for HTTPS (the padlock) before entering sensitive data?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(13,'Always',0),
(13,'Usually',2),
(13,'Rarely',5),
(13,'Never',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(14,'Safe Browsing','Do you use public Wi-Fi for banking or sensitive logins without a VPN?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(14,'Never',0),
(14,'Rarely',2),
(14,'Sometimes',5),
(14,'Often',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(15,'Safe Browsing','Do you download files or software from unknown or unofficial sources?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(15,'Never - only official stores/sites',0),
(15,'Rarely',2),
(15,'Sometimes',5),
(15,'Often',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(16,'Safe Browsing','Do you use a VPN on untrusted networks?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(16,'Always on public networks',0),
(16,'Sometimes',2),
(16,'Rarely',5),
(16,'Never / do not know what a VPN is',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(17,'Safe Browsing','Do you ignore browser security warnings about unsafe sites?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(17,'Never - I heed the warning',0),
(17,'Rarely',2),
(17,'Sometimes',5),
(17,'Often - I click through them',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(18,'Safe Browsing','Do you clear cookies/cache or use private browsing on shared computers?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(18,'Always',0),
(18,'Usually',2),
(18,'Rarely',5),
(18,'Never',10);

-- ---- Category: Software Updates -----------------------------------------
INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(19,'Software Updates','Do you regularly update your computer operating system and software?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(19,'Automatically / as soon as available',0),
(19,'Within a week or two',2),
(19,'Only occasionally',5),
(19,'Never / I postpone indefinitely',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(20,'Software Updates','Do you keep your phone/mobile apps updated?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(20,'Yes - automatic updates on',0),
(20,'Mostly',2),
(20,'Rarely',5),
(20,'Never',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(21,'Software Updates','Do you keep antivirus/anti-malware definitions up to date?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(21,'Yes - always current',0),
(21,'Usually',2),
(21,'Rarely',5),
(21,'I have no antivirus',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(22,'Software Updates','Do you continue using software that no longer receives security updates?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(22,'Never',0),
(22,'Rarely',2),
(22,'Sometimes',5),
(22,'Often',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(23,'Software Updates','Do you back up your important data regularly?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(23,'Yes - automated regular backups',0),
(23,'Occasionally',2),
(23,'Rarely',5),
(23,'Never',10);

-- ---- Category: Social Media Security ------------------------------------
INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(24,'Social Media Security','Do you overshare personal information (address, phone, location) online?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(24,'Never',0),
(24,'Rarely',2),
(24,'Sometimes',5),
(24,'Often',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(25,'Social Media Security','Do you accept friend/connection requests from people you do not know?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(25,'Never',0),
(25,'Rarely',2),
(25,'Sometimes',5),
(25,'Often',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(26,'Social Media Security','Have you reviewed and tightened your privacy settings on social media?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(26,'Yes - regularly reviewed',0),
(26,'Once, a while ago',2),
(26,'Rarely',5),
(26,'Never - default/public settings',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(27,'Social Media Security','Do you post your real-time location or travel plans publicly?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(27,'Never',0),
(27,'Rarely',2),
(27,'Sometimes',5),
(27,'Often',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(28,'Social Media Security','Do you click on viral quizzes/apps that request access to your profile?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(28,'Never',0),
(28,'Rarely',2),
(28,'Sometimes',5),
(28,'Often',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(29,'Social Media Security','Do you use the same email/password for social media and important accounts?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(29,'Never',0),
(29,'Rarely',2),
(29,'Sometimes',5),
(29,'Always',10);

INSERT INTO `questions` (`id`,`category`,`question_text`,`weight`) VALUES
(30,'Social Media Security','Do you verify unexpected money/help requests from "friends" before acting?',1);
INSERT INTO `choices` (`question_id`,`option_text`,`score`) VALUES
(30,'Always - I confirm via another channel',0),
(30,'Usually',2),
(30,'Rarely',5),
(30,'Never - I just respond',10);

-- =============================================================================
-- SEED: Recommendations
-- risk_level = Low/Medium/High -> general advice shown by overall risk band
-- risk_level = Category        -> rule-based, triggered by behaviour keyword
-- =============================================================================

-- General recommendations by overall risk band ----------------------------
INSERT INTO `recommendations` (`risk_level`,`category`,`trigger_keyword`,`recommendation_text`) VALUES
('Low', NULL, NULL, 'Great work! Your cyber habits are strong. Keep your software updated and stay alert to new threats.'),
('Low', NULL, NULL, 'Consider helping friends and family improve their security awareness too.'),
('Medium', NULL, NULL, 'You have a moderate risk profile. Address the highlighted weak areas below to significantly improve your security.'),
('Medium', NULL, NULL, 'Enable Multi-Factor Authentication on all important accounts as a priority.'),
('High', NULL, NULL, 'Your risk level is HIGH. Take immediate action on the recommendations below to protect your accounts and data.'),
('High', NULL, NULL, 'Start with the basics: unique strong passwords, a password manager, and MFA on email and banking.');

-- Rule-based recommendations triggered by specific risky answers ----------
INSERT INTO `recommendations` (`risk_level`,`category`,`trigger_keyword`,`recommendation_text`) VALUES
('Category','Password Security','password_reuse','Stop reusing passwords. Create a unique password for every account so one breach cannot compromise the rest.'),
('Category','Password Security','password_manager','Use a reputable password manager (e.g. Bitwarden, KeePass) to generate and store strong unique passwords.'),
('Category','Password Security','mfa','Enable Multi-Factor Authentication (MFA/2FA) on email, banking and social accounts for a critical extra layer of protection.'),
('Category','Password Security','password_sharing','Avoid sharing passwords. If access must be shared, use built-in sharing features or change the password afterwards.'),
('Category','Password Security','weak_password','Use long passphrases (12+ characters) mixing words, numbers and symbols instead of simple or common passwords.'),
('Category','Phishing Awareness','phishing_links','Do not click links from unknown or unexpected messages. Hover to inspect the URL and navigate to sites manually.'),
('Category','Phishing Awareness','phishing_sender','Always verify the sender''s email address and be suspicious of urgency, threats or unexpected requests.'),
('Category','Phishing Awareness','phishing_attachment','Never open attachments from unknown senders. Scan attachments and confirm with the sender through another channel.'),
('Category','Phishing Awareness','phishing_training','Take a short phishing-awareness training to learn to spot scams. Treat urgent unexpected messages with caution.'),
('Category','Safe Browsing','https','Check for HTTPS and the padlock icon before entering passwords or payment details on any website.'),
('Category','Safe Browsing','public_wifi','Avoid sensitive activity on public Wi-Fi. Use a trusted VPN to encrypt your connection on untrusted networks.'),
('Category','Safe Browsing','vpn','Install and use a reputable VPN when connecting to public or untrusted networks.'),
('Category','Safe Browsing','unknown_downloads','Only download software from official app stores or the vendor''s official website to avoid malware.'),
('Category','Software Updates','updates','Enable automatic updates for your operating system and applications to patch security vulnerabilities quickly.'),
('Category','Software Updates','antivirus','Install reputable antivirus software and keep its definitions up to date.'),
('Category','Software Updates','backup','Set up regular automated backups (cloud or external drive) so you can recover from ransomware or data loss.'),
('Category','Social Media Security','oversharing','Limit the personal information you share publicly. Attackers use it for social engineering and identity theft.'),
('Category','Social Media Security','unknown_requests','Only accept friend/connection requests from people you actually know.'),
('Category','Social Media Security','privacy_settings','Review and tighten your social media privacy settings so posts and profile data are not public.');

-- =============================================================================
-- End of schema
-- =============================================================================
