# WPoets Full Stack Test — DelphianLogic in Action

A complete CRUD application built with PHP, MySQL, Bootstrap 4, jQuery, HTML5, and CSS3.

---

## Project structure

```
├── index.php                         # Single-entry PHP app (frontend + admin)
├── schema.sql                        # Database schema + seed data
├── Answers to technical questions.md
└── images/
    ├── DL-Learning-1.jpg
    ├── DL-Technology.jpg
    ├── DL-Communication.jpg
    ├── DL-learning.svg
    ├── DL-technology.svg
    ├── DL-communication.svg
    ├── arrow-right.svg
    ├── minus-01.svg
    └── plus-01.svg
```

---

## Setup

### 1. Create the database

```bash
mysql -u root -p < schema.sql
```

This creates the `wpoets_test` database, both tables, and inserts seed data.

### 2. Configure the database connection

Open `index.php` and update the four constants near the top:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'wpoets_test');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 3. Serve with PHP's built-in server (development)

```bash
cd /path/to/project
php -S localhost:8000
```

Then open [http://localhost:8000](http://localhost:8000).

Or configure a virtual host in Apache / Nginx pointing the document root at this directory.

---

## Features

### Frontend (matches design spec exactly)

**Desktop (≥ 768 px)**

| Column 1 | Column 2 | Column 3 |
|----------|----------|----------|
| Tab list — clicking a tab activates its slider | Slider with eyebrow, title, "Learn More" link, dot controls, and prev/next arrows | 1:1 square image that changes with the active slide |

**Mobile (< 768 px)**

- Column 1 becomes an **accordion** with `+` / `−` icons.
- Column 2 becomes a **full-bleed slider** using the Column 3 image as a background.
- Column 3 is hidden (embedded as background image in the slide).

### Admin CRUD panel

Visit `/index.php?action=admin` to:

- **Create** categories and slides via inline forms.
- **Read** all records in sortable tables.
- **Update** any record via an edit form.
- **Delete** categories (cascades to their slides) or individual slides, with confirmation prompt.

All CRUD operations use prepared PDO statements — no raw string interpolation, no SQL injection surface.

---

## Technical notes

- **Single-file architecture** — `index.php` handles routing, database access, and templating without a framework. This keeps the project self-contained and easy to review.
- **PDO with exceptions** — all database calls use prepared statements and `PDO::ERRMODE_EXCEPTION`.
- **Bootstrap auto-initialisation** — the DB tables are created and seeded automatically on first load if they don't exist; no manual migration step needed beyond creating the database.
- **No third-party slider library** — the carousel logic (~60 lines of jQuery) is hand-written to match the exact design behaviour described in the spec.
