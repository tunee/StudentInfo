# Student Information System using AI AGILE IDE v1

A PHP and SQLite student directory with sign-in and admin user management.

## Run locally

PHP 8.0 or later with PDO SQLite and mbstring is required. Before starting the server, create the first administrator:

```sh
php setup-admin.php
php -S localhost:8000
```

Enter a username and a password of at least 12 bytes when prompted. The password is visible while typing. Open http://localhost:8000 and sign in. Visitors can register regular user accounts from the sign-in page. Administrators can sign in at /admin-login.php to access the administrator dashboard, user management, and student directory. Regular users can manage student records but cannot manage accounts. Removing an account prevents its existing sessions from accessing the application on their next request.

The application stores its data in students.sqlite; the project directory must be writable by PHP. Back up this file to preserve records and accounts. This application is intended for local use or a trusted environment.

Signed-in users can submit admission applications from the directory and see their own submissions. Administrators can review submissions from the dashboard. Programme names are entered by applicants; there is no programme catalogue.

Administrators can manage the course catalogue from the dashboard. Signed-in users can register for courses and withdraw on the course registration page. A course cannot be deleted while it has registrations. The catalogue is separate from existing directory course names and admission programmes.
Users must withdraw from their courses before an administrator can remove their account.
