# Alipurduar Heritage Society – Digital Museum

A responsive, multilingual (English, বাংলা, हिन्दी) single-file digital museum and heritage archive for the Alipurduar & Dooars region, featuring an interactive Leaflet map, selectable chronology layouts, visitor reviews, Web Speech audio narration, and a built-in Admin Panel.

## Key Features

- **Trilingual Support**: Instant switching between **English**, **বাংলা (Bengali)**, and **हिन्दी (Hindi)**.
- **Interactive Heritage Map**: Powered by Leaflet with Street, Terrain, and Satellite layers, category filters, and clickable landmark pins.
- **Digital Museum & Audio Reader**: Browse photographs, documents, heritage sites, oral histories, and articles with built-in text-to-speech (`Listen`, `Pause`, `Speed`, `Voice`, and full-bulletin playback).
- **4 Chronology Display Styles**: Switchable from the Admin Panel between *Classic Vertical*, *Alternating Editorial (Zig-Zag)*, *Horizontal Exhibition*, and *Archival Grid*.
- **Gallery with Search & Filters**: Filter by *Heritage*, *Nature*, or *Culture*, search by keyword, or upload custom images.
- **Visitor Reviews & Contact Inquiries**: Visitors can submit reviews (queued for admin approval) and contact messages.
- **Light / Dark / System Theme**: Adaptive theme toggle in the header.
- **Mobile-First Responsive Design**: Optimized for all screen sizes (`280px` ultra-narrow phones, standard smartphones, landscape viewports, tablets, and desktops).

## Accessing the Admin Panel

The Admin Panel is intentionally kept out of the main header for a clean public interface. Open it using any of the following methods:
1. Click **⚙ Open Admin Panel** in the website footer.
2. Append `#admin` to the page URL (e.g., `index.html#admin`).
3. Press **`Ctrl + Shift + A`** on your keyboard.

### Default Credentials & Security
- **Default Password**: `admin2026`
- **Important**: After your first login, go to **Overview & Settings → Update Admin Password** to set a private password.

## Admin Panel Capabilities

- **Overview & Settings**: View live archive statistics; edit brand title, taglines, About Us text, contact details, footer motto, and default theme; update the admin password; or reset to factory defaults.
- **Reviews & Inquiries**: Approve, hide, feature, delete, or add official reviews; read and manage visitor contact form submissions.
- **Gallery & Places**: Add new items via Wikimedia Commons filename, direct image URL, or local image upload (auto-compressed); toggle visibility in the Gallery or Hero Carousel; delete items.
- **Chronology & Style**: Switch between the 4 chronology layouts and add, reorder (`↑`/`↓`), or delete historical milestones.
- **News, Articles & Sections**: Toggle visibility of page sections and publish or remove News & Articles.
- **Backup & Download**:
  - **Download JSON Backup (`.json`)**: Full backup of all content, reviews, and settings.
  - **Download Updated Standalone HTML (`.html`)**: Exports a self-contained HTML file with all your edits permanently baked in for immediate hosting/deployment.
  - **Export CSV (`.csv`)**: Download Reviews or Contact Inquiries as spreadsheets.
  - **Restore from JSON Backup**: Upload a `.json` backup file to restore the site state.

## Usage

Open `index.html` directly in any modern browser, or serve the folder with any static web server (e.g., GitHub Pages, Netlify, or `python -m http.server`).
