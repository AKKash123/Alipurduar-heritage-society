# Alipurduar Heritage Society – Digital Museum

A responsive, multilingual (English, বাংলা, हिन्दी) PHP & Node.js digital museum and heritage archive for the Alipurduar & Dooars region, featuring an interactive Leaflet map, selectable chronology layouts, anti-piracy watermarks, visitor reviews, notices, blogs, patrons & members, MOUs, and a full Admin Panel.

## Project Structure

- `index.php` — Main website, public sections, automated slideshow, and Admin Panel UI
- `config.php` — Server-side configuration, default data, and JSON database helpers
- `api.php` — REST endpoint for admin auth, CMS CRUD, all-format media uploads, and backups
- `error.php` & `.htaccess` — Custom `404`, `500`, and `503` error pages and directory security rules
- `server.js` — Zero-dependency standalone Node.js runner (runs locally without XAMPP/PHP)
- `assets/logo.jpg` — Official Alipurduar Heritage Society circular emblem
- `data/site_data.json` — Persistent JSON database (protected from direct HTTP access)
- `sql/database.sql` — Ready-to-import SQL schema & seed backup (`ahs_database` + normalized tables)
- `uploads/` — Directory for uploaded photos, videos, and MOU documents

## Key Features

- **Trilingual Support**: Instant switching between **English**, **বাংলা (Bengali)**, and **हिन्दी (Hindi)**.
- **Automated Anti-Piracy Watermark**: Low-opacity, small line-by-line **AHS Logo + Photographer Name** watermark overlay across all photos, plus automatic Canvas watermark stamping on uploaded images and right-click/drag protection.
- **All-Format Media Uploading**: Upload photos (`.jpg`, `.png`, `.webp`, `.gif`, `.bmp`, `.svg`, `.avif`), videos (`.mp4`, `.webm`, `.ogg`, `.mov`, `.m4v`, `.avi`, `.mkv`), and `.pdf` documents.
- **1-Tap Automated Slideshow**: Full-screen automated gallery slideshow with progress bar, play/pause, swipe, and keyboard controls.
- **Notice Board (`#notices`)**: Pinned & categorized announcements with optional picture/video uploads.
- **Blog Section (`#blogs`)**: Publish, edit, and read heritage blog posts with cover media.
- **Patrons & Members (`#members`)**: Directory grouped by **Chief Patron**, **Distinguished Members**, and **Society Members** with designations and bios.
- **MOU / Agreements (`#mou`)**: Institutional partnerships and agreements with status badges and document/image previews.
- **Publications (`#pubs`)**: External online publication links (no file uploads) plus archival audio-enabled articles.
- **Custom Section Builder**: Create, edit, show/hide, and delete new page sections directly from the Admin Panel.
- **Chronology Styles**: Switch between *Classic Vertical*, *Alternating Editorial (Zig-Zag)*, *Horizontal Exhibition*, and *Archival Grid*.
- **Visitor Reviews & Contact Inquiries**: Moderated reviews and contact form submissions stored on the server.
- **Official Heritage Links**: Direct links in the footer to the [Directorate of Archaeology & Museums, WB](https://icad.wb.gov.in/directorates/archaeology.php) and [West Bengal Heritage Commission](https://wbhc.in/).

## Accessing the Admin Panel

1. Click **⚙ Open Admin Panel** in the footer.
2. Or append `#admin` to the URL (`index.php#admin`).
3. Or press **`Ctrl + Shift + A`**.

- **Default Password**: `admin2026` (change it immediately under **Overview & Settings → Update Admin Password**).

## Database & Backup Options

From **Admin Panel → Database & Backup**:
- **Download Database JSON (`.json`)**
- **Download SQL Database Dump (`.sql`)** (also stored in `sql/database.sql`)
- **Export Reviews / Contacts (`.csv`)**
- **Restore Database from JSON Backup**

## Running Locally

### Option 1: Without XAMPP (Node.js)
```bash
node server.js
```
Open `http://127.0.0.1:8000`.

### Option 2: With PHP / Apache / XAMPP
```bash
php -S 127.0.0.1:8000
```
Open `http://127.0.0.1:8000`. Ensure `data/` and `uploads/` are writable by the web server.
