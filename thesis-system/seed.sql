USE thesis_management;
INSERT INTO users (first_name,last_name,sex,username,email,password,user_type) VALUES ('System','Admin','Male','admin','admin@utms.local','$2y$10$gBnHw.zL36DmtNUZ327mZujDe/lfsXZTriQgJWGsM0ZpyC9IJPZgC','admin');
INSERT INTO pages (title,slug,content) VALUES ('Welcome to UTMS','home','Manage thesis groups, supervisors and progress in one place.');
INSERT IGNORE INTO pages (title,slug,content) VALUES ('About','about','UTMS manages thesis groups for the Faculty of Computer Science and IT.'),('Guidelines','guidelines','Form a group of four, submit a topic, then upload your thesis for review.');
