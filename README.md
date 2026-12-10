# Lectura — University Course Material Hub

[![Live Demo](https://img.shields.io/badge/demo-lectura.alwaysdata.net-success?style=for-the-badge&logo=googlechrome&logoColor=white)](https://lectura.alwaysdata.net)
[![PHP Version](https://img.shields.io/badge/PHP-%3E%3D%208.1-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-%3E%3D%205.7-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg?style=for-the-badge)](LICENSE)

> **🌐 Live Demo:** [https://lectura.alwaysdata.net](https://lectura.alwaysdata.net)

**Lectura** is a lightweight, secure, invite-only course-material hub tailored for university cohorts, academic departments, and study groups. It provides a centralized space to share lectures, assignments, summaries, past exams, and announcements — organized into core **Theory** materials with an optional **Practice** track per course — with full support for bilingual Arabic (RTL) and English (LTR) interfaces, light and dark themes, and real-time live content updates without page reloads.

Built with **PHP 8.1+**, **PDO/MySQL**, **Bootstrap 5.3**, and vanilla JavaScript, Lectura requires **no frontend build steps** or node dependencies to run. All uploaded files reside securely outside the public web root and are streamed through access-controlled endpoints.

> 📖 **النسخة العربية:** [دليل Lectura بالعربية](README.ar.md)

---

## Table of Contents

- [Live Demo](#-live-demo)
- [Key Features](#key-features)
- [Role-Based Access Control (RBAC)](#role-based-access-control-rbac)
- [Theory & Practice Course Tracks](#-theory--practice-course-tracks)
- [Architecture & Tech Stack](#architecture--tech-stack)
- [Project Directory Structure](#project-directory-structure)
- [Getting Started (Local Development)](#getting-started-local-development)
  - [Prerequisites](#prerequisites)
  - [Installation Steps](#installation-steps)
  - [Initial Admin Account](#initial-admin-account)
  - [Upgrading an Existing Installation](#upgrading-an-existing-installation)
- [Production Deployment (alwaysdata)](#production-deployment-alwaysdata)
- [Configuration Reference](#configuration-reference)
- [Security Model](#security-model)
- [Troubleshooting & FAQ](#troubleshooting--faq)
- [License](#license)

---

## 🌐 Live Demo

Visit the active deployment here:  
👉 **[https://lectura.alwaysdata.net](https://lectura.alwaysdata.net)**

---

## Key Features

- **🔐 Invite-Only Onboarding & Authentication:** Single-use, cryptographically secure invite tokens valid for 7 days. Automatic brute-force lockout locks accounts for 10 minutes after 5 consecutive failed attempts per email + IP.
- **👥 Multi-Role Authorization:** Four distinct roles (Admin, Lecturer, Assistant, Student) with strict server-side validation.
- **📁 Secure File Management:** Upload support for PDF, Microsoft Office (Word, PowerPoint, Excel), images (JPEG, PNG), and ZIP archives up to 10 MB. In-browser preview for PDFs and images; forced download attachment for documents and archives.
- **🧭 Optional Theory & Practice Tracks:** Admins can mark a course as having a practical component. Those courses show a Theory / Practice chooser; all other courses open Theory directly. Every material belongs to one track, staff choose the track on upload/edit, and the selected view is preserved across search, filters, item pages, and live updates.
- **⚡ Live Content Refresh:** Automated periodic background polling (`public/api/live.php`) updates open views (Home, Course, Item, Archive) on the fly without refreshing the page or clearing the user's active search filters.
- **📢 Pinned Announcements & Deadlines:** Prominent broadcast banners for critical notices with countdown timers on pending assignment deadlines.
- **💬 WhatsApp Group Sharing:** Built-in cohort sharing workflow for authorized staff. One-click copy of formatted course/announcement updates and direct redirection to the cohort's official WhatsApp group.
- **📧 Notification Delivery:** Asynchronous, best-effort email dispatch using PHPMailer / SMTP for new materials and announcements to opted-in cohort members.
- **🎨 Modern Responsive UI & Themes:** Fully responsive from 320px mobile devices to 4K displays. Instant toggling between Light, Dark, and System Auto modes.
- **🌍 Bilingual RTL / LTR Support:** Native Arabic interface (RTL) using self-hosted **IBM Plex Sans Arabic** alongside a full English interface (LTR) using **Inter**.

---

## Role-Based Access Control (RBAC)

Lectura enforces strict, server-side access controls on every action:

| Capability | Admin | Lecturer | Assistant | Student |
|---|:---:|:---:|:---:|:---:|
| **Manage Users & Role Assignment** | ✅ | ❌ | ❌ | ❌ |
| **Generate & Revoke Invitations** | ✅ | ❌ | ❌ | ❌ |
| **Manage Academic Terms & Courses** | ✅ | ❌ | ❌ | ❌ |
| **Assign Lecturers per Course Track** | ✅ | ❌ | ❌ | ❌ |
| **Configure WhatsApp Group Sharing** | ✅ | ❌ | ❌ | ❌ |
| **Upload Materials to Any Course** | ✅ | ❌ | ✅ | ❌ |
| **Upload Materials to Assigned Course Tracks** | ✅ | ✅ | ✅ | ❌ |
| **Choose Track When Uploading / Editing** | ✅ | ✅ | ✅ | ❌ |
| **View Theory & Practice Tracks** | ✅ | ✅ | ✅ | ✅ |
| **Create & Manage All Announcements** | ✅ | ❌ | ❌ | ❌ |
| **Create & Manage Own Announcements** | ✅ | ✅ | ❌ | ❌ |
| **Share Updates to WhatsApp Group** | ✅ | ✅ | ✅ | ❌ |
| **View & Download Materials & Notices** | ✅ | ✅ | ✅ | ✅ |

*Note: All content views require authentication. Guest access is limited strictly to `login.php`, `register.php`, and first-time `setup.php`.*

---

## 🧭 Theory & Practice Course Tracks

Theory is the default for every course. A course can optionally include a practical component, controlled by the **Has practical component** switch when an admin creates or edits a course.

- **Theory** — lectures, summaries, theoretical assignments, and written exams.
- **Practice** — labs, exercises, reports, practical assignments, and hands-on material.

How it works:

1. **Courses without a practical component** open directly on Theory. Their page has no Theory / Practice chooser, no track switch, and no track badges.
2. **Courses with a practical component** show a Theory / Practice chooser with a live count for each track. Materials are not listed until a track is selected.
3. Select a track: `course.php?id=COURSE_ID&track=theory` or `course.php?id=COURSE_ID&track=practice`.
4. The track switch remains visible on practical courses, so users can move between Theory and Practice without returning home.
5. Staff (`admin`, `lecturer`, `assistant`) choose a track when uploading or editing an item. Students can view and download materials but cannot upload.
6. **Lecturers are assigned separately per track.** A lecturer assigned to Theory can upload and manage only Theory materials; a lecturer assigned to Practice can manage only Practice materials. Admins and assistants can upload to both tracks when the course has a practical component.
7. Search, type filters, item detail backlinks, email notifications, and WhatsApp share text all include or preserve the selected track. Track labels and share/email track lines appear only for practical courses. Live refresh reloads the current URL, so the active track is not lost.
8. Invalid or missing track values safely fall back to the chooser on practical courses and to Theory on non-practical courses.
9. Disabling the practical component hides Practice materials and attachments from listings and direct links without deleting them. Re-enabling it restores access. Practice lecturer assignments are cleared when the switch is saved off, so reassign them after re-enabling.

On an existing installation, all courses start without a practical component and all older materials are assigned to **Theory** by the additive migration defaults. Staff can move any item to Practice from **Edit item** after enabling the practical component for that course.

---

## Architecture & Tech Stack

- **Backend:** PHP 8.1+ (strict typing, PDO prepared statements).
- **Database:** MySQL 5.7+ or MariaDB 10.3+ (`utf8mb4_unicode_ci` charset, UTC timestamps).
- **Frontend:** HTML5, Vanilla JavaScript (ES6+), Bootstrap 5.3, Bootstrap Icons.
- **Typography:** Self-hosted *IBM Plex Sans Arabic* (SIL Open Font License) and *Inter* (OFL).
- **Mail Services:** PHPMailer 6.9+ with SMTP integration or native PHP `mail()` fallback.
- **Security:** CSRF token verification on state-changing requests, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, and strict Content Security Policy (CSP).

---

## Project Directory Structure

```text
Lectura/
├── config/
│   ├── .htaccess              # Prohibits direct HTTP access
│   ├── config.example.php     # Configuration template
│   └── config.php             # Local / Production config (ignored by git)
├── database/
│   ├── .htaccess
│   ├── schema.sql             # Full database schema definition
│   ├── seed.sql               # Initial administrator seed
│   ├── migration_lecturer_group.sql # Additive migration for lecturer roles & sharing
│   ├── migration_course_tracks.sql  # Additive migration for Theory / Practice tracks
│   └── migration_course_practical.sql # Additive migration for optional practical courses & per-track lecturers
├── lang/
│   ├── .htaccess
│   ├── ar.php                 # Arabic locale dictionary
│   └── en.php                 # English locale dictionary
├── public/                    # Web Document Root
│   ├── .htaccess              # URL routing, security headers, protected paths
│   ├── index.php              # Home dashboard & recent material feed
│   ├── login.php              # Authentication gateway
│   ├── logout.php             # Session teardown
│   ├── register.php           # Token-based onboarding
│   ├── setup.php              # Initial administrator setup wizard (self-disabling)
│   ├── download.php           # Secure file streaming handler
│   ├── course.php             # Course view, track chooser, filters, and material listings
│   ├── item.php               # Detailed file view & inline previewer
│   ├── archive.php            # Past academic terms archive
│   ├── settings.php           # User profile, theme, language & password settings
│   ├── error.php              # Styled HTTP error responses (403, 404, 500)
│   ├── admin/                 # Management controllers (Admin & Staff)
│   │   ├── index.php          # Admin metrics overview
│   │   ├── terms.php          # Term management
│   │   ├── courses.php        # Course management & lecturer assignments
│   │   ├── upload.php         # Material upload form
│   │   ├── edit_item.php      # Material editor
│   │   ├── announcements.php  # Announcement management
│   │   ├── users.php          # User directory & role editor
│   │   ├── invites.php        # Invite generator
│   │   └── sharing.php        # Cohort WhatsApp group link configuration
│   ├── api/
│   │   └── live.php           # Lightweight JSON heartbeat for live updates
│   └── assets/                # Public assets
│       ├── css/lectura.css    # Custom CSS & theme tokens
│       ├── js/                # Application scripts (app, countdown, live, share, course form)
│       ├── fonts/             # Self-hosted WOFF2 font bundles
│       └── img/               # Brand assets & favicons
├── src/                       # Core Application Logic
│   ├── .htaccess              # Block direct web access
│   ├── bootstrap.php          # Request initialization, sessions & security headers
│   ├── db.php                 # PDO singleton & database helpers
│   ├── auth.php               # User authentication, hashing & permission checks
│   ├── csrf.php               # Anti-CSRF token lifecycle
│   ├── helpers.php            # HTML escaping, date formatters & utilities
│   ├── i18n.php               # Localization & text-direction negotiation
│   ├── upload.php             # MIME verification, storage & upload management
│   ├── notify.php             # Event notifications & notification dispatch
│   ├── mailer.php             # SMTP delivery & email notification templates
│   ├── live.php               # Content versioning logic
│   ├── settings.php           # Database-backed configuration store
│   └── layout/                # View layouts, navigation, and reusable partials
├── storage/                   # Private Storage (Outside Public Root)
│   ├── .htaccess              # Direct access denied
│   ├── uploads/               # Obfuscated physical uploaded files
│   └── logs/                  # System error & audit logs
├── composer.json              # Dependency manifests
├── composer.lock
├── README.md                  # English documentation
└── README.ar.md               # Arabic documentation
```

> ⚠️ **Important:** The web server document root must point to `public/`, **not** the project root. This ensures `config/`, `src/`, `storage/`, and dependencies remain inaccessible via direct URL.

---

## Getting Started (Local Development)

### Prerequisites

- **PHP 8.1 or higher** (extensions: `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`, `json`, `session`, optional: `intl`)
- **MySQL 5.7+** or **MariaDB 10.3+**
- **Composer 2.x**
- **Apache** (with `mod_rewrite` and `mod_headers`) or **Nginx**

### Installation Steps

1. **Clone the Repository:**
   ```bash
   git clone https://github.com/alaamohmeed/Lectura.git
   cd Lectura
   ```

2. **Install Composer Dependencies:**
   ```bash
   composer install
   ```

3. **Configure Environment:**
   Copy the sample configuration file:
   ```bash
   cp config/config.example.php config/config.php
   ```
   Open `config/config.php` and adjust your local settings:
   ```php
   'app' => [
       'base_url' => 'http://localhost/Lectura/public',
       'name' => 'Lectura',
       'default_lang' => 'ar',
       'timezone' => 'UTC',
       'debug' => true,
       'setup_secret' => 'local-development-secret-123',
   ],
   'db' => [
       'host' => 'localhost',
       'name' => 'lectura',
       'user' => 'root',
       'pass' => '',
       'charset' => 'utf8mb4',
   ],
   'mail' => [
       'use_smtp' => false,
   ],
   'session' => [
       'cookie_secure' => false, // false for HTTP local testing
   ],
   ```

4. **Initialize Database:**
   Create the database in MySQL:
   ```sql
   CREATE DATABASE lectura CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   Import the schema for a **fresh, empty database only**:
   ```bash
   # On Windows (cmd.exe):
   cmd /c "mysql -u root -p --default-character-set=utf8mb4 lectura < database/schema.sql"

   # On Linux / macOS:
   mysql -u root -p --default-character-set=utf8mb4 lectura < database/schema.sql
   ```

   > ⚠️ **Never import `schema.sql` over an existing Lectura database.** It drops and recreates tables, which would erase users, courses, materials, files, and announcements. Use the additive migration below for upgrades.

5. **Set Directory Permissions:**
   Ensure `storage/uploads` and `storage/logs` are writable:
   ```bash
   chmod -R 775 storage/uploads storage/logs
   ```

6. **Serve the Application:**
   - **XAMPP / WampServer:** Place the folder inside `htdocs` and visit `http://localhost/Lectura/public/`.
   - **PHP Built-in Server (quick test):**
     ```bash
     php -S localhost:8000 -t public
     ```
     *(Then set `'base_url' => 'http://localhost:8000'` in `config/config.php`)*.

---

### Initial Admin Account

You can initialize your administrator account in one of two ways:

#### Option A: Import Seed File
```bash
cmd /c "mysql -u root -p --default-character-set=utf8mb4 lectura < database/seed.sql"
```
- **Email:** `alaa.m.swidi@gmail.com`
- **Temporary Password:** `Alaa@2026!`  
*(Make sure to change the password immediately under **Settings → Change Password**)*.

#### Option B: Web Setup Wizard
1. Navigate to `http://localhost/Lectura/public/setup.php`.
2. Enter the `setup_secret` specified in your `config/config.php`.
3. Provide your administrator name, email, and strong password.
4. Once completed, `setup.php` automatically disables itself.

---

### Upgrading an Existing Installation

Database upgrades are **additive**. Back up first, then run only the migration files that have not been applied yet. Existing users, terms, courses, invites, materials, files, and announcements are preserved.

1. **Back up the database:**
   ```bash
   # Windows (cmd.exe):
   cmd /c "mysqldump -u root -p --default-character-set=utf8mb4 lectura > storage\backups\lectura_before_upgrade.sql"

   # Linux / macOS:
   mysqldump -u root -p --default-character-set=utf8mb4 lectura > storage/backups/lectura_before_upgrade.sql
   ```

2. **Apply pending migrations in order** (skip any already applied):
   ```bash
   # Lecturer roles, course assignments, and WhatsApp sharing settings
   cmd /c "mysql -u root -p --default-character-set=utf8mb4 lectura < database/migration_lecturer_group.sql"

   # Theory / Practice material tracks
   cmd /c "mysql -u root -p --default-character-set=utf8mb4 lectura < database/migration_course_tracks.sql"

   # Optional practical component and per-track lecturer assignments
   cmd /c "mysql -u root -p --default-character-set=utf8mb4 lectura < database/migration_course_practical.sql"
   ```
   On Linux / macOS, replace `cmd /c "..."` with the same command without `cmd /c`.

3. **Verify the upgrade:**
   ```sql
   SHOW COLUMNS FROM items LIKE 'track';
   SHOW COLUMNS FROM courses LIKE 'has_practical';
   SHOW COLUMNS FROM course_lecturers;
   SELECT track, COUNT(*) FROM items GROUP BY track;
   SELECT has_practical, COUNT(*) FROM courses GROUP BY has_practical;
   ```
   Existing materials default to `theory`. Existing courses default to `has_practical = 0`, and existing lecturer assignments default to the `theory` track. After upgrading, enable **Has practical component** on the relevant courses, then assign each lecturer to Theory and/or Practice.

4. **Deploy the updated code and clear browser caches if needed.** The migrations bump `content_version`, so open pages refresh their material lists automatically.

> 🛑 Do not import `database/schema.sql` during an upgrade. It is intended for fresh installations only.

---

## Production Deployment (alwaysdata)

Lectura is optimized for production hosting on platforms like **alwaysdata**:

1. **Web Site Configuration:**
   - In alwaysdata Admin, go to **Web → Sites**.
   - Set **Type** to `PHP`.
   - Set **Document Root** to: `~/www/Lectura/public` *(or your custom path)*.
   - Select **PHP version 8.1** or newer.
   - Force **HTTPS / SSL** (Let's Encrypt certificates are provided free).
   - In PHP settings, set `upload_max_filesize = 12M` and `post_max_size = 15M` to comfortably accommodate the 10 MB upload allowance.

2. **Database Provisioning:**
   - Go to **Databases → MySQL → Add a database**.
   - Create your database (e.g., `lectura_db`).
   - **Fresh installation:** export a backup first, then import `database/schema.sql` (and `database/seed.sql` if desired) via phpMyAdmin or SSH CLI:
     ```bash
     mysql -h mysql-YOURACCOUNT.alwaysdata.net -u USER -p DATABASE < database/schema.sql
     ```
   - **Existing installation:** do **not** import `schema.sql`. Export a full backup from phpMyAdmin or `mysqldump`, then run `database/migration_course_tracks.sql` and `database/migration_course_practical.sql` (plus any other pending additive migration) using phpMyAdmin’s **Import** tab or the SSH command form above.

3. **Deploy Code & Configuration:**
   - Clone or upload the repository to your home folder.
   - Run `composer install --no-dev --optimize-autoloader`.
   - Copy `config/config.example.php` to `config/config.php`.
   - Set `'debug' => false` and `'cookie_secure' => true`.
   - Set `'base_url' => 'https://lectura.alwaysdata.net'` (without trailing slash).
   - Configure your alwaysdata SMTP mailbox credentials for reliable email delivery.

4. **Verify Storage Permissions:**
   ```bash
   chmod 755 storage storage/uploads storage/logs
   ```

---

## Configuration Reference

Key directives available in `config/config.php`:

| Key | Default | Description |
|---|---|---|
| `app.base_url` | `https://lectura.alwaysdata.net` | Canonical URL without trailing slash. Used for invite links and emails. |
| `app.name` | `Lectura` | Application name displayed across titles, navigation, and notification footers. |
| `app.default_lang` | `ar` | Default language for unauthenticated guests (`ar` or `en`). |
| `app.timezone` | `UTC` | Target timezone for user-facing date formats and deadline inputs. |
| `app.debug` | `false` | Enable verbose error traces (leave `false` in production). |
| `app.setup_secret` | *(random string)* | One-time secret key required to access `public/setup.php`. |
| `db.host` / `db.name` | — | MySQL / MariaDB host and database name. |
| `db.user` / `db.pass` | — | Database connection credentials. |
| `db.charset` | `utf8mb4` | Connection encoding. |
| `mail.use_smtp` | `false` | Enable SMTP delivery via PHPMailer; falls back to `mail()` when false. |
| `mail.host` / `mail.port` | `587` | SMTP server connection host and port. |
| `upload.path` | `../storage/uploads` | Absolute or relative path to private file storage directory. |
| `upload.max_size` | `10485760` (10 MB) | Maximum permitted file size in bytes. |
| `upload.allowed_types` | `[pdf, doc, docx, ...]` | Whitelist of verified MIME types. |
| `invite.token_length` | `32` | Cryptographic entropy for tokens (64 hex characters). |
| `invite.expiry_days` | `7` | Duration before an unredeemed invite link expires. |
| `auth.max_failed_attempts`| `5` | Maximum failed login attempts allowed before lockout. |
| `auth.lockout_minutes` | `10` | Temporary lockout duration in minutes. |
| `session.cookie_secure` | `true` | Restricts cookies to HTTPS connections (set `false` on HTTP localhost). |
| `session.cookie_httponly`| `true` | Prevents client-side scripts from reading session cookies. |
| `session.cookie_samesite`| `Lax` | Protects against Cross-Site Request Forgery (CSRF). |

---

## Security Model

Lectura implements defense-in-depth principles across all components:

- **Strict Access Barriers:** Uploaded files are assigned random hashed names and stored outside the public directory. Downloads are routed through `download.php` which validates active session state and role permissions prior to streaming bytes.
- **SQL Injection Prevention:** Every query uses PDO prepared statements with parameterized inputs. Emulated prepares are disabled.
- **Cross-Site Scripting (XSS):** All dynamic browser outputs pass through HTML escaping functions (`e()` and `ea()`).
- **Cross-Site Request Forgery (CSRF):** Synchronizer tokens are validated on all state-changing HTTP `POST` requests.
- **Strict Content Security Policy (CSP):** The application allows local origins plus the Bootstrap / Bootstrap Icons CDN (`cdn.jsdelivr.net`). Application fonts (**IBM Plex Sans Arabic** and **Inter**) are self-hosted; no Google Fonts requests are made.
- **Atomic Concurrency:** Invitation redemption executes inside database transactions using row-level locking (`SELECT ... FOR UPDATE`) to prevent race conditions or duplicate account creation.

---

## Troubleshooting & FAQ

#### Q: Getting HTTP 500 error on new installation?
> Ensure required PHP extensions (`pdo_mysql`, `fileinfo`, `mbstring`) are enabled in your `php.ini`. Check `storage/logs/php_errors.log` or your web server error logs for stack traces.

#### Q: Login redirects back to the login page without logging in?
> If running on local HTTP (`http://localhost`), make sure `'cookie_secure' => false` in `config/config.php`. When running over HTTPS, `'cookie_secure'` must be `true`. Also verify `app.base_url` matches your exact browser address.

#### Q: File upload fails with "File size exceeds allowed limit"?
> In addition to the application's 10 MB limit, PHP imposes `upload_max_filesize` and `post_max_size` limits in `php.ini`. Increase both values (e.g., `upload_max_filesize = 12M` and `post_max_size = 15M`).

#### Q: Invitations show as expired or invalid immediately?
> Ensure your MySQL server system clock and PHP timezone are synchronized. Tokens expire exactly 7 days after the UTC timestamp recorded at generation.

#### Q: A course opens directly on Theory and never shows a Practice option?
> The course does not have a practical component enabled. An admin can turn on **Has practical component** when creating or editing the course. Existing courses start with this option off after upgrading.

#### Q: A practical course shows the Theory / Practice chooser and no materials?
> This is expected until a track is selected. Open either **Theory** or **Practice**. If a track is empty, staff can upload material into it or move an existing item from **Edit item**.

#### Q: A lecturer can manage Theory but cannot upload to Practice (or vice versa)?
> Lecturer assignments are per track. Ask an admin to edit the course and assign the lecturer under the correct track. Admins and assistants can upload to both tracks when the practical component is enabled.

#### Q: Upload or edit fails with a database error mentioning `items.track`, `courses.has_practical`, or `course_lecturers.track`?
> The Theory / Practice migrations have not been fully applied. Back up the database, then run `database/migration_course_tracks.sql` and `database/migration_course_practical.sql` in order, as described in [Upgrading an Existing Installation](#upgrading-an-existing-installation). Do not import `schema.sql` over live data.

#### Q: Old materials all appear under Theory after upgrading — is data missing?
> No. The migration deliberately assigns existing materials to **Theory** via the column default. Enable the practical component on the course, then move any practical materials to **Practice** from **Edit item**.

---

## License

This project is open-source software licensed under the [MIT License](LICENSE).
