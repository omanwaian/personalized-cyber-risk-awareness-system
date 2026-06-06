# PCRAS — Testing Documentation

This document contains the **Unit**, **Integration**, **System** and **User
Acceptance** testing checklists. Each case records the expected result and
leaves space for the actual result and a Pass/Fail verdict to be filled in
during the test run.

> The pure business-logic functions (risk classification, recommendation
> triggers, password validation, email validation) are also covered by an
> automated logic check; see [Automated Logic Tests](#automated-logic-tests).

Legend: **P** = Pass, **F** = Fail.

---

## 1. Unit Testing Checklist

Focus: individual functions in `includes/functions.php`.

| # | Test | Input | Expected Result | Actual | P/F |
|---|------|-------|-----------------|--------|-----|
| U1 | `calculate_risk_level` lower bound | 0 | `Low` | | |
| U2 | `calculate_risk_level` Low edge | 30 | `Low` | | |
| U3 | `calculate_risk_level` Medium edge | 31 | `Medium` | | |
| U4 | `calculate_risk_level` Medium upper | 60 | `Medium` | | |
| U5 | `calculate_risk_level` High edge | 61 | `High` | | |
| U6 | `risk_color` mapping | `Low/Medium/High` | `success/warning/danger` | | |
| U7 | `password_errors` too short | `"ab1"` | non-empty errors | | |
| U8 | `password_errors` no digit | `"abcdefgh"` | non-empty errors | | |
| U9 | `password_errors` valid | `"abcd1234"` | empty array | | |
| U10 | `is_valid_email` valid | `a@b.com` | `true` | | |
| U11 | `is_valid_email` invalid | `nope` | `false` | | |
| U12 | `recommendation_triggers_for` safe answer | score 0 | `[]` | | |
| U13 | reuse question, risky answer | score 10 | contains `password_reuse` | | |
| U14 | MFA question, risky answer | score 5 | contains `mfa` | | |
| U15 | public Wi-Fi question, risky | score 5 | contains `public_wifi`,`vpn` | | |
| U16 | `e()` escapes HTML | `<b>` | `&lt;b&gt;` | | |

---

## 2. Integration Testing Checklist

Focus: modules working together (PHP + DB).

| # | Test | Steps | Expected Result | Actual | P/F |
|---|------|-------|-----------------|--------|-----|
| I1 | Registration writes user | Register a new account | Row added to `users` with hashed password | | |
| I2 | Email uniqueness | Register with existing email | Rejected with error | | |
| I3 | Login success | Valid credentials | Session set, redirect to dashboard | | |
| I4 | Login failure | Wrong password | Generic error, no session | | |
| I5 | Submit assessment | Answer all, submit | Rows in `assessments`, `responses`, `user_recommendations` | | |
| I6 | Score persists | After submit | `total_score` & `risk_level` match computed values | | |
| I7 | Recommendations generated | Risky answers | Relevant `Category` recos linked to assessment | | |
| I8 | Transaction rollback | Force DB error mid-save | No partial assessment saved | | |
| I9 | Question CRUD | Add/edit/delete a question | Changes reflected in questionnaire | | |
| I10 | Recommendation CRUD | Add/edit/delete a recommendation | Changes reflected in engine output | | |
| I11 | Delete user cascade | Delete a student | Their assessments/responses removed | | |
| I12 | Audit logging | Perform actions | Entries appear in `audit_logs` | | |
| I13 | CSV export | Export a report | Valid CSV with headers + rows downloads | | |

---

## 3. System Testing Checklist

Focus: end-to-end behaviour and non-functional requirements.

| # | Test | Expected Result | Actual | P/F |
|---|------|-----------------|--------|-----|
| S1 | Full student journey | Register → login → assess → results → history works | | |
| S2 | Full admin journey | Login → manage → reports → statistics works | | |
| S3 | Role separation | Student cannot open `admin/*` pages | | |
| S4 | Auth guard | Logged-out user redirected from protected pages | | |
| S5 | CSRF protection | Submitting a form without valid token is rejected | | |
| S6 | XSS safety | Script in a name field is rendered inert | | |
| S7 | SQL injection | `' OR '1'='1` in login does not authenticate | | |
| S8 | Responsive UI | Layout works on mobile, tablet, desktop | | |
| S9 | Charts render | Dashboard/admin charts display correctly | | |
| S10 | Browser support | Works on Chrome, Firefox, Edge | | |
| S11 | Print/PDF | Reports & results print cleanly (no navbar) | | |
| S12 | Secure logout | After logout, back button cannot reach dashboard | | |
| S13 | Configurable thresholds | Changing `RISK_*` constants changes classification | | |

---

## 4. User Acceptance Testing (UAT) Checklist

Focus: does it meet user expectations?

| # | Acceptance Criterion | Expected | Actual | P/F |
|---|----------------------|----------|--------|-----|
| A1 | A new user can self-register without help | Smooth, clear flow | | |
| A2 | Questionnaire is understandable | Questions/options are clear | | |
| A3 | Results are easy to interpret | Score, level and advice make sense | | |
| A4 | Recommendations feel relevant | Advice matches the risky answers given | | |
| A5 | Dashboard is informative | Key info visible at a glance | | |
| A6 | Admin can manage content | Questions & recos editable without code | | |
| A7 | Reports are useful & exportable | CSV/PDF produced successfully | | |
| A8 | System feels secure | No errors leak data; logout works | | |
| A9 | Visual design is professional | Consistent, modern, branded | | |

---

## Automated Logic Tests

The repository's core logic was verified with an automated script covering the
unit cases U1–U15 (risk classification, recommendation triggers, password and
email validation). All cases pass. To reproduce the spirit of these tests in
your environment, exercise the functions in `includes/functions.php` with the
inputs in the [Unit Testing Checklist](#1-unit-testing-checklist).

Example expected output:

```
PASS - score 0 => Low
PASS - score 31 => Medium
PASS - score 61 => High
PASS - reuse triggers password_reuse
PASS - mfa trigger
PASS - public wifi triggers
...
ALL TESTS PASSED
```

---

## Manual Security Test Snippets

- **SQL injection (login):** enter `admin@pcras.test' --` / any password →
  login must fail (prepared statements neutralise it).
- **XSS (registration):** set full name to `<script>alert(1)</script>` →
  it must be displayed as text, never executed.
- **CSRF:** copy a POST form, change the token, submit → server responds with
  *Invalid or expired form token*.
- **Access control:** while logged in as a student, navigate to
  `admin/dashboard.php` → redirected away with a permission message.
