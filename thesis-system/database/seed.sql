USE thesis_db;
INSERT INTO settings (setting_key, setting_value) VALUES
('site_name','University Thesis Management System'),
('header_text','Propose, submit and defend your thesis in one place'),
('footer_text','Faculty of Computer Science & IT'),
('academic_year','2026/2027'), ('semester','1'),
('allowed_file_types','pdf'), ('max_upload_mb','10');

INSERT INTO pages (title, slug, content, menu_position, sort_order, page_status) VALUES
('About','about','This system manages thesis groups from topic proposal to final defense.','nav',1,'published'),
('Guidelines','guidelines','Each group has exactly four students, and one of them is the leader.','both',2,'published');

INSERT INTO announcements (title, body, announcement_status) VALUES
('Welcome','Thesis registration will open soon.','published');
