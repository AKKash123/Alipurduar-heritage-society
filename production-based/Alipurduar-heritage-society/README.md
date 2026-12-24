<div align="center">

<img src="public/assets/logo.jpg" alt="Alipurduar Heritage Society Logo" width="150" style="border-radius: 50%;" />

# Alipurduar Heritage Society – Digital Museum

*Preserving the Past, Inspiring the Future*

[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](public/index.php) [![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](database/schema.sql) [![Node.js](https://img.shields.io/badge/Node.js-Legacy%20Runner-339933?style=for-the-badge&logo=nodedotjs&logoColor=white)](legacy/node-runner/server.js) [![Languages](https://img.shields.io/badge/Languages-English%20%7C%20%E0%A6%AC%E0%A6%BE%E0%A6%82%E0%A6%B2%E0%A6%BE%20%7C%20%E0%A4%B9%E0%A4%BF%E0%A4%A8%E0%A5%8D%E0%A4%A6%E0%A5%80-e5a73b?style=for-the-badge)](#key-features) [![Database](https://img.shields.io/badge/Backup-JSON%20%2B%20SQL%20%2B%20CSV-144336?style=for-the-badge)](#database--backup) [![Responsive](https://img.shields.io/badge/Mobile-100%25%20Responsive-0d2d24?style=for-the-badge)](#screenshots)

**A multilingual digital museum, heritage map, and CMS platform for the Alipurduar & Dooars region — reorganized into a production-ready PHP 8.0+ & MySQL project structure.**

[Architecture](#-folder-architecture) • [Features](#-key-features) • [Screenshots](#-screenshots) • [Admin Panel](#-admin-panel) • [Quick Start](#-running-locally) • [Troubleshooting](#-troubleshooting) • [Database & Backup](#-database--backup)

</div>

---

## 📁 Folder Architecture

The project follows a clean, MVC-ready separation of concerns. Only the `public/` directory is exposed to the web, while application logic, configuration, database files, and master storage remain protected outside the web root.

```text
Alipurduar-Heritage-Society-Structured/
├── app/                          # Core PHP application (PSR-4: App\)
│   ├── Config/
│   │   └── Database.php          # PDO MySQL singleton connection manager
│   ├── Controllers/              # Request controllers (MVC expansion)
│   ├── Helpers/
│   │   └── functions.php         # Shared escaping & JSON response helpers
│   ├── Models/                   # Database models (MVC expansion)
│   └── Views/
│       ├── admin/                # Admin CMS view templates
│       ├── errors/               # Custom error page templates
│       └── layouts/              # Shared header/footer layouts
├── config/                       # Application & database configuration
│   ├── app.php                   # App name, debug mode, timezone & paths
│   └── database.php              # MySQL connection credentials & PDO options
├── database/                     # Database schema & versioning
│   ├── migrations/               # Future schema migration files
│   ├── seeds/                    # Future database seeders
│   └── schema.sql                # Ready-to-import MySQL schema & seed data
├── public/                       # Web document root (point Apache/Nginx here)
│   ├── .htaccess                 # Apache rules for public/
│   ├── api.php                   # Backend REST/JSON API endpoints
│   ├── config.php                # Active runtime config & JSON store loader
│   ├── error.php                 # HTTP 404 / 500 / 503 error handler
│   ├── index.php                 # Main application entry point
│   ├── visitors.php              # Lightweight cookie-based visitor counter
│   ├── assets/
│   │   ├── css/                  # Extracted stylesheets (optional expansion)
│   │   ├── js/                   # Extracted scripts (optional expansion)
│   │   ├── images/logo.jpg       # Organized brand logo
│   │   ├── logo.jpg              # Compatibility copy for relative paths
│   │   └── screenshots/          # Desktop, mobile & admin screenshots
│   ├── data/                     # Protected runtime JSON fallback store
│   └── uploads/                  # Uploaded media (photos, videos, PDFs)
├── storage/                      # Internal non-public storage
│   ├── cache/                    # Application cache directory
│   ├── data/                     # Master backup copy of site_data.json & visitors.json
│   └── logs/                     # Application & error logs
├── legacy/
│   └── node-runner/
│       └── server.js             # Original standalone Node.js runner
├── .env.example                  # Environment variables template
├── .gitignore                    # Git ignore rules
├── .htaccess                     # Root security rules & rewrite into public/
├── composer.json                 # PSR-4 autoloading & PHP extension requirements
└── README.md                     # Project documentation
```

### Breakdown of Each Part

| Directory / File | Purpose |
| :--- | :--- |
| **`app/`** | Houses reusable PHP classes following **PSR-4 autoloading** (`App\`). `app/Config/Database.php` provides a singleton PDO connection for MySQL, and `app/Helpers/functions.php` provides escaping (`h()`), JSON output (`json_response()`), and request body parsing (`read_json_body()`). |
| **`config/`** | Centralizes environment-aware configuration. `app.php` defines app metadata, timezone (`Asia/Kolkata`), and filesystem paths; `database.php` reads MySQL settings from environment variables with safe local defaults. |
| **`database/`** | Stores `schema.sql` (containing `ahs_database`, `ahs_members`, `ahs_notices`, `ahs_blogs`, `ahs_mous`, and `ahs_reviews` tables) along with dedicated `migrations/` and `seeds/` folders for future growth. |
| **`public/`** | The **only folder served by the web server**. Contains the active entry points (`index.php`, `api.php`, `config.php`, `visitors.php`, `error.php`), static assets, runtime `data/`, and user `uploads/`. |
| **`storage/`** | Holds non-public writable directories for `cache/`, `logs/`, and a master copy of the JSON data files (`storage/data/`). |
| **`legacy/node-runner/`** | Preserves the original standalone `server.js` runner for environments without PHP/XAMPP. |
| **`.htaccess` (root)** | Protects `app/`, `config/`, `database/`, `storage/`, `legacy/`, and sensitive files (`.env`, `.sql`, `.json`) from direct HTTP access while transparently routing requests into `public/`. |
| **`composer.json`** | Declares PHP `>=8.0`, required extensions (`ext-pdo`, `ext-pdo_mysql`, `ext-json`), and PSR-4 autoloading for `App\`. |

---

## 📸 Screenshots

| Desktop View (Hero & Navigation) | Mobile View (Responsive) |
| :---: | :---: |
| <img src="public/assets/screenshots/home-desktop.png" alt="Desktop Home View" width="520" /> | <img src="public/assets/screenshots/mobile-view.png" alt="Mobile Responsive View" width="210" /> |

<div align="center">

### Admin Control Center (`#admin`)

<img src="public/assets/screenshots/admin-panel.png" alt="Admin Panel Login & Control Center" width="680" />

</div>

---

## ✨ Key Features

* **🌐 Trilingual Interface**: Instant switching between **English**, **বাংলা (Bengali)**, and **हिन्दी (Hindi)**.
* **🛡️ Automated Anti-Piracy Watermark**: Low-opacity, small line-by-line **AHS Logo + Photographer Name** watermark overlay across all photos, automatic Canvas watermark stamping on uploads, plus right-click and drag protection.
* **🎞️ All-Format Media Uploads**: Supports photos (`.jpg`, `.png`, `.webp`, `.gif`, `.bmp`, `.svg`, `.avif`), videos (`.mp4`, `.webm`, `.ogg`, `.mov`, `.m4v`, `.avi`, `.mkv`), and `.pdf` documents.
* **▶️ 1-Tap Automated Slideshow**: Full-screen gallery slideshow with progress bar, play/pause, touch swipe, and keyboard shortcuts.
* **📢 Notice Board (`#notices`)**: Pinned and categorized announcements with picture/video upload support.
* **✍️ Blog Section (`#blogs`)**: Create, edit, and publish heritage blog posts with cover media, category filters, card/table view toggle, and pagination.
* **👥 Patrons & Members (`#members`)**: Grouped directory for **Chief Patron**, **Distinguished Members**, and **Society Members** with designations and bios.
* **🤝 MOU / Agreements (`#mou`)**: Institutional partnerships with status badges and document/image previews.
* **📚 Publications (`#pubs`)**: External online publication links (no upload) + audio-narrated archival articles.
* **🧩 Custom Section Builder**: Create, edit, show/hide, and delete custom sections directly from the Admin Panel.
* **🕰️ 4 Chronology Styles**: Switch between *Classic Vertical*, *Alternating Editorial (Zig-Zag)*, *Horizontal Exhibition*, and *Archival Grid*.
* **🏛️ Official Heritage Portals**: Direct footer links to [Directorate of Archaeology & Museums, WB](https://icad.wb.gov.in/directorates/archaeology.php) and [West Bengal Heritage Commission](https://wbhc.in/).

---

## ⚙️ Admin Panel

<details> <summary><b>Click to expand Admin Panel access & capabilities</b></summary>

### Accessing the Admin Panel

The Admin Panel is kept out of the public header for a clean interface. Open it via:

1. Clicking **⚙ Open Admin Panel** in the footer.
2. Appending `#admin` to the URL (e.g., `http://localhost:8000/#admin`).
3. Pressing **`Ctrl + Shift + A`**.

* **Default Password**: `admin2026` *(Update it immediately under **Overview & Settings → Update Admin Password**).*

### Admin Tabs

* **Overview & Settings**: Edit brand title, taglines, About Us (EN/BN/HI), contact info, theme, watermark toggle, and default photographer name.
* **Custom Sections**: Create, edit, toggle visibility, and delete custom sections.
* **Patrons & Members**: Add/edit/delete Chief Patron, Distinguished Members, and Society Members.
* **Blogs**: Create/edit/delete blog posts with cover photos/videos.
* **Notices**: Publish/edit/pin/delete notices with picture uploads.
* **MOU / Agreements**: Manage institutional MOUs and upload documents/photos.
* **Publications (Links)**: Manage external online article/journal links.
* **Gallery & Media**: Insert/edit/hide/delete photos & videos with automatic watermarking.
* **Chronology & Style**: Switch timeline styles and manage historical milestones.
* **Reviews & Inquiries**: Approve, hide, feature, or delete visitor reviews and contact messages.
* **Database & Backup**: Export `.json`, `.sql`, and `.csv` backups or restore from `.json`.

</details>

---

## 🚀 Running Locally

### 1. Environment Configuration

Copy the example environment file and adjust your MySQL credentials as needed:

```bash
cp .env.example .env
```

### 2. Import the MySQL Database

```bash
mysql -u root -p -e "CREATE DATABASE alipurduar_heritage CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p alipurduar_heritage < database/schema.sql
```

### 3. Start the Server

<details> <summary><b>Option 1: PHP Built-in Server (Recommended for local dev)</b></summary>

```bash
php -S localhost:8000 -t public
```

Open `http://localhost:8000` in your browser.

</details>

<details> <summary><b>Option 2: XAMPP / Apache</b></summary>

Place the project inside `htdocs/` and visit: `http://localhost/Alipurduar-Heritage-Society-Structured/`

The root `.htaccess` automatically routes traffic into `public/` and protects internal directories.

</details>

<details> <summary><b>Option 3: Legacy Node.js Runner (without PHP/XAMPP)</b></summary>

```bash
node legacy/node-runner/server.js
```

Note: `server.js` expects `index.php`, `data/`, and `uploads/` relative to its directory if run directly.

</details>

### 4. Folder Permissions (Linux / cPanel)

Ensure the following directories are writable by the web server:

```bash
chmod -R 755 public/uploads public/data storage
```

---

## 🛠️ Troubleshooting

### Pictures Not Displaying

* **PHP Built-in Server**: Always start the server with `-t public`. Running `php -S localhost:8000` from the root directory ignores `.htaccess` and breaks relative asset paths (`assets/logo.jpg`, `uploads/...`).

  ```bash
  php -S localhost:8000 -t public
  ```
* **XAMPP / Apache Subfolder**: Ensure `mod_rewrite` is enabled so the root `.htaccess` forwards requests into `public/`. If error page logos break in a subfolder, change `/assets/logo.jpg` to `assets/logo.jpg` in `public/error.php`.
* **Wikimedia Commons Gallery Photos**: Hero and gallery images load externally from `commons.wikimedia.org`. If you are offline, behind a restricted network, or rate-limited by Wikimedia, those photos will not display.
* **Uploaded Media Permissions**: On Linux/cPanel hosting, ensure `public/uploads/` has permission `755` and the image files inside it have `644`.
* **GitHub README Screenshots**: All README image links now point to `public/assets/...` so they render properly on GitHub.

---

## 💾 Database & Backup

* **MySQL Schema**: Ready-to-import schema and seed dump located at `database/schema.sql`.
* **PDO Connection**: Configured via `config/database.php` and managed by `app/Config/Database.php`.
* **JSON Fallback Store**: Active runtime JSON data lives in `public/data/site_data.json` (protected by `.htaccess` and `index.php`), with a master copy stored in `storage/data/`.
* **Error Handling**: Custom `404`, `500`, and `503` error pages are handled by `public/error.php` and `.htaccess`.
