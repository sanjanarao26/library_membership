# Granthalaya Central Library — Membership Registration Web App

**Course:** BCSL504 Web Technology Laboratory (V Semester, Dept. of CSE)  
**Assignment:** Assignment 2 — Question 5: *Library Membership*

## Features Implemented (Checklist vs. PDF Requirements)

| Requirement | Implementation |
| --- | --- |
| **8+ distinct HTML5 field types** | 9 distinct types in `index.php`: `text`, `email`, `tel`, `password` (+ confirm), `radio` (gender & plan tier), `checkbox` (add-ons & consent), `select` (sub-category, branch, duration), `date` (DOB & start date), `textarea` (address). |
| **Client-side JS/jQuery validation** | `js/script.js` validates required fields, email & 10-digit Indian phone regex, DOB age checks (16+, 60+ for Senior plan), start date not in the past, password strength & match, with inline errors + summary banner. |
| **jQuery / Ajax features** | 1) `$.getJSON('data/plans.json')` loads membership tiers, fees, and dependent sub-categories. 2) `$.ajax('data/rules.txt')` opens the rules modal. 3) Live fee + expiry date preview & form completion progress bar. |
| **PHP `POST` backend & date arithmetic** | `register.php` re-validates every input on the server, hashes passwords using `password_hash()`, recalculates fees strictly from `data/plans.json`, computes month-end-safe expiry & renewal reminder dates with `DateTimeImmutable`, and renders a styled Digital Membership Card + itemized receipt table. |
| **Optional challenge (database & directory)** | `members.php` lists all issued records with jQuery live search/filter and card reprint links (`card.php?id=...`). Includes `sql/schema.sql` for MySQL PDO (`DB_ENABLED` toggle in `includes/config.php`) with an automatic `data/members.json` fallback so it works with zero DB setup. |
| **Printable membership card** | `includes/card-component.php` + `@media print` CSS + SVG barcode generated from the Member ID. |

## Before Submitting
Open `includes/config.php` and replace the two placeholder constants with your details:

```php
define('STUDENT_NAME', '[Your Name]');
define('STUDENT_USN', '[Your USN]');
```

These update the header bar and footer across every page automatically.

## Running Locally in VS Code

PHP is required to execute `.php` pages.

### Option A: Built-in PHP Development Server (Fastest)
1. Install PHP (e.g., via `winget install PHP.PHP.8.3` or XAMPP).
2. Open this folder in VS Code and run in terminal:
   ```powershell
   php -S localhost:8000
   ```
3. Visit `http://localhost:8000` in your browser.

### Option B: XAMPP (with Optional MySQL)
1. Copy this folder into `C:\xampp\htdocs\library-membership`.
2. Start **Apache** (and **MySQL** if enabling the database challenge) in XAMPP Control Panel.
3. Optional: Import `sql/schema.sql` in `http://localhost/phpmyadmin`, then set `define('DB_ENABLED', true);` in `includes/config.php`.
4. Open `http://localhost/library-membership/`.

## Cloud Hosting (PHP-Required)
Static hosts (GitHub Pages / Netlify) **cannot** execute PHP. Deploy using one of:
- **InfinityFree** (free PHP + MySQL hosting via File Manager / FTP upload — works out of the box with `data/members.json` or MySQL).
- **Render / Railway / Fly.io** using the included `Dockerfile` (`php:8.2-apache` with `pdo_mysql`).
