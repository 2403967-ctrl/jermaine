# QLine – Campus Queue Management System

Web-based queue system for the Registrar and Cashier windows (PHP 8, MySQL, Bootstrap 5).
Roles: guest, student, window staff, admin. Project: QLine A6, WS101 Web Systems Development.

## Default accounts (change them before sharing the link!)

| Role | Email | Password |
|---|---|---|
| Admin | admin@qline.test | Admin@123 |
| Staff (Registrar) | staff@qline.test | Staff@123 |
| Staff (Cashier) | cashier@qline.test | Staff@123 |
| Student | student@qline.test | Student@123 |

## Deploy on Render

**1. Database (TiDB Cloud Starter, free MySQL-compatible)**
- Create a Starter cluster (Singapore), click **Connect**, generate a password.
- Run `CREATE DATABASE qline_db;` in the SQL editor.
- Import the schema from your PC:
  `mysql -h HOST -P 4000 -u USER -p --ssl-mode=VERIFY_IDENTITY qline_db < database/qline.sql`

**2. Web service**
- Render > New > Web Service > select this repo > Language: **Docker** > Instance: **Free**.
  (Or New > Blueprint to use `render.yaml`.)
- Environment variables:

| Key | Value |
|---|---|
| `DB_HOST` | TiDB host |
| `DB_PORT` | `4000` |
| `DB_USER` | TiDB user (with prefix, e.g. `abc123.root`) |
| `DB_PASS` | TiDB password |
| `DB_NAME` | `qline_db` |

- Health Check Path: `/health.php` (already set in `render.yaml`).
- Create the service and open the `.onrender.com` URL.

Free-plan notes: the service sleeps after 15 minutes idle (the first load is slow) and
sessions reset when it restarts, so users have to log in again.

Errors never show in the browser; read them in Render > **Logs**.

## Run locally (XAMPP / Laragon)

1. Start Apache and MySQL, copy this folder to `C:\xampp\htdocs\qline`.
2. In phpMyAdmin create `qline_db` and import `database/qline.sql`.
3. Open http://localhost/qline/ (no config needed: root / empty password).

## Folder guide

- `config/` DB connection (environment variables) and app settings
- `includes/` session, auth, helpers, header/footer
- `admin/` dashboard and CRUD (departments, services, users, tickets)
- `staff/` queue page (call next, done, skip)
- `student/` get a ticket, my tickets
- `database/` `qline.sql` (schema and sample data; not copied into the Docker image)
- `health.php` health check for Render

## Security notes

Passwords use `password_hash()`, queries use prepared statements, output is escaped,
role checks run on every protected page, and every POST form has a CSRF token.
