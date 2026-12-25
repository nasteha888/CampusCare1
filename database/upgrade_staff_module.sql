-- Staff module upgrade for an existing campuscare_db database.
-- Back up the database first. Run once in phpMyAdmin or the mysql client.

ALTER TABLE `assignments`
    ADD COLUMN `task_status` ENUM('assigned','in_progress','completed') NOT NULL DEFAULT 'assigned' AFTER `is_active`,
    ADD COLUMN `accepted_at` DATETIME DEFAULT NULL AFTER `task_status`,
    ADD COLUMN `completed_at` DATETIME DEFAULT NULL AFTER `accepted_at`,
    ADD KEY `idx_assignments_task_status` (`task_status`);

ALTER TABLE `updates`
    ADD COLUMN `image_path` VARCHAR(255) DEFAULT NULL AFTER `comment`;

-- Keep existing work sensible: resolved reports become completed tasks and
-- reports already in progress become in-progress tasks.
UPDATE `assignments` a
JOIN `reports` r ON r.report_id = a.report_id
SET a.task_status = 'completed',
    a.completed_at = COALESCE(a.completed_at, r.updated_at)
WHERE a.is_active = 1
  AND r.status = 'Resolved'
  AND a.task_status = 'assigned';

UPDATE `assignments` a
JOIN `reports` r ON r.report_id = a.report_id
SET a.task_status = 'in_progress',
    a.accepted_at = COALESCE(a.accepted_at, r.updated_at)
WHERE a.is_active = 1
  AND r.status = 'In Progress'
  AND a.task_status = 'assigned';
