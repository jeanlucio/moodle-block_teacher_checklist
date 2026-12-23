# Changelog — Teacher Checklist

All notable changes to this project will be documented in this file.

---

## [v1.3.5] — 2026-12-23

### Fixed

- **Completion warnings that could not be solved** — no activity is reported as
  missing completion tracking when completion is disabled for the whole site, and
  activities that do not support completion, such as subsections and question
  banks, are left out.
- **Old checklist after a restore** — restoring over a course and deleting its
  content first now removes the previous checklist items too, including manual
  tasks, and takes the automatic scan setting from the backup.
- **Invalid requests accepted** — the service that updates an item now rejects
  values that the checklist screens never send.
- **Duplicated requests** — when the block was also shown on the full checklist
  page, each action was sent to the server twice.
- **Privacy requests on large sites** — the checklist table is now indexed by
  user.

## [v1.3.4] — 2026-12-14

### Fixed

- **Links that opened the wrong page** — links of automatic items now keep
  every parameter. The "awaiting grading" link opens the assignment's grading
  table instead of its main page, and after editing an activity from the
  checklist the teacher returns to that activity instead of the course page.
- **Screen readers reading item titles twice** — the item icon is now
  decorative, so a screen reader reads each title once, without HTML entities
  such as "amp" in names that contain "&".
- **Unused Dashboard permission** — the block can only be added to course
  pages, so the "Add a new Teacher Checklist block to Dashboard" capability,
  which had no effect, was removed from the role definitions.

## [v1.3.3] — 2026-10-19

### Fixed

- **Wrong "awaiting grading" counts** — pending assignment submissions now
  follow Moodle's own rule: only the latest attempt of an active participant
  counts, a submission edited after it was graded is pending again, and a team
  assignment no longer keeps a "High" alert after every member is graded. A
  teacher's own quiz previews are no longer reported as attempts awaiting
  manual grading.
- **Automatic-scan switch lost on restore** — turning the automatic scan off
  is now part of the course backup, so a restored or duplicated course keeps
  it off. A destination course that already has its own setting keeps it.
- **Privacy requests affecting other teachers** — a manual item keeps its
  author when a colleague marks it as done, and erasing a teacher deletes only
  the manual items that teacher wrote. Ignored issues and the scan switch are
  course-wide state, so they are kept for the other teachers.
- **Privacy metadata** — every column of the checklist table is now declared
  in the privacy registry, including the ones already present in data exports.
- **Untranslated button** — the dialog shown when a bulk action has no
  selected items now uses Moodle's translated "OK" label.
- **Misleading help text** — the dashboard help and the documentation no
  longer promise that a manual item turns into a link to an activity, and the
  access control is described as `moodle/course:update`.

### Changed

- The full documentation moved to a GitHub Pages site in English and
  Portuguese; the README keeps the essentials.

## [v1.3.2] — 2026-09-25

### Confirmed
- Tested and confirmed compatible with Moodle 5.3.

## [v1.3.1] — 2026-07-03

### Fixed

- **Checklist items left behind after course deletion** — the table is keyed
  by `courseid` rather than block instance, which is correct (removing the
  block from a page must not wipe the checklist), but nothing cleaned it up
  when the course itself was deleted. An event observer now removes a
  course's checklist items when it is deleted, reusing the same logic
  already used for GDPR deletion requests.
- **Unlocalised status in GDPR export** — the exported item status
  (Done/Ignored/Pending) is now translated through `get_string()` instead of
  hardcoded English, so a data export respects the user's active language.

---

## [v1.3.0] — 2026-06-16

### Added

- **Public API for seeding manual items from other plugins** —
  `block_teacher_checklist\local\external_tasks::replace()` lets a companion
  plugin provision a list of manual checklist items into a course. Items are
  tagged with the requesting component in the `subtype` column, so the source
  plugin can replace its own set without touching items the teacher added by
  hand. Used by `local_virtuallab` to push a shared task list into every lab.

---

## [v1.2.3] — 2026-06-16

### Fixed

- **PHP 8.1+ deprecation on courses with no summary** — `strip_tags()` was
  called directly on `course->summary`, which is `null` for courses created
  without a summary (a valid value per the core schema). The value is now
  cast to string before stripping tags.

---

## [v1.2.2] — 2026-05-17

### Fixed

- **All-clear alert visible alongside pending items** — the alert had a
  hardcoded `d-flex` and a conditional `d-none` on the same element; in both
  Bootstrap 4 and 5, `d-flex` wins because it appears later in the compiled
  stylesheet. Only one display utility is now applied at a time.

---

## [v1.2.1] — 2026-05-14

### Added

- Plugin icon (`pix/icon.svg`).

---

## [v1.2.0] — 2026-05-14

### Improved

- **Block compact view — instant item removal** — ignoring or marking an item
  as done in the block sidebar now fades it out immediately, without briefly
  showing the restore button first.
- **Block compact view — dynamic list refill** — when an item is removed, the
  next hidden item slides into the visible area automatically.
- **Block compact view — live counter** — the "and N more…" label decrements
  as items are dismissed; it hides itself when the count reaches zero. When
  all items are resolved the all-clear message appears without a page reload.

### Fixed

- **Hidden items on first render** — `array_filter` preserved non-contiguous
  array keys from the merged auto+manual issues list, causing the renderer to
  apply `d-none` to visible items instead of only the overflow ones.

---

## [v1.1.0] — 2026-05-03

### Fixed

- **Bootstrap 4 / Moodle 4.5 compatibility** — toggle switch and bulk
  checkboxes now use `position-static m-0` to neutralise Bootstrap 4's
  `position: absolute` on `.form-check-input`, preventing them from
  overlapping adjacent text.
- **Tabs not switching in Moodle 4.5** — added `data-toggle` / `data-target`
  alongside `data-bs-toggle` / `data-bs-target` on all tab buttons and the
  collapse link so Bootstrap 4 and Bootstrap 5 both respond correctly.
- **Completion tracking false positives** — `scan_completion_disabled()` now
  returns no issues when the course has `enablecompletion = 0`; the teacher
  cannot configure per-activity completion in that case.
- **Bulk "Marcar como Feito" acting on auto items** — the action is now
  filtered to manual items only (`data-markable`); auto items are not sent
  to the server and are not removed from the screen.
- **Badge text colour** — explicit `text-white` on `bg-danger`/`bg-success`
  and `text-dark` on `bg-secondary` ensure correct contrast in both Bootstrap
  versions.

### Improved

- **Real-time tab updates** — checklist items now move instantly to the
  correct tab (Pending / Done / Ignored) after any action without requiring
  a page reload. Action buttons, `bg-light` styling, badge counts, and
  empty-state messages are all updated in-place.
- **Bulk action counts** — each bulk button now shows the number of items
  it will affect in parentheses, e.g. "Marcar como Feito (1) / Ignorar (3)".
  The "Marcar como Feito" button is hidden when no markable item is selected.
- **Plugin name (pt_BR)** — renamed from "Lista de Verificação do Professor"
  to "Checklist do Professor" for natural Brazilian usage.

### Tests

- `test_scan_completion_disabled_does_not_flag_news_forum` strengthened to
  explicitly enable course-level completion, ensuring the guard is the real
  reason the forum is not flagged.
- New: `test_scan_completion_issues_skipped_when_course_completion_off`
- New: `test_scan_detects_activity_without_completion_when_course_enabled`

---

## [v1.0.0] — 2026-04-26

First public release.

### Automatic checks (9 total)

1. **Course visibility** — flags courses hidden from students.
2. **Course summary** — flags courses with no summary or description.
3. **Course end date** — flags courses with no end date configured.
4. **Gradebook** — flags courses with no grade items configured.
5. **Assignments** — flags missing due date, missing description, and submissions awaiting grading.
6. **Quizzes** — flags quizzes with no questions, no time limit or close date, and attempts awaiting manual grading.
7. **Forums** — flags forums with no discussion topics and forums with no description. The built-in Announcements forum is excluded from both checks.
8. **Completion tracking** — flags visible activities with completion tracking disabled.
9. **Empty sections** — flags visible course sections with no content.

### Manual items

- Teachers can add custom tasks via a free-text field on the dashboard.
- If the task title matches an existing activity name, a link is created automatically.
- Manual items are preserved during course backup and restore.

### Status management

- Each item (automatic or manual) can be marked as **Done**, **Ignored**, or restored to **Pending**.
- Bulk actions allow updating multiple items at once.
- Automatic scanning can be toggled off to use the block as a pure manual checklist.

### Technical

- Full Privacy API implementation (data export and deletion).
- Backup and restore support for manual items.
- AMD JavaScript module (`block_teacher_checklist/actions`).
- Moodle External API for status toggling via AJAX.
- PHPUnit test suite covering all automatic checks.
- CI pipeline tested against Moodle 4.5, 5.0, 5.1, and 5.2.
