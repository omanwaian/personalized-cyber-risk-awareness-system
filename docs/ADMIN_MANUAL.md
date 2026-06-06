# PCRAS — Administrator Manual

This manual explains how to administer PCRAS. Log in with an **admin** account
(default: `admin@pcras.test` / `Admin@123`).

---

## 1. Admin Dashboard

The dashboard (`admin/dashboard.php`) shows:

- **Headline stats**: total students, total assessments, and counts of Low /
  Medium / High risk assessments.
- **Risk Distribution** doughnut chart.
- **Monthly Assessments** bar chart (last 6 months).
- **Question Category Risk Analysis** — average score contributed per category.
- **Recent Users** and **Recent Assessments** tables.

---

## 2. Managing Users

Go to **Users** (`admin/users.php`):

- View all users with their email, role, number of assessments, latest risk
  level and join date.
- **Search** by name or email.
- **Delete** a student account (this also removes their assessments via
  cascading foreign keys). You cannot delete admin accounts or your own.

---

## 3. Managing Questions

Go to **Questions** (`admin/questions.php`):

### Add a question
1. Choose a **Category**.
2. Enter the **Question text**.
3. Set a **Weight** (multiplier for the chosen answer's score; usually `1`).
4. Provide at least **two** answer choices, each with a **score**:
   - `0` = Safe, `2` = Moderate, `5` = Risky, `10` = Critical.
5. Click **Add Question**.

### Edit a question
Click the **pencil** icon, change the fields/choices, and click **Update
Question**. Editing replaces all of that question's choices.

### Delete a question
Click the **trash** icon and confirm. Its choices are removed automatically.

> Adding or removing questions immediately changes the questionnaire and the
> achievable score range. If you significantly change the number of questions,
> review the risk thresholds in `config/constants.php`.

---

## 4. Managing Recommendations

Go to **Recommendations** (`admin/recommendations.php`):

There are two kinds of recommendation:

1. **General (Low / Medium / High)** — shown to everyone in that risk band.
   Leave *Category* and *Trigger keyword* empty.
2. **Category (rule-based)** — shown only when a matching risky answer triggers
   it. Set the **Type** to *Category*, choose a **Category**, and enter a
   **Trigger keyword** that the engine produces (e.g. `mfa`, `password_reuse`,
   `public_wifi`, `phishing_links`, `updates`, `oversharing`).

Use **Add**, the **pencil** icon to edit, and the **trash** icon to delete.

> The list of trigger keywords the engine emits is defined in
> `recommendation_triggers_for()` in `includes/functions.php`. See
> [ARCHITECTURE.md](ARCHITECTURE.md#recommendation-engine).

---

## 5. Browsing Assessments

Go to **Assessments** (`admin/assessments.php`):

- View every submitted assessment with user, score, level and date.
- **Filter** by risk level (All / Low / Medium / High).
- Click **View** to open the full results page for that assessment.

---

## 6. Reports

Go to **Reports** (`admin/reports.php`). Choose a report:

| Report | Contents |
|--------|----------|
| **Assessments**       | Every assessment (user, score, level, date) |
| **Risk Distribution** | Count of assessments per risk level |
| **Users**             | All users with assessment counts |
| **System Usage**      | Aggregate metrics (totals, average score, log count) |

Each report can be:
- **Exported to CSV** (opens in Excel/Sheets), and
- **Printed** or saved as **PDF** via the Print button (the print stylesheet
  hides the navbar/buttons for a clean output).

---

## 7. Statistics & Audit Log

Go to **Statistics** (`admin/statistics.php`):

- **Score Distribution** across the Low/Medium/High bands.
- **Average Risk Contribution by Category**.
- **Audit Log** — the 25 most recent system actions (logins, registrations,
  assessments, edits, deletions, exports), each with the user and timestamp.

---

## 8. Security Notes for Admins

- Change the default admin password immediately (My account → handled via the
  database or by creating a new admin and updating credentials).
- All admin pages enforce `require_admin()`; non-admins are redirected.
- All destructive actions are CSRF-protected and confirmed in the UI.
- Actions are recorded in the audit log for accountability.
