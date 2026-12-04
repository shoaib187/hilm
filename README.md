# HILM Institute — Moodle LMS Project

This folder contains the **pure, production-ready Moodle 4.5+ LTS implementation** of the HILM Learning Management System, migrated from the Next.js prototype and aligned with `HILM_LMS_Project_Specification.md`.

## Project Structure

```text
Project/
├── docker-compose.yml              # One-command Moodle 4.5 + PostgreSQL 16 stack
├── config.php.example              # Production PostgreSQL Moodle configuration template
├── scripts/
│   ├── install-plugins.ps1         # Automated Docker launch OR copy into XAMPP/existing Moodle
│   └── seed-hilm-demo.php          # Moodle CLI seeder (activates theme_hilm + sample courses)
├── theme/
│   └── hilm/                       # Custom Moodle Boost child theme (Royal Navy, Antique Gold, Ivory, RTL)
│       ├── config.php, lib.php, settings.php, version.php
│       ├── classes/output/core_renderer.php
│       ├── layout/                 # frontpage.php, login.php, drawers.php
│       ├── scss/                   # pre.scss (Bootstrap 5 tokens) & post.scss (HILM editorial & dashboards)
│       ├── templates/              # frontpage, navbar, footer, login Mustache templates
│       ├── lang/                   # English (en), Urdu RTL (ur), French (fr), Arabic RTL (ar)
│       ├── amd/src/hilm_ui.js      # Scroll-aware glassmorphic header & UI interactions
│       └── pix/                    # Official HILM crest, Al-Masjid an-Nabawi hero, dusk mosque CTA
└── local/
    ├── hilm_batches/               # Batch-Based Learning, Payment→Verify→Batch Activation, Lecture Release, Audit Log
    ├── hilm_parent/                # Admin-Approved Parent↔Student Links, Progress/Marks, Isolated Parent-Teacher Q&A
    ├── hilm_donations/             # Public No-Login Donations (Sponsor Student, Zakat, Sadaqah, General) + Receipts
    └── hilm_ai/                    # Permission-Aware Read-Only AI Chatbot Moodle Web Service & Widget
```

## Quick Start (Docker — Recommended)

1. Install **Docker Desktop** on Windows/macOS/Linux.
2. Open PowerShell in `D:\Hilm Project\Project` and run:
   ```powershell
   .\scripts\install-plugins.ps1
   ```
3. Open **http://localhost:8080** in your browser.
   - Admin login: `admin` / `HilmAdmin@2026!`

## Deploying into an Existing Moodle 4.5+ Server (cPanel / VPS / XAMPP)

1. Copy `theme/hilm` into `<moodle>/theme/hilm`.
2. Copy all four folders in `local/` into `<moodle>/local/`.
3. Log in as Site Administrator and visit **Site Administration → Notifications** to create the XMLDB tables.
4. Go to **Site Administration → Appearance → Themes → Theme selector** and select **Hilm Institute**.
5. Install the three recommended official Moodle directory plugins for full live-class & certificate support:
   - `mod_zoom` (Zoom Meeting SDK Live Classes)
   - `mod_attendance` (Live-Session Attendance Tracking)
   - `mod_customcert` (Verifiable Branded Certificates)
