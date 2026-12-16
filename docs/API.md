# IIS mobile API

The API behind the Android app, for the two mobile roles: **students** and **supervisors**. Administrators use the web system; the API refuses them.

Every rule the web pages apply also applies here. Each request checks the role, the module permission set by the Super Admin, and that the record belongs to a placement the user may see. A student sees only their own placements. A supervisor sees only the students assigned to them. The same services run the web and the API, so an action taken in the app shows up on the web and the reverse.

## Basics

| | |
|---|---|
| Base URL | `http://<host>:8000/api/` for development (`http://10.0.2.2:8000/api/` from the Android emulator). Production must use HTTPS |
| Headers | `Accept: application/json` on every request. `Authorization: Bearer <token>` after sign-in |
| Language | `Accept-Language: km` or `en` chooses the language of messages and labels. Without it, the system's default language applies (Khmer) |
| Dates | Date-times are ISO 8601 in Cambodia time, e.g. `2026-12-16T09:00:00+07:00`. Dates are `YYYY-MM-DD` |
| Lists | `{"items": [...]}`. Paginated lists add `"meta": {"page", "per_page", "total", "last_page"}`; ask for more with `?page=2` |
| Files | Uploads are `multipart/form-data`. Downloads stream the file with its original name |
| Photos | `avatar_url` and `logo_url` are `null` when nothing was uploaded; show initials instead |

Run `php artisan route:list --path=api` to list the routes from the code.

## Errors

Every error has the same shape. `message` is always present and readable, so the app can show it as it is. `code` is for the app's own logic. `errors` appears only on validation failures, with messages per field. Stack traces and file paths are never included.

```json
{ "message": "You do not have permission to do this.", "code": "forbidden" }
```
```json
{ "message": "The type field is required. (and 1 more error)", "code": "validation_failed",
  "errors": { "type": ["The type field is required."], "submit": ["The submit field is required."] } }
```

| Status | `code` | Meaning and what the app should do |
|---|---|---|
| 401 | `unauthenticated` | Token missing, revoked or expired. Clear it and show sign-in. `account_inactive` when an administrator deactivated the account: its tokens are revoked |
| 403 | `forbidden` | Not allowed for this role, permission or record. Also `role_not_allowed`, `account_pending` and `account_inactive` at sign-in |
| 404 | `not_found` | The record doesn't exist or was removed |
| 422 | `validation_failed` | Input rejected; show `errors` beside the fields. Also `invalid_credentials` at sign-in |
| 429 | `too_many_requests` | Rate limited; the `Retry-After` header gives the seconds to wait |
| 5xx | `server_error` | Server problem; offer to try again |

Field-level validation messages are in English for now in both languages, as on the web.

## Sign-in and account

| Method | Path | Who | Body / query | Response |
|---|---|---|---|---|
| POST | `/login` | anyone | `login` (email or student ID), `password`, `device_name?` | `{token, user}`. 10 attempts a minute |
| POST | `/register` | anyone | `name, email, student_id?, password, password_confirmation` | 201. The student account waits for approval |
| POST | `/logout` | both | | Revokes this token |
| GET | `/me` | both | | `{user}` |
| POST | `/password` | both | `current_password, password, password_confirmation` | Signs out other devices and web sessions; this token stays valid |
| GET | `/profile` | both | | Account details; for students also `cv`, `initials`, `birth_date_label` |
| PUT or POST | `/profile` | both | `phone?`; students also `location?`, `birth_date?`; `avatar?` (image, POST multipart) | The updated profile. Name, email and role can't be changed here |
| POST, DELETE | `/profile/cv` | student | multipart `file` (PDF, DOC or DOCX, up to 5 MB) | Upload or remove the student's CV |

`user` at sign-in. `role` is `student` or `supervisor`; open the matching area of the app:

```json
{ "token": "12|Xk3…",
  "user": { "id": 2, "name": "Demo Intern", "email": "intern@example.com", "student_id": null, "role": "student", "avatar_url": null } }
```

## Placements and monitoring

A placement is a student's internship at a company: an application that was approved, with its supervisor, attendance, reports, documents, evaluation and certificate.

| Method | Path | Who | Query | Response |
|---|---|---|---|---|
| GET | `/placements` | both | `status?` = active, completed or cancelled; `q?` (student name or ID) | Student: their placements. Supervisor: their assigned students |
| GET | `/placements/{id}` | both | | Full details: company contact, the other person's contact, program, progress, evaluation and certificate summary |
| GET | `/supervisor/dashboard` | supervisor | | Counts, placements needing attention, upcoming events and announcements |
| GET | `/supervisor/progress` | supervisor | `q?`, `attention?=1` | Running placements with progress, those needing attention first |

```json
{ "id": 1, "status": "in_progress", "status_label": "កំពុងអនុវត្ត", "active": true,
  "program": { "id": 1, "title": "Frontend Developer Intern", "start_date": "2026-12-15", "end_date": "2027-03-15",
               "employment_type": "full_time", "description": "…", "department": "IT" },
  "company": { "id": 1, "name": "ABC Tech Co., Ltd", "industry": "IT", "address": "Phnom Penh", "phone": "012 345 678",
               "email": "contact@abctech.com", "contact_name": "HR Team", "logo_url": null },
  "student": { "id": 2, "name": "Demo Intern", "role": "student", "student_id": null, "email": "intern@example.com", "phone": null, "major": "Software Engineering", "cohort": "…" },
  "supervisor": { "id": 3, "name": "Demo Supervisor", "role": "supervisor", "email": "supervisor@example.com", "phone": null },
  "progress": { "elapsed_percent": 1, "days_left": 89, "days_attended": 1, "hours": 4, "last_attended": "2026-12-16",
                "weekly_due": 0, "weekly_sent": 2, "weekly_approved": 1, "final_status": null, "issues": [], "attention": false },
  "checked_in_now": false, "evaluation": null, "certificate": null,
  "applied_on": "2026-12-15", "started_at": "2026-12-16T09:46:52+07:00", "completed_at": null, "cancelled_reason": null }
```

Placement `status` follows the lifecycle: `pending`, `under_review`, `approved`, `rejected`, `assigned`, `in_progress`, `completed` or `cancelled`. `status_label` is the translated label to display.

## Programs and applications (students)

| Method | Path | Body / query | Response |
|---|---|---|---|
| GET | `/dashboard` | | `{name, stats, next_meeting}` |
| GET | `/programs` | `q?`, `type?` = full_time or part_time | Programs open for applications, each with `has_applied` |
| GET | `/programs/{id}` | | Details, `slots_left`, `accepting`, company and `my_application`. Draft and closed programs return 404 unless the student applied |
| POST | `/programs/{id}/apply` | | 201. 422 if the program is full or closed, or the student already applied |
| GET | `/applications` | | `{counts, items}`. `status` is pending, approved, rejected or completed; `lifecycle_status` is the exact status; `can_withdraw` |
| POST | `/applications/{id}/cancel` | `reason?` | Withdraws an application that is still pending or under review |

## Attendance

| Method | Path | Who | Body / query | Response |
|---|---|---|---|---|
| GET | `/attendance` | both | `placement?`, `from?`, `to?`, `page?` | Paginated shifts plus `totals: {days, hours, open}` |
| POST | `/attendance/{placement}/punch` | student | `action` = in or out | The shift. One shift per Cambodia calendar day |
| GET | `/attendance/{placement}/code` | supervisor | | `{action, url, expires_at}`. Show `url` as a QR code; it expires after 5 minutes |
| POST | `/attendance/scan` | student | `url` (the scanned QR content) | The shift, `method: "qr"`. 422 if the code is invalid, expired or used for today |
| PUT | `/attendance/{id}` | supervisor | `check_in` (HH:MM), `check_out?`, `note` (required reason) | The corrected shift, `corrected: true` |

## Weekly and final reports

| Method | Path | Who | Body / query | Response |
|---|---|---|---|---|
| GET | `/reports` | both | Student: `type` = weekly (default) or final. Supervisor: `type?`, `status?`, `placement?`, `page?` | Student: all their reports of that type. Supervisor: submitted reports of their students, pending first, paginated |
| GET | `/reports/{id}` | both | | The report with `thread` (decisions, comments, resubmissions), `can_review` and `can_resubmit` |
| POST | `/reports` | student | `type`, `notes?`, `submit` (false keeps a draft), `registration_id?` | 201 with the report. Give `registration_id` when the student has more than one running placement |
| PUT | `/reports/{id}` | student | `notes?`, `submit` | Edit while the report is a draft or pending |
| POST | `/reports/{id}/resubmit` | student | `notes` | Sends a rejected report for review again |
| POST | `/reports/{id}/comment` | both | `comment` | 201 with the thread entry; notifies the other side |
| POST | `/reports/{id}/review` | supervisor | `status` = approved or rejected, `feedback?` | The report. 422 if it isn't pending |

**Report `status` differs by role**, so that the app version already installed keeps working:

- For **students**, `status` is `draft` or `submitted`, and **`review_status`** holds the review state (`draft`, `pending`, `approved` or `rejected`). `period_label` is a Khmer date range.
- For **supervisors**, `status` is the review state, and `student` is included.

## Documents

| Method | Path | Who | Body / query | Response |
|---|---|---|---|---|
| GET | `/documents` | both | `placement?`, `status?` (submitted, verified or rejected), `kind?`, `page?` | Paginated documents plus `kinds` (key and label) for the upload form |
| POST | `/documents` | both | multipart `registration_id`, `kind`, `file` (PDF, DOC, DOCX, JPG or PNG, up to 5 MB) | 201 with the document |
| GET | `/documents/{id}/download` | both | | The file |
| POST | `/documents/{id}/review` | supervisor | `status` = verified or rejected, `reason?` | The document; the student is notified |
| DELETE | `/documents/{id}` | both | | The uploader may remove their own document until it is verified |

## Schedule

| Method | Path | Who | Body / query | Response |
|---|---|---|---|---|
| GET | `/schedule` | both | `from?` (default today), `to?` (default 60 days on), `placement?` | `items` (meetings and deadlines, soonest first) and `program_ends` |
| POST | `/schedule` | supervisor | `registration_id`, `kind` = meeting or deadline, `title`, `topic?`, `starts_at`, `ends_at?` as `YYYY-MM-DDTHH:MM` Cambodia time | 201; the student is notified |
| DELETE | `/schedule/{id}` | supervisor | | Cancels the event; the student is notified |

## Evaluations and certificates

| Method | Path | Who | Body / query | Response |
|---|---|---|---|---|
| GET | `/evaluations` | both | `placement?` | `pass_mark` and evaluations with `grade` (0–100), `band` (A–F), `passed` and per-criterion `scores` |
| GET | `/evaluation-criteria` | supervisor | | The active criteria, each with `max_score` and `weight` |
| POST | `/evaluations` | supervisor | `registration_id`, `notes`, `scores: {criterion_id: score}` (0 to max_score, one decimal) | 201. The grade is the weighted share of the maximum scores |
| GET | `/evaluation` | student | | The latest evaluation in the first app version's shape (scores out of 5) and upcoming meetings |
| GET | `/certificates` | both | | Certificates with `serial`, `valid`, issue details and `verify_url` |
| GET | `/certificates/{id}` | both | | One certificate. Open `verify_url` in a browser to show or check it |

## Messages, notifications and announcements

| Method | Path | Who | Body | Response |
|---|---|---|---|---|
| GET | `/contacts` | both | | People the user may message (administrators plus their supervisor or students), with `unread` counts |
| GET | `/messages/{contactId}` | both | `?after=<id>` for newer messages only | The conversation (up to 100 messages); marks the contact's messages read |
| POST | `/messages` | both | `body`, `to_user_id?` (default: an administrator) | 201 `{id}`. 60 a minute |
| GET | `/notifications` | both | | `unread` and the latest 50 |
| POST | `/notifications/read` | both | | Marks all read |
| POST | `/notifications/{id}/read` | both | | Marks one read |
| GET | `/announcements` | both | `page?` | Published announcements for everyone or for the user's role |

## Compatibility with the installed app

The first app version uses `/login`, `/register`, `/logout`, `/dashboard`, `/programs`, `/programs/{id}/apply`, `/applications`, `/profile`, `/profile/cv`, `/reports`, `/evaluation`, `/messages` and `/notifications`. These keep their paths and fields; new fields were only added. Two error-related changes affect it:

- Every error now includes `code`, and 403 and 404 errors now have a readable `message` (they were empty).
- Sign-in messages follow `Accept-Language` (Khmer by default, as before).
