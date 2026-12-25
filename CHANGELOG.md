# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Added
- CSRF protection for all state-changing requests (login, registration, logout, user/course CRUD, enrollment, assignment upload, and grading) using per-session tokens.
- `.env.example`, `.gitignore`, and `.htaccess` for consistent local setup and Apache routing.
- GitHub Actions CI: PHP syntax lint across all files, plus a MySQL-backed integration smoke test covering landing page, authentication, and role-based access control.
- Security headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`).
- Compatibility bootstrap for view scripts and missing controllers/helpers.

### Changed
- Logout now requires `POST` with a valid CSRF token and clears the remember-me cookie.
- User deletion and course deletion now use `POST` forms instead of `GET` links.
- `APP_DEBUG` defaults to `false`; real environment variables override `.env` values.
- Base path detection uses the configured `APP_URL` instead of a hardcoded `/UniGate` prefix.
- `database-setup.php` strips SQL comments and splits statements reliably.
- Updated README with accurate setup, testing, and security documentation.

### Fixed
- Fatal parse error caused by invalid `str starts_with` call in the router.
- Updating a user without entering a new password no longer overwrites the existing password hash.
- Assignment uploads are stored under the configured `uploads/lectures` directory and the `enrollments.enrolled_at` column is used consistently.
- Removed stray placeholder text files from `logs/` and `uploads/lectures/`.

## [1.0.0] - 2026-06-12

### Added
- Initial release of the UniGate e-lecture platform (MVC structure, RBAC, course and user management).
