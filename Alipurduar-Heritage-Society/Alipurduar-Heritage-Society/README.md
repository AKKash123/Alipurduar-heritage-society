# Alipurduar Heritage Society – Structured PHP & MySQL Project

*Preserving the Past, Inspiring the Future*

This project has been reorganized into a clean, production-ready **PHP 8.0+ & MySQL** folder structure while keeping all existing assets, SQL schema, JSON fallback data, and legacy Node.js runner intact.

## Folder Structure

```text
Alipurduar-Heritage-Society-Structured/
├── app/
│   ├── Config/
│   │   └── Database.php          # PDO MySQL singleton connection
│   ├── Controllers/              # Request controllers (MVC)
│   ├── Helpers/
│   │   └── functions.php         # Shared escaping & JSON helpers
│   ├── Models/                   # Database models
│   └── Views/
│       ├── admin/                # Admin CMS views
│       ├── errors/               # Error page templates
│       └── layouts/              # Shared header/footer layouts
├── config/
│   ├── app.php                   # App settings, timezone & paths
│   └── database.php              # MySQL connection configuration
├── database/
│   ├── migrations/               # Future schema migrations
│   ├── seeds/                    # Future seeders
│   └── schema.sql                # Original MySQL database dump (from sql/database.sql)
├── public/                       # Web document root (point Apache/Nginx here)
│   ├── api.php                   # Backend API endpoints
│   ├── config.php                # Active runtime configuration
│   ├── error.php                 # HTTP 404/500/503 handler
│   ├── index.php                 # Main application entry point
│   ├── visitors.php              # Visitor counter endpoint
│   ├── .htaccess                 # Apache rules for public/
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   ├── images/logo.jpg
│   │   ├── logo.jpg              # Compatibility copy for existing relative paths
│   │   └── screenshots/          # Desktop, mobile & admin screenshots
│   ├── data/                     # Protected JSON fallback store
│   └── uploads/                  # Uploaded media directory
├── storage/
│   ├── cache/                    # Application cache
│   ├── data/                     # Master copy of site_data.json & visitors.json
│   └── logs/                     # Application & error logs
├── legacy/
│   └── node-runner/
│       └── server.js             # Original standalone Node.js runner
├── .env.example                  # Environment variables template
├── .gitignore                    # Git ignore rules
├── .htaccess                     # Root protection & rewrite to public/
└── composer.json                 # PSR-4 autoloading & PHP requirements
```

## Quick Setup (PHP & MySQL)

1. **Copy environment file**:
   ```bash
   cp .env.example .env
   ```
   Update `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` (or in `config/database.php`).

2. **Import MySQL database**:
   ```bash
   mysql -u root -p -e "CREATE DATABASE alipurduar_heritage CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root -p alipurduar_heritage < database/schema.sql
   ```

3. **Run locally**:
   - **PHP Built-in Server**:
     ```bash
     php -S localhost:8000 -t public
     ```
   - **XAMPP / Apache**: Place the folder in `htdocs/` and visit `http://localhost/Alipurduar-Heritage-Society-Structured/`. The root `.htaccess` automatically routes traffic into `public/` and blocks direct access to `app/`, `config/`, `database/`, `storage/`, and `legacy/`.

4. **Permissions** (Linux/cPanel):
   Ensure `public/uploads/` and `storage/` are writable by the web server (`755`).
