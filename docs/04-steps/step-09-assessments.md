# Step 09 — Exams & assessments

> **Goal:** Trainers build fair, accessible exams from a reusable question bank, link them to courses, and get deterministic, explainable scores, pass/fail results and certificates — without any surveillance of learners and with AI only as a reviewed drafting aid.
> **Why now:** Learning (Step 08) provides courses, completions and certificates. Exams close the training loop that pilot customers need for proof of competence before the pilot release (Step 10), and the question-drafting skill reuses the AI gateway and eval harness from Step 07.
> **Prerequisites:** Steps 00–08 ✅ · Master check passed
> **Modules touched:** Assessment (new), Learning (course link, completion, certificates via facade), AI (new skill), Knowledge (source references), Notification, Dashboard (Unified Inbox), Audit
> **Ideas included:** I-22 (quiz questions part: AI drafts reviewed by a human) · I-15 (works-council sheet for Assessment)
> **Module spec:** [05-modules/assessment.md](../05-modules/assessment.md) (written at kickoff)

---

## Scope

**In scope**

- Question bank organised by topic, course and difficulty label, with question versions and review state
- Objective question types only: single choice, multiple choice (multi-select), true/false, ordering, matching, numeric (with tolerance)
- Exams linked to courses or learning paths (as final step) or standalone, with availability windows
- Attempts with optional time limit, server-side timer, autosave and resume after connection loss
- Randomisation of question selection (pools), question order and answer order (where meaningful)
- Deterministic scoring with documented partial-credit rules, configurable pass mark, retake policy (max attempts, cooldown)
- Result visibility policy (score only / score + correct answers / + explanations; immediately or after window closes)
- Certificates on pass via the Learning certificate service
- AI question drafting from course lessons or Knowledge documents with mandatory human review
- Accessibility: WCAG 2.2 AA exam player, extra-time accommodation per learner, no time pressure on untimed exams
- Anti-cheating without surveillance: pools, randomisation, attempt limits, server-side timing, answer keys never sent to the client

**Out of scope (deferred)**

- Free-text / short-answer questions with manual grading → TODO(decision), earliest Step 25 (forms) or a later Assessment iteration
- AI grading or AI evaluation of learning outcomes — not planned (EU AI Act classification required first, [spec §3.7](../00-product/WORKPLACE_PRODUCT_SPEC.md#37-exams-quizzes-and-assessments))
- Proctoring, webcam, microphone, screen or tab-switch tracking — never (G17)
- Offline exams on kiosk terminals → Step 19
- Exams for external customers → Step 15
- QTI import/export → TODO(decision), not before Step 26

## Deliverables

1. `src/Assessment` module (Domain/Application/Infrastructure/UI) registered with `FeatureEntitlements`, Deptrac rules (depends on Learning only via `LearningFacade`) and a reviewed module spec.
2. API under `/api/v1/assessment/...` (questions, banks, exams, attempts, results, accommodations) in `openapi.json`.
3. Assessment UI: question bank editor, exam builder, exam player, results view, trainer result report, accommodation management.
4. Scoring engine with a documented, versioned scoring specification.
5. AI skill `assessment.question_draft` with eval set and review workflow.
6. Demo content in "Muster Maschinenbau GmbH": question bank "Gabelstapler" (30 questions, all types) and exam "Staplerschein Theorie" linked to the Step 08 course.

---

## Checklist

### P — Product & spec

- [ ] S09-P01 Module spec [assessment.md](../05-modules/assessment.md) written and reviewed: personas (learner, trainer/author, reviewer, manager, tenant admin), user stories, acceptance criteria, permissions, data model, retention, events, AI skills, risks.
- [ ] S09-P02 Permission catalogue seeded into role templates: `assessment.question.read`, `assessment.question.create`, `assessment.question.edit`, `assessment.question.approve`, `assessment.exam.manage`, `assessment.exam.publish`, `assessment.attempt.take`, `assessment.result.read.team`, `assessment.result.read.tenant`, `assessment.attempt.reset`, `assessment.accommodation.manage`, `assessment.settings.manage`.
- [ ] S09-P03 Scoring specification written per question type (all-or-nothing vs. partial credit, negative marking off by default, ordering = exact or per-position, matching = per pair, numeric tolerance absolute/relative) with worked examples; versioned as `scoring-v1`.
- [ ] S09-P04 Exam lifecycle and attempt state machine documented (exam: draft, published, closed, archived; attempt: started, submitted, expired, scored, voided) with transitions and actors.
- [ ] S09-P05 Anti-cheating policy without surveillance agreed and documented: what we do (pools, randomisation, server timer, limited attempts, cooldown, delayed answer reveal) and what we never do (webcam, screen, tab focus, keystroke, IP-based flags).
- [ ] S09-P06 Record of processing for Assessment (attempts, answers, scores, accommodations) with purpose, legal-basis placeholder (to be reviewed), retention and recipients; works-council sheet (I-15) generated; accommodation data classified as sensitive (reason not stored).
- [ ] S09-P07 EU AI Act note: AI is used only to draft questions; no AI scoring or steering of educational paths (to be reviewed); recorded in the module spec.

### B — Backend

- [ ] S09-B01 Entities with `TenantOwned`, UUIDv7 and tenant-first indexes: `QuestionBank`, `Question`, `QuestionVersion`, `AnswerOption`, `Exam`, `ExamSection`, `ExamPool`, `Attempt`, `AttemptQuestion`, `AttemptAnswer`, `Result`, `Accommodation`.
- [ ] S09-B02 Question bank CRUD: `POST /api/v1/assessment/banks`, `POST /api/v1/assessment/questions` with type-specific validation (e.g. single choice exactly one correct, ordering ≥ 3 items, numeric with tolerance); edits create a new `QuestionVersion`; review state `draft → approved` required before use in a published exam.
- [ ] S09-B03 Exam builder: `POST /api/v1/assessment/exams` with sections, fixed questions and pools ("draw 10 from topic X, difficulty mixed"), pass mark (percent), time limit (optional), max attempts, cooldown, availability window, result visibility policy, optional linked course/path.
- [ ] S09-B04 Publishing freezes the exam configuration and question versions (`ExamSnapshot`); later edits create a new snapshot and never change running or past attempts.
- [ ] S09-B05 Start attempt `POST /api/v1/assessment/exams/{id}/attempts`: checks entitlement, permission, availability window, prerequisite course completion via `LearningFacade`, attempt count and cooldown; draws questions with a stored seed so the attempt is reproducible.
- [ ] S09-B06 Answer keys never leave the server during an attempt: `GET /api/v1/assessment/attempts/{id}` returns questions and shuffled option IDs only; option IDs are per-attempt opaque IDs, not the bank IDs.
- [ ] S09-B07 Autosave `PUT /api/v1/assessment/attempts/{id}/answers/{attemptQuestionId}` (idempotent, rejected after submit or expiry with 409); resume after reload or connection loss restores answers and remaining time.
- [ ] S09-B08 Server-side timer: deadline = start + time limit × accommodation factor; answers after the deadline (plus 10 s grace) are rejected; `ExpireAttempts` job auto-submits overdue attempts on the cron tick.
- [ ] S09-B09 Deterministic scoring engine (`scoring-v1`) as a pure domain service: same snapshot + answers always produce the same score; result stores score, max score, percent, passed flag, scoring version.
- [ ] S09-B10 Pass handling: on pass, `ExamPassed` event; Learning marks the linked course/path step completed and issues a certificate via `LearningFacade::issueCertificate()` when enabled.
- [ ] S09-B11 Retake policy enforced: max attempts, cooldown, "best" or "latest" result counts (exam setting); trainer with `assessment.attempt.reset` can grant one extra attempt with a mandatory reason.
- [ ] S09-B12 Result visibility: `GET /api/v1/assessment/attempts/{id}/result` returns only what the exam policy allows at that time (score only, correct answers, explanations; immediately or after the window closes).
- [ ] S09-B13 Re-scoring: when a trainer corrects an answer key after publishing, `POST /api/v1/assessment/exams/{id}/rescore` re-scores affected attempts under a new snapshot, keeps the old result as history and notifies affected learners.
- [ ] S09-B14 Accommodations: `PUT /api/v1/assessment/accommodations/{membershipId}` (extra-time factor 1.25/1.5/2.0 or unlimited, optional per exam); reason is not stored; visible only to holders of `assessment.accommodation.manage` and the learner.
- [ ] S09-B15 Trainer reports `GET /api/v1/assessment/exams/{id}/results`: pass rate, score distribution (bucketed), per-question difficulty index; per-person rows only with `assessment.result.read.team` (own team) or `.tenant`; CSV export rate-limited.
- [ ] S09-B16 Domain events via outbox: `ExamPublished`, `AttemptStarted`, `AttemptSubmitted`, `AttemptExpired`, `ExamPassed`, `ExamFailed`, `AttemptRescored`, `ExtraAttemptGranted`.
- [ ] S09-B17 All lists (questions, exams, attempts, results) use cursor pagination and allowlisted sort/filter fields; attempt start p95 < 300 ms for a 50-question exam with pools.

### F — Frontend & design

- [ ] S09-F01 Navigation: "Prüfungen" under "Lernen" (question banks, exams, results); learner sees exams inside the course player and in "Meine Schulungen".
- [ ] S09-F02 Question editor per type with live learner preview; ordering and matching editors operable by keyboard (no drag-only interactions).
- [ ] S09-F03 Exam builder: sections, pools, settings summary in plain language ("10 zufällige Fragen, 20 Minuten, bestanden ab 70 %, 3 Versuche").
- [ ] S09-F04 Exam player: one question per page with overview/jump list, "markieren für später", autosave indicator, remaining time as text and a polite live-region announcement at 5 and 1 minutes (not every second).
- [ ] S09-F05 Ordering and matching questions in the player are accessible: drag and drop plus move up/down buttons or select menus, screen-reader announcements of the new position.
- [ ] S09-F06 Pre-start screen states rules transparently: time limit (incl. personal extra time), attempts left, what happens on timeout, what is and is not monitored ("Keine Kamera-, Bildschirm- oder Tab-Überwachung").
- [ ] S09-F07 Submit confirmation lists unanswered questions; result screen shows score, pass/fail (icon + text), certificate link and feedback per visibility policy.
- [ ] S09-F08 Trainer result report: distribution chart with table alternative, per-question difficulty, "Zusätzlichen Versuch gewähren" action with reason dialog.
- [ ] S09-F09 All screens implement the five states; connection-loss state in the player keeps local answers and retries autosave.
- [ ] S09-F10 Translation namespace `assessment` (de + en) complete; player usable at 360 px and 200 % zoom; Storybook stories for all question types (edit + player) in light and dark.

### A — AI

- [ ] S09-A01 Skill `assessment.question_draft` registered (version, prompt template, JSON schema per question type, permission `assessment.question.create`, risk class "draft-only"); input = published lesson or readable Knowledge item via permission prefilter.
- [ ] S09-A02 AI drafts land in the bank as `draft` with "KI-Entwurf" label and source citation; they cannot be added to a published exam until a human with `assessment.question.approve` approves them (G20, G25).
- [ ] S09-A03 Eval set ≥ 30 synthetic German sources: answer key correct and supported by the source (≥ 95 %), exactly one correct option for single choice (100 %, schema-checked), no trick/ambiguous questions (rubric), injection success 0, permission leakage 0.
- [ ] S09-A04 AI is never used for scoring, result explanations about the person, or recommendations based on a learner's score (test asserts no AI call in the scoring and result paths).

### S — Security & privacy

- [ ] S09-S01 Cross-tenant tests for every new resource: bank, question, version, exam, snapshot, attempt, answer, result, accommodation and report endpoints return 404 for another tenant's IDs.
- [ ] S09-S02 Permission tests: every endpoint returns 403 without its permission; a learner reading another learner's attempt or result gets 404; a manager reading another team's results gets 403.
- [ ] S09-S03 Answer-key leakage tests: attempt payloads, network responses, HTML and JS bundles contain no correctness flags, explanations or bank option IDs before the policy allows it.
- [ ] S09-S04 Tamper tests: client-sent score, deadline, attempt count, accommodation factor or pass flag are ignored; answers after deadline rejected; parallel attempt start blocked by a DB unique constraint.
- [ ] S09-S05 `#[PersonalData]` tags on attempts, answers, results and accommodations; GDPR export includes them; retention job deletes or anonymises answers per rule and keeps aggregate statistics only.
- [ ] S09-S06 Audit events (no answer payloads): exam publish/close, answer-key change, rescore, extra attempt granted, attempt voided, accommodation set/removed, result export.
- [ ] S09-S07 No surveillance (G17): no webcam, microphone, screen, focus/blur, keystroke or IP-fingerprint data is collected (code review + test that attempt endpoints accept no such fields).

### T — Tests

- [ ] S09-T01 Property-based tests for the scoring engine: determinism, score bounds, partial credit per type, numeric tolerance edges, golden-file tests for `scoring-v1` worked examples.
- [ ] S09-T02 Unit tests: pool drawing with seed reproducibility, randomisation stability per attempt, retake/cooldown rules, deadline with accommodation factors.
- [ ] S09-T03 API tests for every endpoint: 2xx, 422 with field paths, 401, 403, 404, cross-tenant 404, 409 after submit/expiry.
- [ ] S09-T04 Integration test: passing a linked exam completes the course in Learning and issues a certificate; failing does not.
- [ ] S09-T05 Component tests for all question types (keyboard-only completion), timer announcements, connection-loss state, submit confirmation.
- [ ] S09-T06 Playwright E2E tagged `@step-09`: trainer approves AI-drafted questions → builds pool exam → learner with extra time takes it, reloads mid-attempt, submits → passes → certificate; second learner times out and is auto-submitted.
- [ ] S09-T07 axe passes on all assessment routes incl. the player; screen-reader manual test (NVDA + VoiceOver) of one exam recorded in the gate report; mutation score on `Assessment/Domain` ≥ 85 %.

### O — Ops & DevOps

- [ ] S09-O01 `ExpireAttempts` job runs on the cron tick; worst-case auto-submit delay documented (≤ 1 tick) and timer UX handles it.
- [ ] S09-O02 Load test on staging: 100 concurrent learners autosaving every 10 s for 20 minutes, p95 < 300 ms, no lost answers.
- [ ] S09-O03 Demo tenant seed extended (bank, exam, attempts incl. pass, fail and accommodation); seed idempotent.
- [ ] S09-O04 Migrations reviewed with `EXPLAIN` on attempt, result and report queries; tested on a copy of the staging schema.

### D — Docs

- [ ] S09-D01 Module spec [assessment.md](../05-modules/assessment.md) final incl. scoring specification; [module map](../02-architecture/module-map.md) updated (Assessment → Learning facade); [glossary](../00-product/glossary.md) extended (Question bank/Fragenpool, Attempt/Versuch, Pass mark/Bestehensgrenze, Accommodation/Nachteilsausgleich).
- [ ] S09-D02 `openapi.json` regenerated; generated TS client has no drift.
- [ ] S09-D03 `CHANGELOG.md` updated and [PROGRESS.md](./PROGRESS.md) set to the gate state.
- [ ] S09-D04 User help texts (de + en): "Prüfung erstellen", "Nachteilsausgleich einrichten", "Wie wird bewertet?"; AI skill card for `assessment.question_draft`.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-09`.

- [ ] S09-R01 All assessment endpoints return 404 for another tenant's IDs and 403 without the named permission.
- [ ] S09-R02 Scoring is deterministic: the golden-file attempts produce identical scores and pass flags.
- [ ] S09-R03 No answer key, correctness flag or explanation is sent to the client before the result policy allows it.
- [ ] S09-R04 Answers after the server deadline (incl. accommodation) are rejected; expired attempts are auto-submitted.
- [ ] S09-R05 Extra-time accommodation extends the deadline by the configured factor.
- [ ] S09-R06 Max attempts and cooldown are enforced server-side; client-sent scores or flags are ignored.
- [ ] S09-R07 AI-drafted questions cannot appear in a published exam without human approval.
- [ ] S09-R08 Passing a linked exam completes the course and issues the certificate.
- [ ] S09-R09 Attempt endpoints accept and store no surveillance data (webcam, focus, keystroke, IP fingerprint).
- [ ] S09-R10 A published exam snapshot is never changed by later edits; rescoring keeps history.

## Demo script

1. As trainer Petra Schneider (synthetic), open the Step 08 course "Gabelstapler-Grundlagen" and click "Fragen vorschlagen"; approve 4 AI drafts, reject 1, edit 1.
2. Build exam "Staplerschein Theorie": 10 questions from the pool, 20 minutes, pass mark 70 %, 2 attempts, link it to the course.
3. As admin, give learner Ayşe Demir a 1.5× extra-time accommodation; show the pre-start screen with 30 minutes and the "no surveillance" notice.
4. Ayşe answers an ordering question by keyboard, reloads the page mid-attempt (answers and time restored), submits and passes; certificate appears.
5. Learner Max Hoffmann fails, sees cooldown; trainer grants an extra attempt with a reason.
6. Show the trainer report (distribution, difficulty) and the audit log entries; open another tenant's attempt URL: 404.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed, including cross-tenant, answer-leak and tamper suites.
- Scoring is fully deterministic and documented; no surveillance data is collected.
- An exam can be completed by keyboard and screen reader alone.

## Open questions

- `TODO(decision)` Are free-text questions with manual grading needed for pilot customers, and in which step?
- `TODO(decision)` Default result visibility (score only vs. correct answers) and default retake policy per tenant.
- `TODO(decision)` Retention period for individual answers vs. results and certificates (to be reviewed legally).
- `TODO(decision)` Is exam use for qualification decisions (e.g. forklift theory) within scope of any AI Act or works-council co-determination requirements? (to be reviewed)
- `TODO(decision)` Should accommodations be per tenant-wide learner or per exam only?
