# CourseMark App v2.0 - Enhanced Interactive Demo

Live demo: https://coursemark-app.infinityfree.io/

Vue 3 compiled frontend, PHP Slim API and MySQL. Lecturer, Student and Advisor roles. Features include course and student management, enrolment, assessment weighting (CA 60 / FE 40), weighted marks, carry marks, exam target calculator, appeals, UTM-based grading, GPA/CGPA and advisor monitoring.

## Demo accounts
Student: S001; Lecturer: lecturer01; Advisor: advisor01. Shared public demo password: `CourseDemo2027!`.

## Deployment
- Copy the contents of `frontend-build/` to the HTTPS web document root.
- Copy `api/` to the document root alongside the frontend files. Run `composer install --no-dev` in api/.
- Copy `api/includes/db.example.php` to `api/includes/db.php` and configure a private MySQL database. Never commit that file.
- Apache rewrite support and HTTPS are required for the existing API routes and secure session cookies.
- An existing compatible database is required; this package does not include a database dump or seed script. See docs/database.md.

## Release scope
Frontend V16, API V15, stylesheet V5 (last supplied stylesheet), original Vue vendor bundle. This is the deployed-style compiled frontend, not the original editable Vue single-file component project. Interactive modifications are browser sandbox changes, not permanent MySQL writes. Full regression and multi-semester CGPA tests are pending. Academic risk rules are demo rules. Not production-ready.
