# PCRAS — Architecture, ERD, Use Cases & Engine Explanation

This document explains the system architecture, database design (ERD), use
cases, the risk scoring engine and the recommendation engine. It is intended to
support the project report and viva defence.

---

## 1. Architecture Overview

PCRAS is a classic **three-tier web application**:

```
┌──────────────────────────────────────────────────────────────┐
│ Presentation Tier (Browser)                                    │
│   HTML5 + Bootstrap 5 + Font Awesome + Chart.js + main.js      │
└───────────────▲───────────────────────────────┬───────────────┘
                │ HTTP request                   │ HTML/JSON
                │                                 ▼
┌──────────────────────────────────────────────────────────────┐
│ Application Tier (Apache + PHP 8, procedural)                  │
│   auth/  student/  admin/    →  includes/functions.php         │
│   config/ (database, constants, session)                      │
│   • Authentication & RBAC    • Risk scoring engine            │
│   • Input validation/CSRF    • Recommendation engine          │
└───────────────▲───────────────────────────────┬───────────────┘
                │ SQL (prepared statements)      │ result sets
                ▼                                 │
┌──────────────────────────────────────────────────────────────┐
│ Data Tier (MySQL / InnoDB)                                     │
│   users, questions, choices, assessments, responses,          │
│   recommendations, user_recommendations, audit_logs           │
└──────────────────────────────────────────────────────────────┘
```

**Request lifecycle:** every page includes `includes/functions.php`, which
boots the session (`config/session.php`), the constants
(`config/constants.php`) and the database connection (`config/database.php`),
then exposes shared helpers. Pages enforce access with `require_login()` /
`require_admin()`, query the database via prepared statements, and render HTML
through the shared `header.php` / `navbar.php` / `footer.php` partials.

---

## 2. Entity Relationship Diagram (ERD)

```
        ┌──────────────┐
        │    users     │
        │──────────────│
        │ id (PK)      │
        │ fullname     │
        │ email (UQ)   │
        │ password     │
        │ role         │
        │ created_at   │
        └──────┬───────┘
               │ 1
               │
        ┌──────┴────────┐                 ┌─────────────────┐
        │  assessments  │                 │   audit_logs    │
        │───────────────│                 │─────────────────│
        │ id (PK)       │◄── user_id ─────│ user_id (FK,Null)│
        │ user_id (FK)  │   (1..*)        │ id (PK)         │
        │ total_score   │                 │ action          │
        │ risk_level    │                 │ created_at      │
        │ assessment_dt │                 └─────────────────┘
        └───┬───────┬───┘
          1 │     1 │
            │       │
   ┌────────┴──┐  ┌─┴──────────────────────┐
   │ responses │  │  user_recommendations  │
   │───────────│  │────────────────────────│
   │ id (PK)   │  │ id (PK)                │
   │ assess_id │  │ assessment_id (FK)     │
   │ question_id│ │ recommendation_id (FK) │
   │ selected_ │  └──────────┬─────────────┘
   │  option   │             │ *..1
   │ score     │             ▼
   └─────┬─────┘      ┌────────────────────┐
       * │            │  recommendations   │
         ▼            │────────────────────│
   ┌──────────────┐   │ id (PK)            │
   │  questions   │   │ risk_level         │
   │──────────────│   │ category (Null)    │
   │ id (PK)      │   │ trigger_keyword(N) │
   │ category     │   │ recommendation_text│
   │ question_text│   └────────────────────┘
   │ weight       │
   └──────┬───────┘
        1 │
          ▼ *
   ┌──────────────┐
   │   choices    │
   │──────────────│
   │ id (PK)      │
   │ question_id  │
   │ option_text  │
   │ score        │
   └──────────────┘
```

### Relationships
- A **user** has many **assessments** (1‑to‑many).
- An **assessment** has many **responses** and many **user_recommendations**.
- A **question** has many **choices** and is referenced by many **responses**.
- A **recommendation** is linked to assessments through **user_recommendations**
  (many‑to‑many resolved by the junction table).
- **audit_logs** optionally references a **user** (`ON DELETE SET NULL`).

### Table reference

| Table | Key columns | Purpose |
|-------|-------------|---------|
| `users` | `id`, `email` (unique), `role` | Accounts (student/admin) |
| `questions` | `id`, `category`, `weight` | Questionnaire items |
| `choices` | `id`, `question_id`, `score` | Answer options per question |
| `assessments` | `id`, `user_id`, `total_score`, `risk_level` | One completed assessment |
| `responses` | `id`, `assessment_id`, `question_id`, `score` | The answer given to each question |
| `recommendations` | `id`, `risk_level`, `category`, `trigger_keyword` | Advice library / rules |
| `user_recommendations` | `assessment_id`, `recommendation_id` | Advice generated for an assessment |
| `audit_logs` | `id`, `user_id`, `action` | Activity trail |

All tables use **InnoDB**, with foreign keys (cascading deletes where
appropriate) and indexes on lookup/sort columns.

---

## 3. Use Cases

```
        ┌─────────────────────── PCRAS ───────────────────────┐
        │                                                      │
 Student│  ( Register )  ( Login )  ( Take Assessment )        │
   ◯────┼─ ( View Results ) ( View Dashboard )                 │
  /|\   │  ( View History ) ( Update Profile ) ( Logout )      │
  / \   │                                                      │
        │  ( Manage Users ) ( Manage Questions )               │
 Admin  │  ( Manage Recommendations ) ( View Assessments )     │
   ◯────┼─ ( Generate Reports ) ( View Statistics )            │
  /|\   │  ( View Dashboard ) ( Login ) ( Logout )             │
  / \   │                                                      │
        └──────────────────────────────────────────────────────┘
```

### Primary use case: *Take Assessment*
1. Student logs in and opens the questionnaire.
2. System loads questions and choices grouped by category.
3. Student answers all questions and submits.
4. System validates answers, computes the weighted score, derives the risk
   level, generates recommendations, and stores everything in a transaction.
5. System displays the results (score, level, category breakdown, advice).

---

## 4. Risk Scoring Engine

**Where:** `student/submit_assessment.php` (computation) +
`calculate_risk_level()` in `includes/functions.php` (classification).

### Algorithm
```
total_score = 0
for each answered question:
    validate that the selected choice belongs to that question
    score = choice.score × question.weight
    total_score += score

risk_level = classify(total_score)
```

### Choice score convention
| Behaviour        | Score |
|------------------|-------|
| Safe             | 0     |
| Moderately risky | 2     |
| Risky            | 5     |
| Critical         | 10    |

### Classification (configurable thresholds)
Defined in `config/constants.php`:
```php
define('RISK_LOW_MAX', 30);     // 0–30   => Low
define('RISK_MEDIUM_MAX', 60);  // 31–60  => Medium
                                // 61+    => High
```
```php
function calculate_risk_level(int $score): string {
    if ($score <= RISK_LOW_MAX)    return 'Low';
    if ($score <= RISK_MEDIUM_MAX) return 'Medium';
    return 'High';
}
```

### Why weighted?
The `weight` column on `questions` lets administrators make some behaviours
count more than others (e.g. weight a "no MFA" question higher) without
changing code — just adjust the weight. With the seeded data all weights are
`1`, so the score is simply the sum of selected choice scores.

### Data integrity
Scoring runs server-side and re-fetches the authoritative choice scores from
the database — the client never sends scores, only the selected choice IDs,
which are validated against the question. Everything is saved inside a
**transaction** so an assessment, its responses and its recommendations are
written atomically.

---

## 5. Recommendation Engine

**Where:** `build_recommendations()` and `recommendation_triggers_for()` in
`includes/functions.php`. It is **rule-based** (no AI/ML, no external APIs).

### Two layers
1. **General band advice** — all recommendations whose `risk_level` equals the
   user's overall level (`Low` / `Medium` / `High`).
2. **Targeted rule advice** — each *risky* answer (`score > 0`) is inspected by
   `recommendation_triggers_for()`, which uses keyword matching on the
   question's category/text to emit **trigger keywords**, e.g.:

   | Risky behaviour            | Trigger keyword(s)             |
   |----------------------------|--------------------------------|
   | Reuses passwords           | `password_reuse`, `password_manager` |
   | MFA disabled               | `mfa`                          |
   | Clicks unknown links       | `phishing_links`, `phishing_training` |
   | Uses public Wi-Fi          | `public_wifi`, `vpn`           |
   | Skips updates              | `updates`                      |
   | Overshares on social media | `oversharing`                  |

   These keywords are matched against `recommendations` rows where
   `risk_level = 'Category'` and `trigger_keyword IN (...)`.

### Assembly
```
recoIds  = general band recommendations
triggers = union of trigger keywords from all risky answers
recoIds += category recommendations matching those triggers
recoIds  = unique(recoIds)        // de-duplicate
store each in user_recommendations
```

The result is a personalized, non-repeating list saved per assessment and
shown on the results page and dashboard. Admins can extend the engine simply by
adding new `Category` recommendations with matching trigger keywords — no code
change needed for new advice text.

---

## 6. Security Architecture (summary)

| Concern | Mechanism | Location |
|---------|-----------|----------|
| SQL injection | Prepared statements (MySQLi) | all DB access |
| Password storage | `password_hash()` / `password_verify()` + auto re-hash | `auth/`, `functions.php` |
| CSRF | Per-session token, `verify_csrf()` on POST | `functions.php`, all forms |
| XSS | Output escaping via `e()` | all views |
| Session security | HttpOnly + SameSite cookies, `session_regenerate_id()` | `config/session.php`, `functions.php` |
| Access control | `require_login()`, `require_admin()` | every protected page |
| Input validation | Email/format/length checks, server-side | `auth/`, `student/`, `admin/` |
| Auditability | `audit_logs` via `log_action()` | throughout |

See [TESTING.md](TESTING.md) for the verification checklists.
