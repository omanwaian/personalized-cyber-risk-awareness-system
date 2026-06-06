# PCRAS — Deployment Guide

PCRAS targets a standard **XAMPP** stack and runs without any build step. This
guide covers local deployment (the assessed/demo target) and notes for a
production-style deployment.

---

## 1. Supported Environment

| Component | Requirement |
|-----------|-------------|
| OS        | Windows 11 (also works on macOS/Linux) |
| Server    | XAMPP (Apache) |
| PHP       | 8.x (with `mysqli`) |
| Database  | MySQL / MariaDB (InnoDB) |
| Browsers  | Chrome, Firefox, Edge |

---

## 2. Local Deployment (XAMPP) — Quick Steps

1. Install XAMPP and start **Apache** + **MySQL**.
2. Place the project in `C:\xampp\htdocs\personalized-cyber-risk-awareness-system`.
3. Import `database/pcras.sql` via phpMyAdmin (creates the `pcras` database).
4. Verify `config/database.php` credentials and `config/constants.php`
   `BASE_URL`.
5. Browse to
   `http://localhost/personalized-cyber-risk-awareness-system/index.php`.

See [INSTALLATION.md](INSTALLATION.md) for the detailed walkthrough.

---

## 3. Configuration Reference

| Setting | File | Default |
|---------|------|---------|
| DB host/user/pass/name | `config/database.php` | `localhost` / `root` / `` / `pcras` |
| Base URL (folder name) | `config/constants.php` → `BASE_URL` | `/personalized-cyber-risk-awareness-system` |
| Risk thresholds | `config/constants.php` → `RISK_LOW_MAX`, `RISK_MEDIUM_MAX` | `30`, `60` |
| Min password length | `config/constants.php` → `PASSWORD_MIN_LENGTH` | `8` |
| Session name | `config/constants.php` → `SESSION_NAME` | `PCRAS_SESSION` |

---

## 4. Pre-Deployment Checklist

- [ ] Apache and MySQL start cleanly.
- [ ] `pcras` database imported (8 tables, 30 questions, seed accounts).
- [ ] `BASE_URL` matches the deployed folder name.
- [ ] DB credentials correct for the target server.
- [ ] Default admin/student passwords changed (production).
- [ ] App loads, login works, an assessment completes successfully.
- [ ] Charts render and reports export.

---

## 5. Production Hardening (beyond the academic demo)

If deploying on a public server, additionally:

1. **HTTPS** — serve over TLS so the secure session cookie flag activates
   (already auto-enabled when `$_SERVER['HTTPS']` is set).
2. **Dedicated DB user** — create a MySQL user with privileges limited to the
   `pcras` database instead of `root`, and set a strong password.
3. **Disable error display** — in `php.ini` set `display_errors = Off` and log
   errors to a file (`log_errors = On`). The DB layer already hides connection
   details from users.
4. **Change all default credentials** and remove the demo accounts.
5. **Backups** — schedule regular `mysqldump` backups of the `pcras` database.
6. **File permissions** — ensure web user has read access only; no write access
   is required by the application at runtime.
7. **Keep PHP/MySQL patched.**

---

## 6. Backup & Restore

**Backup:**
```bash
C:\xampp\mysql\bin\mysqldump -u root pcras > pcras_backup.sql
```

**Restore:**
```bash
C:\xampp\mysql\bin\mysql -u root pcras < pcras_backup.sql
```

---

## 7. Uninstall / Reset

- Drop the database in phpMyAdmin (`pcras` → Operations → Drop), or re-import
  `database/pcras.sql` (it drops and recreates all tables for a clean reset).
- Delete the project folder from `htdocs`.
