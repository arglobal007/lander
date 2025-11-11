# Baby Katha Landing Page

## Local Setup

1. Copy `.env` and adjust the defaults that now target `http://localhost/all-projects/lander`, `lander2.0_db`, and your local timezone or credentials if they differ.
2. In phpMyAdmin (http://localhost/phpmyadmin) create a database named `lander2.0_db` if it does not exist already.
3. From the project root run `php database/auto_migrate.php`; it will replace the placeholder database name with whatever is configured in `.env` and seed the `admin_users` table (you can also import `database/migrations.sql` manually after replacing `{{DB_NAME}}` if needed).
4. Serve the project over `http://localhost/all-projects/lander` (or adjust `BASE_URL` in `.env` if you mount the folder elsewhere).

## Admin Access

- **URL:** `http://localhost/all-projects/lander/admin/login.php`
- **Email:** `admin@example.com`
- **Password:** `Admin@12345`

You can change the administrator details in phpMyAdmin after the first login or update the seed data in `database/migrations.sql` before importing.
