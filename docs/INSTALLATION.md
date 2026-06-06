# PCRAS — Installation & Database Setup Guide

This guide explains how to install and run PCRAS locally using **XAMPP** on
**Windows 11** (the same steps work on macOS/Linux XAMPP). No build tools,
package managers or internet connection are required to run the app (CDN links
for Bootstrap/Chart.js/Font Awesome need internet on first load — see note at
the end for offline use).

---

## 1. Prerequisites

- **XAMPP** with **PHP 8.x** — download from <https://www.apachefriends.org>
- A modern browser: **Chrome**, **Firefox** or **Edge**
- (Optional) **Git** if you want to clone the repository

---

## 2. Install XAMPP

1. Run the XAMPP installer and accept the defaults (installs to `C:\xampp`).
2. Open the **XAMPP Control Panel**.
3. Click **Start** next to **Apache** and **MySQL**. Both should turn green.

> If Apache fails to start, another program may be using port 80 (e.g. Skype
> or IIS). Stop it, or change Apache's port via *Config → httpd.conf*.

---

## 3. Place the Project in the Web Root

Copy or clone the project folder into `C:\xampp\htdocs` so the path is:

```
C:\xampp\htdocs\personalized-cyber-risk-awareness-system
```

Using Git:

```bash
cd C:\xampp\htdocs
git clone <your-repo-url> personalized-cyber-risk-awareness-system
```

> **Folder name matters.** The default `BASE_URL` in `config/constants.php`
> expects the folder name above. If you use a different name (e.g. `PCRAS`),
> update `BASE_URL` accordingly (see step 6).

---

## 4. Create the Database

1. Open **phpMyAdmin**: <http://localhost/phpmyadmin>
2. Click the **Import** tab at the top.
3. Click **Choose File** and select:
   ```
   database/pcras.sql
   ```
4. Leave all options at their defaults and click **Go** (or **Import**).

You should see a success message. A database named **`pcras`** now exists with
8 tables and seed data: the admin/student accounts, 30 questions with answer
choices, and the recommendation rules.

> **Alternative (command line):**
> ```bash
> C:\xampp\mysql\bin\mysql -u root < database\pcras.sql
> ```

---

## 5. Verify Database Credentials

Open `config/database.php`. The defaults match a fresh XAMPP install:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');       // XAMPP MySQL root has no password by default
define('DB_NAME', 'pcras');
```

If your MySQL root account has a password, set `DB_PASS` accordingly.

---

## 6. Confirm the Base URL

Open `config/constants.php` and check:

```php
define('BASE_URL', '/personalized-cyber-risk-awareness-system');
```

This must match the folder name inside `htdocs`. If you renamed the folder to,
say, `PCRAS`, change it to `define('BASE_URL', '/PCRAS');`.

---

## 7. Open the Application

Visit:

```
http://localhost/personalized-cyber-risk-awareness-system/index.php
```

Log in with a default account:

| Role    | Email                | Password      |
|---------|----------------------|---------------|
| Admin   | `admin@pcras.test`   | `Admin@123`   |
| Student | `student@pcras.test` | `Student@123` |

---

## 8. First Steps

- As a **student**: go to **Take Assessment**, answer the questions, and view
  your risk score and recommendations.
- As an **admin**: explore the dashboard, manage questions/recommendations, and
  generate reports.

---

## Troubleshooting

| Problem | Cause / Fix |
|---------|-------------|
| "Database connection failed" page | MySQL not running, or `pcras` not imported. Start MySQL and re-import `pcras.sql`. |
| 404 / "Object not found" | `BASE_URL` does not match the folder name. Fix it in `config/constants.php`. |
| Styles/charts look broken | CDN assets need internet on first load (see note below). |
| "Invalid or expired form token (CSRF)" | The session expired. Go back and resubmit the form. |
| Cannot log in with defaults | Re-import `pcras.sql` to restore the seeded password hashes. |

### Offline use of front-end libraries
Bootstrap, Chart.js and Font Awesome are loaded from CDNs in
`includes/header.php` and `includes/footer.php`. For a fully offline demo,
download these libraries into `assets/` and update the `<link>`/`<script>` tags
to point to the local copies.
