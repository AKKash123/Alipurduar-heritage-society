<div align="center">

<img src="assets/logo.jpg" alt="Alipurduar Heritage Society Logo" width="150" style="border-radius: 50%;" />

# Alipurduar Heritage Society – Digital Museum

*Preserving the Past, Inspiring the Future*

[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](index.php)
[![Node.js](https://img.shields.io/badge/Node.js-Standalone%20Runner-339933?style=for-the-badge&logo=nodedotjs&logoColor=white)](server.js)
[![Languages](https://img.shields.io/badge/Languages-English%20%7C%20বাংলা%20%7C%20हिन्दी-e5a73b?style=for-the-badge)](#key-features)
[![Database](https://img.shields.io/badge/Backup-JSON%20%2B%20SQL%20%2B%20CSV-144336?style=for-the-badge)](sql/database.sql)
[![Responsive](https://img.shields.io/badge/Mobile-100%25%20Responsive-0d2d24?style=for-the-badge)](#screenshots)

**A multilingual digital museum, heritage map, and CMS platform for the Alipurduar & Dooars region.**

[Features](#-key-features) • [Screenshots](#-screenshots) • [Admin Panel](#-admin-panel) • [Quick Start](#-running-locally) • [Database & Backup](#-database--backup)

</div>

---

## 📸 Screenshots

| Desktop View (Hero & Navigation) | Mobile View (Responsive) |
| :---: | :---: |
| <img src="assets/screenshots/home-desktop.png" alt="Desktop Home View" width="520" /> | <img src="assets/screenshots/mobile-view.png" alt="Mobile Responsive View" width="210" /> |

<div align="center">

### Admin Control Center (`#admin`)
<img src="assets/screenshots/admin-panel.png" alt="Admin Panel Login & Control Center" width="680" />

</div>

---

## ✨ Key Features

- **🌐 Trilingual Interface**: Instant switching between **English**, **বাংলা (Bengali)**, and **हिन्दी (Hindi)**.
- **🛡️ Automated Anti-Piracy Watermark**: Low-opacity, small line-by-line **AHS Logo + Photographer Name** watermark overlay across all photos, automatic Canvas watermark stamping on uploads, plus right-click and drag protection.
- **🎞️ All-Format Media Uploads**: Supports photos (`.jpg`, `.png`, `.webp`, `.gif`, `.bmp`, `.svg`, `.avif`), videos (`.mp4`, `.webm`, `.ogg`, `.mov`, `.m4v`, `.avi`, `.mkv`), and `.pdf` documents.
- **▶️ 1-Tap Automated Slideshow**: Full-screen gallery slideshow with progress bar, play/pause, touch swipe, and keyboard shortcuts.
- **📢 Notice Board (`#notices`)**: Pinned and categorized announcements with picture/video upload support.
- **✍️ Blog Section (`#blogs`)**: Create, edit, and publish heritage blog posts with cover media.
- **👥 Patrons & Members (`#members`)**: Grouped directory for **Chief Patron**, **Distinguished Members**, and **Society Members** with designations and bios.
- **🤝 MOU / Agreements (`#mou`)**: Institutional partnerships with status badges and document/image previews.
- **📚 Publications (`#pubs`)**: External online publication links (no upload) + audio-narrated archival articles.
- **🧩 Custom Section Builder**: Create, edit, show/hide, and delete custom sections directly from the Admin Panel.
- **🕰️ 4 Chronology Styles**: Switch between *Classic Vertical*, *Alternating Editorial (Zig-Zag)*, *Horizontal Exhibition*, and *Archival Grid*.
- **🏛️ Official Heritage Portals**: Direct footer links to [Directorate of Archaeology & Museums, WB](https://icad.wb.gov.in/directorates/archaeology.php) and [West Bengal Heritage Commission](https://wbhc.in/).

---

## ⚙️ Admin Panel

<details>
<summary><b>Click to expand Admin Panel access & capabilities</b></summary>

### Accessing the Admin Panel
The Admin Panel is kept out of the public header for a clean interface. Open it via:
1. Clicking **⚙ Open Admin Panel** in the footer.
2. Appending `#admin` to the URL (e.g., `http://127.0.0.1:8000/#admin`).
3. Pressing **`Ctrl + Shift + A`**.

- **Default Password**: `admin2026` *(Update it immediately under **Overview & Settings → Update Admin Password**).*

### Admin Tabs
- **Overview & Settings**: Edit brand title, taglines, About Us (EN/BN/HI), contact info, theme, watermark toggle, and default photographer name.
- **Custom Sections**: Create, edit, toggle visibility, and delete custom sections.
- **Patrons & Members**: Add/edit/delete Chief Patron, Distinguished Members, and Society Members.
- **Blogs**: Create/edit/delete blog posts with cover photos/videos.
- **Notices**: Publish/edit/pin/delete notices with picture uploads.
- **MOU / Agreements**: Manage institutional MOUs and upload documents/photos.
- **Publications (Links)**: Manage external online article/journal links.
- **Gallery & Media**: Insert/edit/hide/delete photos & videos with automatic watermarking.
- **Chronology & Style**: Switch timeline styles and manage historical milestones.
- **Reviews & Inquiries**: Approve, hide, feature, or delete visitor reviews and contact messages.
- **Database & Backup**: Export `.json`, `.sql`, and `.csv` backups or restore from `.json`.

</details>

---

## 🚀 Running Locally

<details>
<summary><b>Option 1: Run without XAMPP (Node.js)</b></summary>

```bash
node server.js
```
Open `http://127.0.0.1:8000` in your browser.

</details>

<details>
<summary><b>Option 2: Run with PHP / Apache / XAMPP</b></summary>

```bash
php -S 127.0.0.1:8000
```
Open `http://127.0.0.1:8000` in your browser. Ensure `data/` and `uploads/` are writable by the web server.

</details>

---

## 💾 Database & Backup

- Persistent JSON database stored in `data/site_data.json` (protected via `.htaccess` and `data/index.php`).
- Ready-to-import SQL schema & seed file available at `sql/database.sql`.
- Custom `404`, `500`, and `503` error pages handled via `error.php` and `.htaccess`.
