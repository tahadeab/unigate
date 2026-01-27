# UniGate E-Lecture Platform

A modern web-based platform for managing university lectures, subjects, departments, and users with role-based access control (RBAC).

## Features

* 🔐 **Role-Based Access Control**: Admin, Professor, Teacher, and Student roles
* 👥 **User Management**: Complete user CRUD with department assignments
* 📚 **Course & Lecture Management**: Upload and manage course materials
* 🎓 **Student Enrollment**: Track student enrollments and grades
* 🌐 **Bilingual Support**: Arabic and English UI
* 📱 **Responsive Design**: Works on desktop and mobile devices

## Tech Stack

* **Backend**: PHP 8+ with PDO
* **Database**: MySQL 8+ / MariaDB 10.5+
* **Frontend**: HTML5, CSS3, Bootstrap 5, Vanilla JavaScript
* **Architecture**: MVC Pattern with Middleware

## Installation

### Prerequisites

* **PHP 8.0+** with extensions: `pdo`, `pdo_mysql`, `mbstring`, `openssl`
* **MySQL 8.0+** or **MariaDB 10.5+**
* **Web Server**: Apache (XAMPP/WAMP) or Nginx
* **Git** (for cloning the repository)

### Quick Setup (Recommended for Development)

#### Option 1: Using XAMPP (Windows/Mac/Linux)

1. **Install XAMPP**
   * Download from <https://www.apachefriends.org/>
   * Install XAMPP to default location (e.g., `C:\xampp`)
   * Start Apache and MySQL from XAMPP Control Panel

2. **Clone the project**
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/tahadeab/UniGate.git
   cd UniGate
   ```

3. **Configure environment**
   * Copy `.env.example` to `.env`:
     ```bash
     copy .env.example .env
     ```
   * Edit `.env` with your settings:
     ```env
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_NAME=unigate
     DB_USER=root
     DB_PASS=
     APP_URL=http://localhost/UniGate
     ```

4. **Setup the database**
   * Open Command Prompt/Terminal in the project directory
   * Run the setup script:
     ```bash
     php database-setup.php
     ```
   * This will automatically:
     * Create the `unigate` database
     * Run all schema migrations
     * Insert default roles, permissions, and test users

5. **Access the application**
   * Open your browser
   * Navigate to: `http://localhost/UniGate`
   * Login with test accounts (see below)

#### Option 2: Using WAMP (Windows)

1. **Install WAMP**
   * Download from <https://www.wampserver.com/>
   * Install to default location (e.g., `C:\wamp64`)
   * Start WampServer

2. **Clone the project**
   ```bash
   cd C:\wamp64\www
   git clone https://github.com/tahadeab/UniGate.git
   cd UniGate
   ```

3. **Follow steps 3-5 from XAMPP instructions above**
   * Update `APP_URL` to: `http://localhost/UniGate`

#### Option 3: Using PHP Built-in Server (Quick Testing Only)

1. **Clone the project**
   ```bash
   git clone https://github.com/tahadeab/UniGate.git
   cd UniGate
   ```

2. **Configure `.env`** (as shown above)

3. **Setup database**
   ```bash
   php database-setup.php
   ```

4. **Start PHP server**
   ```bash
   php -S localhost:8000
   ```

5. **Access**: `http://localhost:8000`

   > ⚠️ **Note**: Built-in server is for testing only, not for production!

### Manual Database Setup (Alternative)

If `database-setup.php` doesn't work:

1. **Create database manually**:
   * Open phpMyAdmin: `http://localhost/phpmyadmin`
   * Create new database: `unigate`
   * Set charset: `utf8mb4_unicode_ci`

2. **Import schema**:
   * In phpMyAdmin, select `unigate` database
   * Click "Import" tab
   * Choose file: `database/schema.sql`
   * Click "Go"

3. **Import seed data**:
   * Import file: `database/seeds.sql`
   * Click "Go"

### Troubleshooting

#### "php is not recognized as a command"

* **Windows**: Add PHP to your system PATH
  * XAMPP: Add `C:\xampp\php` to PATH
  * WAMP: Add `C:\wamp64\bin\php\php8.x.x` to PATH
* **Or run directly**:
  ```bash
  C:\xampp\php\php.exe database-setup.php
  ```

#### Database Connection Errors

* Ensure MySQL/MariaDB is running
* Check `.env` credentials match your database settings
* For XAMPP/WAMP, default password is usually empty

#### 404 Errors / Page Not Found

* Check that `.htaccess` file exists in project root
* Enable `mod_rewrite` in Apache
* Verify `APP_URL` in `.env` matches your actual URL

#### Permission Errors (uploads/logs)

* **Windows**: Right-click folders → Properties → Security → Give full control
* **Linux/Mac**:
  ```bash
  chmod -R 775 uploads logs
  ```

## Default Accounts

After running the database setup, you can login with these test accounts:

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@unigate.com | password123 |
| Professor | professor@unigate.com | professor123 |
| Student | student@unigate.com | student123 |

**⚠️ Important**: Change these passwords in production!

## Project Structure

```
UniGate/
├── app/
│   ├── config/          # Configuration files
│   ├── controllers/     # Request handlers
│   ├── models/          # Data models
│   ├── middleware/      # Authentication & authorization
│   └── helpers/         # Utility functions
├── views/               # UI templates
│   ├── auth/           # Login, register pages
│   ├── admin/          # Admin dashboard & management
│   ├── teacher/        # Teacher dashboard & courses
│   ├── student/        # Student dashboard & courses
│   ├── departments/    # Department management
│   ├── subjects/       # Subject management
│   └── lectures/       # Lecture management
├── public/              # Static assets
│   ├── css/            # Stylesheets
│   └── js/             # JavaScript files
├── database/            # Database files
│   ├── schema.sql      # Database schema
│   └── seeds.sql       # Seed data
├── uploads/             # User uploaded files
├── logs/                # Application logs
├── .env                 # Environment configuration
├── .env.example         # Environment template
├── index.php            # Application entry point/router
└── database-setup.php   # Database setup script
```

## Usage

### Admin

* Access admin dashboard at `/admin/dashboard`
* Manage users (create, edit, delete, assign roles)
* Manage courses and subjects
* View system reports

### Professor/Teacher

* Access dashboard at `/teacher/dashboard`
* Create and manage lectures
* Upload course materials
* Grade student submissions

### Student

* Access dashboard at `/student/dashboard`
* View enrolled courses
* Download lecture materials
* View grades

## Development

### Adding New Routes

Edit `index.php` and add your route:

```php
if (strpos($uri, '/your-route') === 0) {
    require_once __DIR__ . '/app/controllers/YourController.php';
    AuthMiddleware::requireAuth();
    YourController::method();
    exit;
}
```

### Adding Permissions

1. Add permission to `database/seeds.sql`
2. Assign to roles in `role_permission` table
3. Use in code: `RBACMiddleware::requirePermission('your-permission')`

## Security

* Passwords are hashed using bcrypt
* SQL injection protection via PDO prepared statements
* CSRF protection through form tokens (coming soon)
* Session security with httponly and samesite cookies
* Input validation and sanitization
* Rate limiting on login attempts

## Contributing

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## License

This project is licensed under the MIT License - see the [License](License) file for details.

## Support

For issues and questions:

* Open an issue on GitHub
* Email: support@unigate.local

## Acknowledgments

* Bootstrap for UI components
* PHP community for best practices
* All contributors to this project

***

**Made with ❤️ for education**
