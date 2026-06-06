# PCRAS — Personalized Cyber Risk Awareness and Self-Assessment System

A secure, web-based system that evaluates a user's online behaviour through a
cybersecurity questionnaire, calculates a **weighted risk score**, classifies
the user into **Low / Medium / High** risk, and generates **personalized,
rule-based recommendations**. Built as a Bachelor of Science (Computer Science)
final year project.

> Built with plain **PHP 8 (procedural)**, **MySQL**, **Bootstrap 5**,
> **Chart.js** and **Font Awesome** — designed to run on **XAMPP** with no
> build tools, and to be easy to explain during a viva defence.

---

## Table of Contents
1. [Features](#features)
2. [Technology Stack](#technology-stack)
3. [Project Structure](#project-structure)
4. [Installation (XAMPP)](#installation-xampp)
5. [Default Accounts](#default-accounts)
6. [How It Works](#how-it-works)
7. [Risk Scoring Engine](#risk-scoring-engine)
8. [Recommendation Engine](#recommendation-engine)
9. [Database Design](#database-design)
10. [Security](#security)
11. [Documentation](#documentation)
12. [License](#license)

---

## Features

### Student
- Register, log in, log out (secure sessions)
- Take the cybersecurity questionnaire (30 questions, 5 categories)
- Instant risk score, risk level and category breakdown
- Personalized recommendations
- Dashboard with risk-trend chart
- Full assessment history
- Editable profile (name, email, password)

### Administrator
- Dashboard with headline statistics and charts
- Manage users (view, search, delete)
- Manage questions and answer choices (full CRUD)
- Manage recommendation rules (full CRUD)
- Browse and filter all assessments
- Reports (Assessment, Risk Distribution, User, System Usage) with **CSV export** and **print-to-PDF**
- Statistics and an **audit log** of system activity

---

## Technology Stack

| Layer        | Technology                                   |
|--------------|----------------------------------------------|
| Frontend     | HTML5, CSS3, JavaScript, Bootstrap 5         |
| Backend      | PHP 8.x (procedural)                         |
| Database     | MySQL (InnoDB)                               |
| Server       | XAMPP (Apache + MySQL)                       |
| Charts       | Chart.js                                     |
| Icons        | Font Awesome                                 |
| Versioning   | Git / GitHub                                 |

No frameworks (Laravel/React/Vue/Angular), no Node.js, no AI APIs.

---

## Project Structure

```
PCRAS/
├── assets/
│   ├── css/style.css          # Application styling (color palette, components)
│   ├── js/main.js             # Client JS: charts, password meter, progress bar
│   └── images/
├── config/
│   ├── database.php           # MySQLi connection (edit credentials here)
│   ├── constants.php          # Risk thresholds & app constants (configurable)
│   └── session.php            # Hardened session bootstrap + CSRF token
├── includes/
│   ├── header.php             # Opens layout, loads Bootstrap/Chart.js/FA
│   ├── navbar.php             # Role-aware navigation
│   ├── footer.php             # Closes layout, loads JS
│   └── functions.php          # Shared library: auth, security, scoring, engine
├── auth/
│   ├── register.php
│   ├── login.php
│   └── logout.php
├── student/
│   ├── dashboard.php
│   ├── questionnaire.php
│   ├── submit_assessment.php  # Scoring + recommendation engine
│   ├── results.php
│   ├── history.php
│   └── profile.php
├── admin/
│   ├── dashboard.php
│   ├── users.php
│   ├── questions.php
│   ├── assessments.php
│   ├── recommendations.php
│   ├── reports.php
│   └── statistics.php
├── database/
│   └── pcras.sql              # Full schema + seed data (30 questions, etc.)
├── docs/                      # Installation, manuals, testing, architecture
├── index.php                  # Public landing page
└── README.md
```

---

## Installation (XAMPP)

> Full step-by-step guide with screenshots-style instructions:
> [`docs/INSTALLATION.md`](docs/INSTALLATION.md)

1. **Install XAMPP** (PHP 8.x) and start **Apache** and **MySQL** from the
   XAMPP Control Panel.
2. **Copy the project** into the XAMPP web root so the folder is:
   ```
   C:\xampp\htdocs\personalized-cyber-risk-awareness-system
   ```
   (Cloning directly into `htdocs` is fine.)
3. **Create the database**: open <http://localhost/phpmyadmin>, click
   **Import**, choose `database/pcras.sql`, and click **Go**. This creates the
   `pcras` database with all tables and seed data.
4. **Check the connection settings** in `config/database.php`. The defaults
   match a standard XAMPP install (`root` / empty password). Edit if needed.
5. **Confirm the base URL**. `config/constants.php` sets
   `BASE_URL = '/personalized-cyber-risk-awareness-system'`. If you renamed the
   folder, update this value to match.
6. **Open the app**:
   <http://localhost/personalized-cyber-risk-awareness-system/index.php>

---

## Default Accounts

| Role    | Email                | Password      |
|---------|----------------------|---------------|
| Admin   | `admin@pcras.test`   | `Admin@123`   |
| Student | `student@pcras.test` | `Student@123` |

> Change these after first login. Passwords are stored with `password_hash()`.

---

## How It Works

1. A student completes the questionnaire. Each question belongs to a category
   (Password Security, Phishing Awareness, Safe Browsing, Software Updates,
   Social Media Security) and each answer choice carries a **score**.
2. On submission, the **scoring engine** sums `choice_score × question_weight`
   to produce a total score and maps it to a risk level.
3. The **recommendation engine** inspects every risky answer and the overall
   risk band to assemble a personalized, deduplicated set of recommendations.
4. Results, responses and recommendations are saved, and shown on the results
   page and dashboard with charts.

---

## Risk Scoring Engine

Choice score convention (stored per choice, editable by admins):

| Behaviour       | Score |
|-----------------|-------|
| Safe            | 0     |
| Moderately risky| 2     |
| Risky           | 5     |
| Critical        | 10    |

```
total_score = Σ (selected_choice_score × question_weight)
```

Risk thresholds — **configurable** in `config/constants.php`:

| Risk Level | Score Range | Constant            |
|------------|-------------|---------------------|
| Low        | 0 – 30      | `RISK_LOW_MAX = 30` |
| Medium     | 31 – 60     | `RISK_MEDIUM_MAX = 60` |
| High       | 61 +        | (above medium max)  |

See [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) for a full explanation.

---

## Recommendation Engine

A **rule-based** engine (no AI). It combines:

1. **General advice** for the overall risk band (Low/Medium/High).
2. **Targeted advice** triggered by specific risky answers. Each risky answer
   is mapped to one or more *trigger keywords* (e.g. `password_reuse`, `mfa`,
   `public_wifi`), which are matched against `Category` recommendations stored
   in the database.

Admins can add, edit or remove recommendation rules from the admin panel.

---

## Database Design

Eight InnoDB tables with foreign keys and indexes:

`users`, `questions`, `choices`, `assessments`, `responses`,
`recommendations`, `user_recommendations`, `audit_logs`.

The ERD and table-by-table explanation are in
[`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md).

---

## Security

- Passwords hashed with `password_hash()` / verified with `password_verify()`
- **Prepared statements** everywhere (SQL injection protection)
- **CSRF tokens** on every state-changing form
- **XSS prevention** via output escaping (`e()` helper)
- Input validation and email-uniqueness checks
- Hardened, HttpOnly, SameSite session cookies; session ID regeneration
- **Role-based access control** (`require_login()`, `require_admin()`)
- Secure logout (full session destruction)
- Password-strength validation

Details: [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) and
[`docs/TESTING.md`](docs/TESTING.md).

---

## Documentation

| Document | Description |
|----------|-------------|
| [docs/INSTALLATION.md](docs/INSTALLATION.md)   | Step-by-step XAMPP installation & DB setup |
| [docs/USER_MANUAL.md](docs/USER_MANUAL.md)     | Student user guide |
| [docs/ADMIN_MANUAL.md](docs/ADMIN_MANUAL.md)   | Administrator guide |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)   | Architecture, ERD, use cases, scoring & engine explanation |
| [docs/TESTING.md](docs/TESTING.md)             | Unit / integration / system / UAT test checklists |
| [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)       | Deployment guide |

---

## License

See [LICENSE](LICENSE). For academic use.
