# University Thesis Management System (UTMS)

**Course:** Web Application Development – PHP & MySQL  
**Class:** CA237
**Project:** University Thesis Management System

## Project description

UTMS is a database-driven web application developed with PHP and MySQL. It helps manage student thesis groups, topic proposals, supervisor assignments, thesis submissions and reviews through separate student, supervisor and administrator accounts.

## Main functions

- Public home page with a header, navigation, sidebar, content area and footer.
- User registration and login for students, supervisors and administrators.
- Role-based dashboards and access control.
- Admin management of users and thesis groups, including create, view, update and delete operations.
- Student group creation and topic proposal submission.
- Admin review and approval or rejection of topic proposals.
- Supervisor assignment and thesis submission/review workflow.
- Form validation and database operations using PHP and MySQL.
- Cookies and sessions for login, remember-me and user tracking.
- Automatic session expiration after five minutes of inactivity, followed by login again.
- Secure logout that clears the login session and remember-me cookie.

## Technologies

- PHP
- MySQL
- HTML
- CSS
- JavaScript
- XAMPP (Apache and MySQL)

## Requirements

- XAMPP or another PHP/MySQL local server.
- PHP with the `mysqli` extension enabled.
- A web browser.

## Installation

1. Copy the `thesis-system` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/` in your browser.
4. Import `database.sql`. This creates the `thesis_management` database and its tables.
5. Import `seed.sql` to add the initial administrator account and public website content.
6. Select the `thesis_management` database in phpMyAdmin, then import `database/defense_review_upgrade.sql` to enable defense-file review fields.
7. Open `config/database.php` and update the database username, password or database name if your local MySQL settings are different.
8. Open the project at `http://localhost/thesis-system/`.

## Default administrator login

- **Username:** `admin`
- **Password:** `Admin@12345`

## Group members

1. [Ikraam Abdirahman]
2. [Hidaya Ali Hashi]
3. [deeqo Abduqadir]

