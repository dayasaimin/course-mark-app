# CourseMark deployed demo snapshot

This directory preserves the read-only demo backend source and compiled Vue frontend, separately from the historical university source. The compiled frontend is not editable Vue source. Known limitations: missing analytics charts and course filtering issues.

For deployment, install Composer dependencies in api/, copy includes/db.example.php to includes/db.php and configure privately. Deploy frontend-build contents at the HTTPS web root and api/ alongside them. The API expects the reconstructed database schema. No database dump, credentials, or personal records are included. Do not deploy the example configuration unchanged.

The PHP entry point passed syntax checking; this snapshot has not been independently integration-tested. Do not publish real student data. Review historical repository files and history separately before making the repository public.
