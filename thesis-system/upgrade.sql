-- Run once if you imported an earlier database.sql
USE thesis_management;
ALTER TABLE topic_proposals
  ADD COLUMN IF NOT EXISTS research_area VARCHAR(100), ADD COLUMN IF NOT EXISTS problem_statement TEXT,
  ADD COLUMN IF NOT EXISTS objectives TEXT, ADD COLUMN IF NOT EXISTS methodology TEXT,
  ADD COLUMN IF NOT EXISTS supervisor_comment TEXT;
INSERT IGNORE INTO pages (title,slug,content) VALUES ('About','about','UTMS manages thesis groups for the Faculty of Computer Science and IT.'),('Guidelines','guidelines','Form a group of four, submit a topic, then upload your thesis for review.');

CREATE TABLE IF NOT EXISTS notifications (notification_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL,title VARCHAR(180) NOT NULL,message TEXT NOT NULL,link VARCHAR(255) DEFAULT NULL,is_read TINYINT(1) NOT NULL DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX(user_id,is_read,created_at),FOREIGN KEY(user_id) REFERENCES users(user_id) ON UPDATE CASCADE ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS defense_files (defense_file_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,thesis_id INT UNSIGNED NOT NULL,uploaded_by INT UNSIGNED NOT NULL,file_name VARCHAR(255) NOT NULL,file_path VARCHAR(500) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(thesis_id) REFERENCES theses(thesis_id) ON UPDATE CASCADE ON DELETE CASCADE,FOREIGN KEY(uploaded_by) REFERENCES users(user_id) ON UPDATE CASCADE ON DELETE RESTRICT) ENGINE=InnoDB;
