# Step 08 — Learning & safety instructions

> **Goal:** Trainers create and publish courses and learning paths in minutes (with AI help from approved documents), assign them to the right audience with due dates, and prove recurring safety instructions (Unterweisungen) and valid qualifications with audit-ready evidence — while employees learn on any device, including read-aloud, and managers see only their own team.
> **Why now:** Knowledge (Step 06) provides approved source documents and the AI platform (Step 07) provides the gateway, safety rules and eval harness that course generation needs. Learning and recurring Unterweisungen are a core pilot value for German SMBs and must exist before Assessments (Step 09) and the pilot release (Step 10).
> **Prerequisites:** Steps 00–07 ✅ · Master check passed
> **Modules touched:** Learning (new), Knowledge (source documents, read facade), AI (new skills), Files, Organisation (audiences, managers), Notification, Dashboard (Unified Inbox, widgets), Search, Audit
> **Ideas included:** I-10 (Unterweisungen with evidence export) · I-11 (qualification & certificate tracking, first part) · I-22 (course from document) · I-04 (read aloud) · I-15 (works-council sheet for Learning)
> **Module spec:** [05-modules/learning.md](../05-modules/learning.md) (written at kickoff)

---

## Scope

**In scope**

- Course catalogue with courses, modules (sections) and lessons; lesson types: text (rich text), video (link/embed), PDF (from Files or Knowledge), embed (allowlisted providers)
- Course lifecycle: draft → in review → published → archived, with course versions (a published course is never edited in place)
- Learning paths (ordered courses, optional/mandatory steps)
- Assignments by audience (tenant, department, team, location, role, individual) with due dates, mandatory/optional flag and automatic assignment of new audience members
- Reminders before and after due dates; Unified Inbox items and dashboard widget "Meine Schulungen"
- Learner progress per lesson and course, resume where left off, completion records
- Unterweisungen (I-10): recurring instructions (e.g. yearly) with topic category, acknowledgement ("unterwiesen und verstanden"), optional instructor confirmation for in-person sessions, proof archive and evidence PDF export (to be reviewed)
- Qualification & certificate tracking (I-11): qualification types, holder records with issue and expiry date, evidence upload, expiry reminders at 90/30/7 days, team matrix, link to the training that renews a qualification
- AI course-from-document (I-22): approved Knowledge document → proposed course outline, lessons and 5 knowledge-check questions as a draft for human review
- Read aloud (I-04) for lessons via the browser speech API
- Trainer reports with privacy: managers see their own team only; tenant-wide reports need an explicit permission
- Completion certificates (PDF) with verification code

**Out of scope (deferred)**

- Exams, question banks, scored quizzes, pass marks → Step 09 (Step 08 knowledge checks are unscored self-checks only)
- Video upload, transcoding and self-hosted streaming; server-side TTS voices; AI streaming → Step 13
- Full HR qualification records, medical-check workflows, contracts → Step 22 (Step 08 stores validity dates only)
- Qualification requirements per shift position → Step 21
- Customer/external learners in the portal → Step 17
- SCORM/xAPI import/export → TODO(decision), not before Step 28
- Automation rules on learning events and custom report builder → Step 27

## Deliverables

1. `src/Learning` module (Domain/Application/Infrastructure/UI) registered with `FeatureEntitlements`, Deptrac rules and a reviewed module spec.
2. API under `/api/v1/learning/...` (courses, versions, lessons, paths, assignments, progress, instructions, qualifications, certificates, reports) in `openapi.json`.
3. Learning UI: catalogue, course player, course editor, path editor, assignment wizard, "Meine Schulungen", Unterweisungen admin + evidence export, qualification matrix, trainer reports.
4. AI skill `learning.course_from_document` with eval set and review workflow.
5. PDF generation for completion certificates and Unterweisung evidence exports.
6. Demo content in "Muster Maschinenbau GmbH": courses "Gabelstapler-Grundlagen" and "Datenschutz für alle", Unterweisung "Brandschutz Werk 2 (jährlich)", qualifications "Staplerschein", "Ersthelfer:in", "Brandschutzhelfer:in".

---

## Checklist

### P — Product & spec

- [ ] S08-P01 Module spec [learning.md](../05-modules/learning.md) written and reviewed: personas (learner, trainer/author, manager, safety officer, tenant admin), user stories, acceptance criteria, permissions, data model, retention, events, AI skills, risks.
- [ ] S08-P02 Permission catalogue seeded into role templates: `learning.course.read`, `learning.course.create`, `learning.course.edit`, `learning.course.publish`, `learning.course.archive`, `learning.path.manage`, `learning.assignment.manage`, `learning.instruction.manage`, `learning.instruction.evidence.export`, `learning.qualification.read`, `learning.qualification.manage`, `learning.certificate.issue`, `learning.report.team`, `learning.report.tenant`, `learning.settings.manage`.
- [ ] S08-P03 Course and Unterweisung lifecycles documented as state diagrams (draft, in_review, published, archived; instruction cycle open → due → overdue → completed) with allowed transitions, actors and side effects.
- [ ] S08-P04 Unterweisung model agreed with a safety officer persona: recurrence (default 12 months), topic categories (Arbeitsschutz, Brandschutz, Datenschutz, IT-Sicherheit, custom), content of the evidence export; legal adequacy of digital acknowledgement marked "(to be reviewed)".
- [ ] S08-P05 Qualification model defined: type (name, default validity months, renewal course link), holder record (issued on, valid until, issuer, evidence file); explicitly **no** medical findings — for G25 only the validity date is stored.
- [ ] S08-P06 Record of processing for Learning (progress, completions, acknowledgements, qualifications) with purpose, legal-basis placeholder (to be reviewed), retention and recipients; works-council information sheet (I-15) generated, stating that no time-on-page or individual ranking is collected.
- [ ] S08-P07 Default retention proposed per data class (progress of archived courses, Unterweisung evidence, expired qualifications, certificates) and marked `TODO(decision)` pending legal review.

### B — Backend

- [ ] S08-B01 Entities with `TenantOwned`, UUIDv7 and tenant-first indexes: `Course`, `CourseVersion`, `CourseModule`, `Lesson`, `LearningPath`, `LearningPathItem`, `Assignment`, `AssignmentTarget`, `Enrolment`, `LessonProgress`, `Completion`, `Instruction`, `InstructionCycle`, `InstructionAcknowledgement`, `QualificationType`, `Qualification`, `Certificate`.
- [ ] S08-B02 Course CRUD and versioning: `POST /api/v1/learning/courses`, `POST /api/v1/learning/courses/{id}/versions`; publishing freezes a `CourseVersion`; enrolled learners stay on their version unless the trainer marks the change "re-learning required".
- [ ] S08-B03 Lessons: `POST /api/v1/learning/course-versions/{id}/lessons` with type `text` (Tiptap JSON + sanitised HTML), `video` (URL), `pdf` (Files ID or Knowledge item ID, access re-checked at read time), `embed` (provider allowlist: YouTube-nocookie, Vimeo, Microsoft Stream; others 422 `learning.lesson.embedNotAllowed`).
- [ ] S08-B04 Lifecycle via Symfony Workflow (`submit`, `approve`, `reject` with reason, `publish`, `archive`); illegal transitions return 409 `learning.course.invalidTransition`; optional four-eyes per tenant setting.
- [ ] S08-B05 Learning paths: `POST /api/v1/learning/paths` with ordered items, mandatory/optional flag and optional sequential unlock; cycles and archived courses rejected (422).
- [ ] S08-B06 Assignments: `POST /api/v1/learning/assignments` (course or path, audience via Organisation audience resolver, due date absolute or "N days after assignment", mandatory flag); new audience members are enrolled automatically by an `AudienceMembershipChanged` listener.
- [ ] S08-B07 Progress: `PUT /api/v1/learning/enrolments/{id}/lessons/{lessonId}/progress` (states `not_started`, `in_progress`, `completed`; idempotent); course completes when all mandatory lessons are completed; `Completion` stores version ID and timestamp only (no time-on-page tracking).
- [ ] S08-B08 Reminders job `SendLearningReminders` on the cron tick: 7 days before, on the due date, and weekly when overdue (max 3), batched so each run stays under 45 s; respects user notification preferences and quiet hours.
- [ ] S08-B09 Unterweisungen: `POST /api/v1/learning/instructions` (topic, content as course or lesson, audience, recurrence months, instructor required flag); `GenerateInstructionCycles` job opens a new cycle per person before the previous acknowledgement expires.
- [ ] S08-B10 Acknowledgement: `POST /api/v1/learning/instruction-cycles/{id}/acknowledgements` only after all content lessons are completed; stores membership, content version, timestamp, method (`self`, `instructor_confirmed`) and instructor membership; idempotent and immutable.
- [ ] S08-B11 In-person sessions: instructor records attendance for a list of participants (`POST /api/v1/learning/instructions/{id}/sessions`); each participant still confirms individually or the instructor confirms with a documented reason.
- [ ] S08-B12 Evidence PDF export `POST /api/v1/learning/instructions/{id}/evidence-exports` (filters: period, location, department) generated as a chunked job; PDF contains topic, content version, per-person date and method, open/overdue list, generated-at and a SHA-256 checksum; format "to be reviewed".
- [ ] S08-B13 Qualifications: `POST /api/v1/learning/qualification-types`, `POST /api/v1/learning/qualifications` (holder, issued on, valid until, evidence file via Files); completing a linked renewal course proposes a renewed record that a manager with `learning.qualification.manage` confirms.
- [ ] S08-B14 Expiry job `CheckQualificationExpiry` sends reminders at 90, 30 and 7 days to holder and responsible manager, and marks expired records; each threshold fires exactly once per record (idempotency key).
- [ ] S08-B15 Team matrix endpoint `GET /api/v1/learning/qualification-matrix?teamId=` returns people × qualification types with status `valid`, `expiring`, `expired`, `missing`; scope restricted server-side to the caller's managed teams unless `learning.report.tenant`.
- [ ] S08-B16 Trainer reports `GET /api/v1/learning/reports/assignments/{id}`: completion rate, overdue count, per-person status for authorised viewers; manager scope = own team only (via Organisation `ManagerScope`); CSV export rate-limited.
- [ ] S08-B17 Completion certificates: PDF generated on completion when the course has "certificate" enabled, containing name, course title, version, date, validity and a verification code; `GET /api/v1/learning/certificates/{code}/verify` returns only valid/invalid + course title (no personal data) to authenticated users of the same tenant.
- [ ] S08-B18 `LearningSearchProvider` registered for published courses the user may read; archived and draft courses never indexed.
- [ ] S08-B19 Domain events via outbox: `CoursePublished`, `CourseArchived`, `LearningAssigned`, `CourseCompleted`, `InstructionAcknowledged`, `InstructionOverdue`, `QualificationExpiring`, `QualificationExpired`, `CertificateIssued`.
- [ ] S08-B20 All lists (catalogue, assignments, report rows, matrix, cycles) use cursor pagination, allowlisted sort/filter fields and pass query-count assertions (no N+1 on matrix with 200 people × 15 types).

### F — Frontend & design

- [ ] S08-F01 Navigation entry "Lernen" with routes for catalogue, course player, "Meine Schulungen", editor, paths, Unterweisungen, qualifications and reports; hidden when the entitlement is off.
- [ ] S08-F02 Course player: module/lesson sidebar, progress bar with text equivalent ("3 von 8 Lektionen"), resume button, next/previous with keyboard; video/embed behind a two-click consent placeholder with provider name.
- [ ] S08-F03 Read aloud (I-04): "Vorlesen" button on text lessons using `SpeechSynthesis` with de-DE/en voice selection, pause/resume, speed control, current-sentence highlight; hidden with explanation when the browser has no voice.
- [ ] S08-F04 Course editor: drag-and-drop lesson ordering with keyboard alternative (move up/down buttons + live region announcements), lesson type picker, preview as learner, autosave and 409 conflict dialog.
- [ ] S08-F05 Assignment wizard (`AudiencePicker`, due date, mandatory flag) with live member count and "Wer erhält diese Schulung?" summary before confirm.
- [ ] S08-F06 "Meine Schulungen" view and dashboard widget: due soon, overdue, completed, certificates; Unified Inbox items for assignments, Unterweisungen and expiring qualifications.
- [ ] S08-F07 Unterweisung flow: content → "Ich wurde unterwiesen und habe den Inhalt verstanden" confirmation enabled only after all lessons are completed; success state with date of next due cycle.
- [ ] S08-F08 Qualification matrix: accessible table (row/column headers, status as icon + text, not colour only), sticky first column, filters by team/location/type, mobile card fallback at 360 px.
- [ ] S08-F09 Trainer report screens: per-assignment progress, overdue list with "Erinnerung senden" action, no rankings, no time-spent columns; permission-limited state explains "Sie sehen nur Ihr Team".
- [ ] S08-F10 All screens implement the five states (skeleton, helpful empty state, recoverable error, success, permission-limited `PermissionNotice`).
- [ ] S08-F11 Translation namespace `learning` (de + en) complete; long compounds checked ("Unterweisungsnachweis", "Qualifikationsablauf", "Brandschutzhelferin").
- [ ] S08-F12 Storybook stories for `CoursePlayer`, `LessonList`, `ReadAloudControl`, `QualificationMatrix`, `InstructionConfirm`, `AiDraftReviewPanel` in all states, light and dark.

### A — AI

- [ ] S08-A01 Skill `learning.course_from_document` registered in the AI skills registry (version, prompt template, JSON output schema: outline, lessons, 5 knowledge-check questions with source references, permission `learning.course.create`, risk class "draft-only").
- [ ] S08-A02 Source is limited to published, non-`ai_excluded` Knowledge items the trainer can read (permission prefilter via `KnowledgeFacade`); chunked generation per section so each job stays under 45 s.
- [ ] S08-A03 Output is always a `draft` course labelled "KI-Entwurf" with per-lesson source citations (page/section); nothing publishes without a human `publish` action and the reviewer must open each AI lesson before submitting (G20, G25).
- [ ] S08-A04 Eval set ≥ 30 synthetic German work instructions: faithfulness to source, citation precision 100 %, no invented safety rules, injection success 0 (hidden instructions in source), permission leakage 0; gate runs in CI with recorded cassettes.
- [ ] S08-A05 Budget and degraded state: when AI is off, over budget or unavailable, trainers can still build courses manually; the UI shows the reason.

### S — Security & privacy

- [ ] S08-S01 Cross-tenant tests for every new resource: course, version, lesson, path, assignment, enrolment, progress, instruction, cycle, acknowledgement, evidence export, qualification type, qualification, certificate, report and matrix endpoints return 404 for another tenant's IDs.
- [ ] S08-S02 Permission tests: every endpoint returns 403 without its permission; a manager requesting another team's report or matrix gets 403, and the response never reveals member names.
- [ ] S08-S03 PDF lessons sourced from Knowledge re-check Knowledge read access at view time; a learner without access sees "Quelle nicht verfügbar" instead of the file.
- [ ] S08-S04 `#[PersonalData]` tags on progress, completion, acknowledgement, qualification and certificate fields; GDPR export includes them; retention jobs anonymise or delete per configured rule and log counts only.
- [ ] S08-S05 Qualification evidence files stored privately with authorised download only; no health data fields exist (schema test asserts G25 record has no free-text medical field).
- [ ] S08-S06 Audit events (no content payloads): course publish/archive, assignment create/cancel, Unterweisung acknowledgement, instructor confirmation, evidence export, qualification create/edit/renew/delete, certificate issue/revoke, report export.
- [ ] S08-S07 No surveillance (G17): no time-on-page, no idle tracking, no individual productivity scoring; verified by schema review and a test that progress payloads contain only lesson state.
- [ ] S08-S08 Embed allowlist and CSP `frame-src` restricted to the allowlisted providers; rich-text XSS suite passes on lessons.

### T — Tests

- [ ] S08-T01 Unit tests: lifecycle transitions, completion rule, due-date calculation, recurrence cycle generation, reminder thresholds (90/30/7 exactly once), matrix status computation.
- [ ] S08-T02 API tests for every endpoint: 2xx, 422 with field paths, 401, 403, 404, cross-tenant 404, 409 for invalid transitions and stale versions.
- [ ] S08-T03 Integration test: audience change auto-enrols a new team member and creates an Inbox item; removed members' open enrolments are closed, completions kept.
- [ ] S08-T04 Evidence PDF test: generated from synthetic data, contains expected rows and checksum, completes as chunked job for 500 people under 45 s per job.
- [ ] S08-T05 Component tests for course player, read-aloud control (mocked `SpeechSynthesis`), drag-and-drop keyboard alternative, matrix table, AI draft review panel (all five states).
- [ ] S08-T06 Playwright E2E tagged `@step-08`: trainer generates course from document → reviews → publishes → assigns to "Werk 2" → learner completes → certificate issued; Unterweisung acknowledgement → evidence export downloaded.
- [ ] S08-T07 axe passes on all learning routes; visual regression baselines (light/dark, 360/1440 px) for player, matrix, editor; mutation score on `Learning/Domain` ≥ 80 %.

### O — Ops & DevOps

- [ ] S08-O01 PDF library chosen and verified on All-Inkl (memory 128 MB, fonts with umlauts embedded); decision recorded in ADR-0002 notes.
- [ ] S08-O02 Reminder, cycle and expiry jobs run on the staging cron tick; queue lag p95 < 2 min with 500 synthetic learners.
- [ ] S08-O03 Demo tenant seed extended (courses, path, Unterweisung, qualifications incl. one expiring in 25 days and one expired); seed idempotent.
- [ ] S08-O04 Migrations reviewed with `EXPLAIN` on matrix, report and "Meine Schulungen" queries; tested on a copy of the staging schema.

### D — Docs

- [ ] S08-D01 Module spec [learning.md](../05-modules/learning.md) final; [module map](../02-architecture/module-map.md) updated (Learning dependencies, facade for Assessment and People); [glossary](../00-product/glossary.md) extended (Course/Kurs, Learning path/Lernpfad, Unterweisung, Qualification/Qualifikation, Evidence export/Nachweisexport).
- [ ] S08-D02 `openapi.json` regenerated; generated TS client has no drift.
- [ ] S08-D03 `CHANGELOG.md` updated and [PROGRESS.md](./PROGRESS.md) set to the gate state.
- [ ] S08-D04 User help texts (de + en): "Kurs aus Dokument erstellen", "Unterweisung einrichten und nachweisen", "Qualifikationen im Blick behalten"; AI skill card for `learning.course_from_document` in the AI docs.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-08`.

- [ ] S08-R01 All learning endpoints return 404 for another tenant's IDs and 403 without the named permission.
- [ ] S08-R02 A manager sees reports and the qualification matrix of their own team only; other teams return 403.
- [ ] S08-R03 A new member of an assigned audience is enrolled automatically and receives an Inbox item.
- [ ] S08-R04 An Unterweisung cannot be acknowledged before all content lessons are completed; acknowledgements are immutable.
- [ ] S08-R05 A new Unterweisung cycle opens before the previous acknowledgement expires.
- [ ] S08-R06 Qualification reminders fire exactly once at 90, 30 and 7 days before expiry.
- [ ] S08-R07 The evidence PDF export contains every audience member with status and a valid checksum.
- [ ] S08-R08 AI course-from-document output is always a labelled draft with citations; the eval gate shows 0 injections and 0 permission leaks.
- [ ] S08-R09 Progress payloads contain no time-on-page or tracking data.
- [ ] S08-R10 Disabling the Learning entitlement hides navigation, widgets, search results and Inbox items and returns 404 on the API.

## Demo script

1. As trainer Petra Schneider (synthetic), open "Betriebsanweisung Gabelstapler.pdf" in Knowledge and click "Kurs daraus erstellen"; show the AI draft with citations and the "KI-Entwurf" label.
2. Edit one lesson, reorder lessons by keyboard, add a video embed, submit; approver Jonas Weber publishes.
3. Assign the course to location "Werk 2", mandatory, due in 14 days; show the live member count.
4. As learner Ayşe Demir, open "Meine Schulungen", use "Vorlesen" on a lesson, complete the course and download the certificate.
5. As safety officer, create the yearly Unterweisung "Brandschutz Werk 2"; Ayşe acknowledges; export the evidence PDF.
6. As team lead, open the qualification matrix: one "Staplerschein" expiring in 25 days, one expired; try another team's matrix URL: 403.
7. Show the audit log entries for publish, acknowledgement and evidence export.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed, including cross-tenant and permission suites for all Learning resources.
- A trainer can go from an approved document to a published, assigned course with human review in under 15 minutes (demo timing).
- Unterweisung evidence and qualification status can be exported for a synthetic audit.

## Open questions

- `TODO(decision)` Is a digital self-acknowledgement sufficient evidence for Unterweisungen under §12 ArbSchG / DGUV Vorschrift 1, or is an instructor confirmation or signature required for some topics? (to be reviewed)
- `TODO(decision)` Evidence PDF format and mandatory fields (to be reviewed with a Fachkraft für Arbeitssicherheit).
- `TODO(decision)` Retention periods for Unterweisung evidence, completions and expired qualifications (to be reviewed legally).
- `TODO(decision)` PDF generation library on shared hosting (e.g. dompdf vs. TCPDF) — quality, memory, font embedding.
- `TODO(decision)` Read aloud: browser voices only, or a server-side EU TTS provider after Step 13?
- `TODO(decision)` Is SCORM/xAPI import needed by pilot customers, and if so in which step?
