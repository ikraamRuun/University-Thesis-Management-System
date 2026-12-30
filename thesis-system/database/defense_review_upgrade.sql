-- Run this ONCE in phpMyAdmin after selecting the thesis_management database.
-- Adds the fields required for supervisor review of defense files.
ALTER TABLE defense_files
    ADD COLUMN review_status ENUM('pending','approved','revision_required','rejected') NOT NULL DEFAULT 'pending' AFTER file_path,
    ADD COLUMN feedback TEXT NULL AFTER review_status,
    ADD COLUMN reviewed_by INT UNSIGNED NULL AFTER feedback,
    ADD COLUMN reviewed_at DATETIME NULL AFTER reviewed_by,
    ADD CONSTRAINT fk_defense_files_reviewed_by
        FOREIGN KEY (reviewed_by) REFERENCES users(user_id)
        ON UPDATE CASCADE ON DELETE SET NULL;
