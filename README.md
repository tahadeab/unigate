# UniGate E-Lecture Platform

[![CI](https://github.com/tahadeab/unigate/actions/workflows/ci.yml/badge.svg)](https://github.com/tahadeab/unigate/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](License)

> **In 30 seconds:** a bilingual (Arabic/English) university e-lecture platform with RBAC (Admin, Professor, Teacher, Student), course enrollments, assignments, submissions and grading (PHP 8 · PDO · MySQL · Bootstrap 5). Import `database/schema.sql` and `database/seeds.sql`, then open the app — `php -S 127.0.0.1:8000 index.php` for local testing.

A web-based platform for managing university lectures, courses, subjects, departments, and users with role-based access control (RBAC).

## Features

- **Role-Based Access Control**: Admin, Professor, Teacher, and Student roles
- **User Management**: User CRUD with role assignments
- **Course & Lecture Management**: Manage courses, enrollments, assignments, and submissions
- **Grading**: Teachers can review and grade student submissions
- **Bilingual UI**: Arabic and English labels
- **Responsive Design**: Works on desktop and mobile devices

## Tech Stack

- **Backend**: PHP 8.0+ with PDO
- **Database**: MySQL 8+ / MariaDB 10.5+
- **Frontend**: HTML5, CSS3, Bootstrap 5, Vanilla JavaScript
- **Architecture**: MVC-style structure with middleware

## Installation

### Prerequisites

- **PHP 8.0+** with extensions: `pdo`, `pdo_mysql`, `mbstring`, `openssl`
- **MySQL 8.0+** or **MariaDB 10.5+**
- **Web Server**: Apache (XAMPP/WAMP) or Nginx; PHP's built-in server works for local testing

### Quick Setup

1. **Clone the repository**

   ```bash
   git clone https://github.com/tahadeab/unigate.git
   cd unigate
   ```

2. **Configure the environment**

   ```bash
   cp .env.example .env
   ```

   Environment variables set in the shell take precedence over `.env`. Edit `.env` for your local database credentials and set `APP_URL` to the URL you will browse (for example `http://localhost:8000` when using the built-in server).

3. **Create the database and seed data**

   ```bash
   php database-setup.php
   ```

   The script creates the database, applies `database/schema.sql`, and inserts roles, permissions, and demo accounts from `database/seeds.sql`.

   Manual alternative: create a `unigate` database with `utf8mb4_unicode_ci`, then import `database/schema.sql` followed by `database/seeds.sql`.

4. **Start the application**

   With Apache/XAMPP/WAMP, point the document root at the project root (the included `.htaccess` routes requests to `index.php`).

   With the PHP built-in server (local testing only):

   ```bash
   php -S 127.0.0.1:8000 index.php
   ```

   Then open `http://127.0.0.1:8000`.

### Environment Variables

| Variable | Description | Default |
|---|---|---|
| `APP_NAME` | Application name | `UniGate` |
| `APP_ENV` | Environment name | `local` |
| `APP_DEBUG` | Show detailed errors (keep `false` in production) | `false` |
| `APP_URL` | Public base URL used in links and redirects | `http://localhost/UniGate` |
| `SESSION_SECURE` | Send session cookie only over HTTPS | `false` |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Database connection | `127.0.0.1`, `3306`, `unigate`, `root`, empty |
| `UPLOAD_DIR` | Upload directory relative to project root | `uploads` |
| `MAX_FILE_SIZE` | Maximum upload size in bytes | `10485760` |

## Default Accounts (demo seed only)

`database/seeds.sql` creates one demo account per role (Admin, Professor, Student) with **well-known demo passwords documented in that file**. They exist so a fresh local install can be explored immediately.

> ⚠️ **Before any public or shared deployment:** change every demo password, remove unused demo accounts, set `APP_DEBUG=false`, and use `SESSION_SECURE=true` behind HTTPS. Do not reuse these demo credentials for real users.

## Testing & CI

The GitHub Actions workflow runs on every push and pull request:

1. **Lint**: `php -l` on every PHP file.
2. **Integration**: starts MySQL, imports schema and seeds, launches the app with `php -S`, and verifies landing page, login, admin dashboard, student RBAC restrictions, and CSRF rejection.

Local syntax check:

```bash
find . -name "*.php" -not -path "./vendor/*" -print0 | xargs -0 -n1 php -l
```

## Security

- Passwords are hashed with `password_hash` (bcrypt).
- SQL access uses PDO prepared statements.
- All POST forms include a per-session CSRF token verified via `hash_equals`.
- Session cookies are `HttpOnly` and `SameSite=Lax`; set `SESSION_SECURE=true` on HTTPS.
- Login attempts are rate-limited by IP address.
- Keep `.env` out of version control (already ignored) and never commit real credentials.

See [SECURITY.md](SECURITY.md) for vulnerability reporting.

## Project Structure

```text
unigate/
├── app/
│   ├── config/          # Configuration and database connection
│   ├── controllers/     # Request handlers
│   ├── helpers/         # Utility and CSRF helpers
│   ├── middleware/      # Authentication and authorization
│   └── models/          # Data models
├── views/               # UI templates and shared view bootstrap
├── public/              # Static assets
├── database/            # schema.sql and seeds.sql
├── uploads/             # User uploads (runtime)
├── logs/                # Application logs (runtime)
├── index.php            # Front controller / router
├── database-setup.php   # Database bootstrap script
└── healthcheck.php      # CLI health checker
```

## License

Licensed under the MIT License — see [License](License).
