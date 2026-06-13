-- ══════════════════════════════════════════════════════════════════
--  WPoets Full Stack Test — Database Schema
--  Run: mysql -u root -p < schema.sql
-- ══════════════════════════════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS wpoets_test
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE wpoets_test;

-- ── Categories (tabs / accordion items) ──────────────────────────
CREATE TABLE IF NOT EXISTS categories (
    id          INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)     NOT NULL,
    icon_file   VARCHAR(100)     NOT NULL          COMMENT 'SVG filename from /images/',
    sort_order  TINYINT UNSIGNED DEFAULT 0,
    created_at  DATETIME         DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Slides (one-to-many with categories) ─────────────────────────
CREATE TABLE IF NOT EXISTS slides (
    id           INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
    category_id  INT UNSIGNED     NOT NULL,
    eyebrow      VARCHAR(150)     DEFAULT ''         COMMENT 'Small ALL-CAPS label above heading',
    title        TEXT             NOT NULL,
    image_file   VARCHAR(150)     NOT NULL           COMMENT 'JPEG filename from /images/',
    sort_order   TINYINT UNSIGNED DEFAULT 0,
    created_at   DATETIME         DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id)
        REFERENCES categories(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Seed data ────────────────────────────────────────────────────
INSERT INTO categories (name, icon_file, sort_order) VALUES
    ('Learning',      'DL-learning.svg',      1),
    ('Technology',    'DL-technology.svg',    2),
    ('Communication', 'DL-communication.svg', 3);

INSERT INTO slides (category_id, eyebrow, title, image_file, sort_order) VALUES
    (1, 'Digital Learning Infrastructure', 'Usability enhancement and Training for Transaction Portal for Customers',   'DL-Learning-1.jpg', 1),
    (1, 'Digital Learning Infrastructure', 'Gamified Onboarding Platform for New Enterprise Users',                     'DL-Learning-1.jpg', 2),
    (1, 'Digital Learning Infrastructure', 'LMS Integration with Custom Analytics Dashboard',                           'DL-Learning-1.jpg', 3),
    (2, 'Technology Solutions',            'Cloud Migration Strategy for Legacy Financial Systems',                      'DL-Technology.jpg',  1),
    (2, 'Technology Solutions',            'API Gateway Redesign to Reduce Latency by 40%',                             'DL-Technology.jpg',  2),
    (2, 'Technology Solutions',            'DevOps Pipeline Automation for Continuous Delivery',                        'DL-Technology.jpg',  3),
    (3, 'Communication Strategy',          'Omnichannel Messaging Platform for Customer Retention',                     'DL-Communication.jpg', 1),
    (3, 'Communication Strategy',          'Internal Knowledge-Base Redesign to Cut Support Tickets',                   'DL-Communication.jpg', 2),
    (3, 'Communication Strategy',          'Real-Time Notification System for Field Service Teams',                     'DL-Communication.jpg', 3);
