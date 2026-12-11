# Step 06 — Documents & knowledge base

> **Goal:** Employees find the right, current, approved document or knowledge page in seconds, see only what they are allowed to see, and confirm mandatory policies with a clear "what changed" view — while every document is prepared (extracted, cleaned, permission-tagged) for the AI assistant in Step 07.
> **Why now:** The AI assistant (Step 07) and Learning (Step 08) both need a trustworthy, permission-aware source of company knowledge. Building the knowledge base first means AI answers are grounded in approved content from day one, never in "whatever was uploaded" ([spec §3.4 important rule](../00-product/WORKPLACE_PRODUCT_SPEC.md#34-knowledge-and-document-management)).
> **Prerequisites:** Steps 00–05 ✅ · Master check passed
> **Modules touched:** Knowledge (new), Files, Search, Notification, Dashboard (Unified Inbox, widgets), Organisation (audiences), Audit
> **Ideas included:** I-17 (policy acknowledgement with version diff) · I-15 (works-council sheet for Knowledge)
> **Module spec:** [05-modules/knowledge.md](../05-modules/knowledge.md) (written at kickoff)

---

## Scope

**In scope**

- Documents (uploaded files) with metadata: title, description, category, tags, owner, department, language, effective date, review date, confidentiality label
- Collections (top-level knowledge spaces) and nested folders with inherited permission scopes
- Permission scopes (tenant-wide, department, team, location, role, individual) with viewer / editor / owner levels
- Document versions (upload a new file version, restore, compare metadata) and wiki page versions
- Lifecycle and approval workflow: draft → in review → approved → published → archived, plus expired (by effective-until date)
- Knowledge pages (wiki) with sanitised rich text (Tiptap), page tree, internal links and page templates
- Background text extraction for PDF, DOCX, TXT and Markdown in jobs chunked to finish **under 45 s** on shared hosting
- Hidden-text stripping and normalisation of extracted text, stored as a clean text layer ready for RAG in Step 07
- Policy acknowledgement (I-17): "I have read and understood" per version, with re-acknowledgement on major versions and a "what changed since you last confirmed" diff
- `KnowledgeSearchProvider` for global search (MySQL FULLTEXT) with server-side permission filtering
- Safe preview (PDF in-browser via pdf.js, images, TXT/Markdown, wiki pages)
- Owners, review dates, stale-content reminders and owner hand-over when an owner is deactivated
- Retention rules for archived documents, versions, extracted text and acknowledgement evidence
- Knowledge widgets ("Neu & geändert", "Zu bestätigen") and Unified Inbox items for acknowledgements and reviews

**Out of scope (deferred)**

- Embeddings, vector store, AI answers, AI summaries of documents → Step 07
- Turning documents into courses (I-22) → Step 08
- OCR for scanned PDFs and images, XLSX/PPTX text extraction, DOCX/Office preview rendering (needs LibreOffice/Tesseract) → Step 13
- Real malware scanning (ClamAV) → Step 13 (Step 06 uses the `NullScanner` + strict allowlist from Step 04)
- Real-time co-editing of wiki pages → Step 13 (Step 06 uses optimistic locking + conflict dialog)
- Customer-facing knowledge base in the portal → Step 15
- Automation rules on document events → Step 25
- Microsoft 365 / Google Drive file pickers and sync → Step 26

## Deliverables

1. `src/Knowledge` module (Domain/Application/Infrastructure/UI) registered with `FeatureEntitlements`, Deptrac rules and a reviewed module spec.
2. API under `/api/v1/knowledge/...` (collections, folders, documents, versions, pages, acknowledgements, reviews) in `openapi.json`.
3. Knowledge UI: library (collections → folders → items), document detail with preview and version history, wiki page editor/viewer, approval queue, acknowledgement flow with diff, owner dashboard ("Meine Inhalte").
4. Extraction pipeline (`ExtractDocumentText` jobs) producing a cleaned, hidden-text-free text layer per version, with visible processing status.
5. Search integration: knowledge items appear in `⌘K` and global search only for authorised users.
6. Demo content in "Muster Maschinenbau GmbH": collections "Arbeitssicherheit", "Personal & Richtlinien", "Produktion Werk 2" with synthetic documents and pages.

---

## Checklist

### P — Product & spec

- [ ] S06-P01 Module spec [knowledge.md](../05-modules/knowledge.md) written and reviewed: personas (employee, knowledge owner, approver, tenant admin), user stories incl. US-020, acceptance criteria, permissions, data model, retention, events, AI readiness, risks.
- [ ] S06-P02 Permission catalogue defined and seeded into role templates: `knowledge.collection.manage`, `knowledge.document.read`, `knowledge.document.upload`, `knowledge.document.edit`, `knowledge.document.approve`, `knowledge.document.publish`, `knowledge.document.archive`, `knowledge.document.delete`, `knowledge.page.create`, `knowledge.page.edit`, `knowledge.acknowledgement.request`, `knowledge.acknowledgement.report`, `knowledge.settings.manage`.
- [ ] S06-P03 Lifecycle state machine documented as a diagram in the spec (draft, in_review, approved, published, archived, expired) with every allowed transition, actor and side effect.
- [ ] S06-P04 Approval policy options decided per collection: none (owner publishes), single approver, four-eyes (approver ≠ author, default for collections flagged "Richtlinien").
- [ ] S06-P05 Version policy defined: minor version (typo, no re-acknowledgement) vs. major version (re-acknowledgement required, change summary mandatory).
- [ ] S06-P06 Upload allowlist and limits confirmed against the ADR-0002 hosting values: PDF, DOCX, XLSX, PPTX, TXT, MD, PNG, JPG, WEBP; max file size per tenant setting (default 25 MB, never above `upload_max_filesize`).
- [ ] S06-P07 Record of processing for Knowledge (owner, author, approver, acknowledgement data) with purpose, legal-basis placeholder (to be reviewed), retention and recipients; works-council information sheet (I-15) generated.
- [ ] S06-P08 Default retention periods proposed per category (archived documents, superseded versions, acknowledgement evidence) and marked `TODO(decision)` pending legal review.
- [ ] S06-P09 Demo content script (synthetic German policies, work instructions, one wiki page tree) written and reviewed for realism without real company data.

### B — Backend

- [ ] S06-B01 Entities with `TenantOwned`, UUIDv7 and tenant-first indexes: `Collection`, `Folder`, `Document`, `DocumentVersion`, `DocumentAccessRule`, `DocumentCategory`, `Tag`, `KnowledgePage`, `KnowledgePageVersion`, `ExtractedText`, `PolicyAcknowledgement`, `ContentReview`.
- [ ] S06-B02 Collections and folders: CRUD, move, rename, folder depth limited to 5, unique name per parent (`tenant_id`, `parent_id`, `name`), delete only when empty (422 `knowledge.folder.notEmpty`).
- [ ] S06-B03 Access rules: scope types `tenant`, `department`, `team`, `location`, `role`, `membership` with levels `viewer` / `editor` / `owner`; inherited from collection → folder → item; an item may narrow but never widen its parent scope (validated server-side).
- [ ] S06-B04 `KnowledgeAccessPolicy` computes "can read" in one query per list (no N+1) and exposes `readableItemIds(membership)` via `Knowledge/Application/Api/KnowledgeFacade` for Search and (in Step 07) AI.
- [ ] S06-B05 Each item stores an `acl_fingerprint` (hash of its effective access rules + state) that changes whenever scopes, membership-relevant groups or publication state change.
- [ ] S06-B06 Upload endpoint `POST /api/v1/knowledge/documents` uses the Files service: MIME + extension allowlist, magic-byte sniffing, size limit, UUID file names, tenant-prefixed storage path, `FileScanner` port call; rate-limited per user.
- [ ] S06-B07 New documents default to `draft` and visibility "only me + collection owners" until published (US-020); drafts never appear in search, widgets or the AI facade.
- [ ] S06-B08 Versions: `POST /api/v1/knowledge/documents/{id}/versions` creates `DocumentVersion` (number, type minor/major, change summary required for major, uploader, checksum SHA-256); restore of an older version creates a new version (no history rewrite).
- [ ] S06-B09 Lifecycle implemented with Symfony Workflow: `submit`, `approve`, `reject` (reason required), `publish`, `archive`, `restore`, `expire`; illegal transitions return 409 with Problem Details `knowledge.document.invalidTransition`.
- [ ] S06-B10 Four-eyes rule enforced server-side: the author of a version cannot approve it when the collection requires four-eyes (403 `knowledge.approval.selfApprovalForbidden`).
- [ ] S06-B11 Effective dates: `effective_from` (scheduled publication via Scheduler) and optional `effective_until` (auto-expire job); expired items are hidden from readers but kept for owners and audit.
- [ ] S06-B12 Knowledge pages: rich text stored as Tiptap JSON + server-rendered sanitised HTML (HTML Purifier allowlist mirroring the frontend DOMPurify allowlist); internal links resolved by ID and shown as "no access" for unauthorised targets.
- [ ] S06-B13 Page tree: parent/child ordering, move with cycle prevention, breadcrumbs endpoint; page templates ("Arbeitsanweisung", "Richtlinie", "FAQ") seeded per tenant.
- [ ] S06-B14 Optimistic locking on documents and pages (`version` field, 409 with the current server version for the conflict dialog).
- [ ] S06-B15 Extraction pipeline: `DocumentVersionUploaded` → `ExtractDocumentText` message; PDF extraction (PHP-only library, see open questions), DOCX via ZIP/XML parsing, TXT/MD direct; XLSX/PPTX/images marked `extraction_unsupported` (not an error).
- [ ] S06-B16 Extraction is chunked: each job processes a bounded page/section range, stores progress (`next_offset`) and re-dispatches itself; a hard time guard stops at 40 s; a 300-page PDF completes across ticks without exceeding 45 s per job (tested).
- [ ] S06-B17 Hidden-text stripping before storage: zero-width and bidi control characters, HTML comments, DOCX hidden runs (`w:vanish`), white-on-white / zero-size text where detectable, PDF invisible render mode text; stripped counts are recorded as metadata (not content).
- [ ] S06-B18 Text normalisation: Unicode NFC, whitespace collapse, hyphenation repair at line breaks, heading and page markers preserved (`[[page:12]]`, `[[h2:…]]`) for later citation by page/section.
- [ ] S06-B19 Extraction status per version (`pending`, `processing`, `done`, `failed`, `unsupported`) with a sanitised error code visible to owners and admins; no stack traces or file contents in the status.
- [ ] S06-B20 Failed extractions retry 3 times with backoff, then land in the failed transport and raise an admin notification; "Erneut verarbeiten" endpoint for admins.
- [ ] S06-B21 `KnowledgeSearchProvider` registered with the Search module: FULLTEXT over title, tags, description and extracted text of the current published version; tenant predicate and readable-ID filter inside the query; snippets with highlighted terms.
- [ ] S06-B22 Re-index triggers: publish, new version, archive, expire, delete, access-rule change and acl-fingerprint change all update or remove the search entry within one cron tick.
- [ ] S06-B23 Policy acknowledgement: `POST /api/v1/knowledge/documents/{id}/acknowledgement-requests` (audience, due date); `POST .../acknowledgements` records membership, version ID, timestamp; idempotent per (membership, version).
- [ ] S06-B24 Major version on an acknowledgement-required item resets the requirement for the audience and keeps old acknowledgements as evidence for the old version.
- [ ] S06-B25 Version diff endpoint `GET /api/v1/knowledge/items/{id}/diff?from={versionId}&to={versionId}`: text diff for pages and on extracted text for files, plus the author's change summary; the "since your last confirmation" default uses the reader's last acknowledged version.
- [ ] S06-B26 Owners and reviews: `owner_membership_id` required on publish, `review_due_on` (default 12 months, per collection); `CheckContentReviews` scheduled job creates `ContentReview` reminders at 30 and 7 days and marks items "stale" when overdue.
- [ ] S06-B27 Owner hand-over: when an owner membership is deactivated, ownership moves to the collection owner and both the new owner and admins get a notification; event `KnowledgeOwnerReassigned`.
- [ ] S06-B28 Preview: authorised stream endpoint with `Content-Disposition: inline` only for PDF, images, TXT and MD; all other types download only; preview responses carry `X-Content-Type-Options: nosniff` and a sandboxed CSP.
- [ ] S06-B29 Delete and retention: hard delete propagates to all versions, stored files, extracted text, search entries and (prepared hook) future AI chunks via `KnowledgeItemPurged` event; `ApplyKnowledgeRetention` job runs nightly and logs counts.
- [ ] S06-B30 Domain events via outbox: `DocumentPublished`, `DocumentVersionCreated`, `DocumentArchived`, `KnowledgeItemAccessChanged`, `KnowledgeItemPurged`, `PolicyAcknowledgementRequested`, `PolicyAcknowledged`, `ContentReviewDue`.
- [ ] S06-B31 Lists (library, search in collection, approval queue, acknowledgement report) use cursor pagination, allowlisted sort/filter fields and pass query-count assertions.

### F — Frontend & design

- [ ] S06-F01 Knowledge navigation entry "Wissen" with routes for library, collection, folder, document, page, approvals and "Meine Inhalte"; hidden when the module entitlement is off.
- [ ] S06-F02 Library view: collection cards, folder tree (keyboard-navigable treeview pattern), list/grid toggle, filters (category, tag, owner, state, language) persisted in the URL.
- [ ] S06-F03 Upload flow with `FileDrop`: multiple files, per-file progress, allowlist and size errors in plain German ("Die Datei ist größer als 25 MB …"), metadata form (React Hook Form + Zod) before saving the draft.
- [ ] S06-F04 Access editor uses `AudiencePicker` and shows a plain-language "Wer kann das sehen?" summary with a live member count; narrowing-only rule explained inline.
- [ ] S06-F05 Document detail: preview pane (pdf.js lazy-loaded chunk), metadata side panel, state badge (icon + text), owner and review date, version history `Timeline`, extraction status chip.
- [ ] S06-F06 Wiki editor based on `RichTextEditor` (Tiptap): headings, lists, tables, callouts, internal-link picker, image from Files; autosave draft every 10 s; conflict dialog on 409 that never loses local input.
- [ ] S06-F07 Wiki reader: 72ch reading width, generated table of contents, anchor links, `lang` attribute per page language, print stylesheet.
- [ ] S06-F08 Approval queue: list of items awaiting the user's approval, side-by-side diff, approve / reject with mandatory reason; also delivered as Unified Inbox items.
- [ ] S06-F09 Acknowledgement flow: banner on the item, "Was hat sich geändert?" diff view (added/removed highlighted with icon + text, not colour only), confirm button enabled only after the content was opened; success micro-animation respects reduced motion.
- [ ] S06-F10 Acknowledgement report for authorised users: progress per audience group, list of outstanding people (no ranking, no read-time data), CSV export.
- [ ] S06-F11 "Meine Inhalte" owner view: items due for review, stale items, failed extractions, with one primary action per row ("Prüfung bestätigen", "Neue Version hochladen").
- [ ] S06-F12 Dashboard widgets "Neu & geändert" and "Zu bestätigen" registered with the widget registry; Unified Inbox items for acknowledgement, approval and review tasks.
- [ ] S06-F13 All screens implement the five states (skeleton, helpful empty state with illustration, recoverable error, success, permission-limited `PermissionNotice`).
- [ ] S06-F14 Mobile (360 px): library, reader, acknowledgement flow fully usable; preview falls back to "Herunterladen" when pdf.js cannot render.
- [ ] S06-F15 `⌘K` actions: "Dokument hochladen", "Wissensseite erstellen", plus knowledge results with type icon and collection breadcrumb.
- [ ] S06-F16 Translation namespaces `knowledge` (de + en) complete; German long compound words checked for truncation ("Unterweisungsnachweise", "Richtlinienbestätigung").
- [ ] S06-F17 Storybook stories for new components (`FolderTree`, `VersionTimeline`, `DiffView`, `AccessSummary`, `ExtractionStatusChip`) in all states, light and dark.

### A — AI

- [ ] S06-A01 No model calls in this step. The cleaned text layer, page/section markers, `acl_fingerprint` and `KnowledgeItemPurged` event are documented as the contract the Step 07 RAG pipeline consumes.
- [ ] S06-A02 A synthetic prompt-injection document set (hidden instructions in zero-width text, white text, DOCX hidden runs, HTML comments) is added to fixtures, and extraction tests prove the hidden parts are stripped.
- [ ] S06-A03 Only `published` and not-expired versions are exposed by `KnowledgeFacade::readableContentFor()`; drafts, rejected, archived and expired versions are never returned (tested).
- [ ] S06-A04 HR-flagged collections ("Personal – vertraulich") are marked `ai_excluded = true` by default and are documented as excluded from future RAG indexes ([AI rules §4](../01-rules/05-ai-rules.md#4-privacy-and-data-handling)).

### S — Security & privacy

- [ ] S06-S01 Cross-tenant tests (`CrossTenantAccessTest`) for every new resource: collection, folder, document, version, page, page version, access rule, acknowledgement, review, preview and download endpoints return 404 for another tenant's IDs.
- [ ] S06-S02 Permission tests: every endpoint returns 403 without its permission; readers without scope get 404 on item detail (existence not leaked) and see nothing in lists.
- [ ] S06-S03 Scope tests: a user in department "Produktion" cannot see items scoped to "Personal", in lists, detail, preview, download, search, widgets or diff endpoints.
- [ ] S06-S04 Download and preview go only through authorised controllers or short-lived signed URLs (≤ 5 min, bound to tenant + membership); no public file path exists (tested).
- [ ] S06-S05 Rich text XSS suite: script tags, event handlers, `javascript:` URLs, SVG payloads and CSS injection are removed server-side and client-side.
- [ ] S06-S06 Upload security tests: wrong extension vs. magic bytes, polyglot files, ZIP bombs in DOCX (decompressed size limit), oversized files and path traversal names are rejected.
- [ ] S06-S07 `#[PersonalData]` tags on owner, author, approver, uploader and acknowledgement fields; GDPR export and anonymisation tooling include them (acknowledgement evidence anonymised per retention rule, not silently deleted).
- [ ] S06-S08 Retention jobs for archived items, superseded versions, extracted text and acknowledgements are implemented, configurable per tenant and logged with counts only.
- [ ] S06-S09 Audit events (no content payloads): access-rule change, publish, approve, reject, archive, delete/purge, restore version, acknowledgement request, acknowledgement report export, owner reassignment, retention purge.
- [ ] S06-S10 Logs and error tracking contain no extracted text, file names of restricted documents or rich-text content (log sample test).
- [ ] S06-S11 Rate limits on upload, version upload, diff and acknowledgement-report export endpoints.

### T — Tests

- [ ] S06-T01 Unit tests: lifecycle transitions (all allowed and forbidden), scope narrowing validation, version numbering, acl-fingerprint changes, four-eyes rule, review-date calculation.
- [ ] S06-T02 Extraction tests with synthetic PDF and DOCX fixtures: page markers, headings, hyphenation repair, hidden-text stripping, unsupported types, corrupt files.
- [ ] S06-T03 Chunking test: a 300-page synthetic PDF is extracted across multiple jobs, each under the 40 s guard in CI timing, with a complete and correctly ordered result.
- [ ] S06-T04 Integration tests for FULLTEXT search with German umlauts and compounds (`Gabelstapler`, `Brandschutzordnung`, `Übergabe`) and with the readable-ID filter inside the query.
- [ ] S06-T05 API tests for every endpoint: 2xx, 422 with field paths, 401, 403, 404, cross-tenant 404, 409 for stale versions and invalid transitions.
- [ ] S06-T06 Acknowledgement tests: idempotency, major-version reset, diff from last acknowledged version, evidence kept for old versions, Inbox item created and removed.
- [ ] S06-T07 Component tests for upload, access editor, diff view, wiki editor conflict dialog and acknowledgement button gating (all five states + keyboard).
- [ ] S06-T08 Playwright E2E tagged `@step-06`: upload → submit → approve (second user) → publish → found in search by an authorised user and not by an unauthorised user; acknowledgement with diff on a major version.
- [ ] S06-T09 axe passes on all knowledge routes; visual regression baselines (light/dark, 360/1440 px) for library, document detail, wiki page and diff view.
- [ ] S06-T10 Mutation score on `Knowledge/Domain` ≥ 80 %.

### O — Ops & DevOps

- [ ] S06-O01 Extraction and review jobs run on the staging cron tick; queue lag p95 < 2 min during a bulk upload of 50 documents on staging.
- [ ] S06-O02 Storage usage per tenant is reported in `/health/ready` metrics and in the nightly metrics log; alert threshold documented.
- [ ] S06-O03 PDF library and DOCX parsing verified on All-Inkl (PHP extensions, memory limit 128 MB per job) and results recorded in ADR-0002 notes.
- [ ] S06-O04 Demo tenant seed extended with collections, documents, pages, acknowledgement requests and one stale item; seed stays idempotent.
- [ ] S06-O05 Migrations reviewed (`EXPLAIN` on library list, search and acknowledgement report queries) and tested on a copy of the staging schema.

### D — Docs

- [ ] S06-D01 Module spec [knowledge.md](../05-modules/knowledge.md) final; [module map](../02-architecture/module-map.md) updated (Knowledge dependencies and facade); [glossary](../00-product/glossary.md) extended (Collection/Sammlung, Folder/Ordner, Owner/Verantwortliche Person, Review date/Prüftermin, Policy acknowledgement/Richtlinienbestätigung).
- [ ] S06-D02 `openapi.json` regenerated and committed; the generated TS client has no drift.
- [ ] S06-D03 `CHANGELOG.md` updated and [PROGRESS.md](./PROGRESS.md) set to the gate state.
- [ ] S06-D04 User help texts (de + en): "Dokument hochladen und freigeben", "Wer sieht meine Inhalte?", "Richtlinie bestätigen".
- [ ] S06-D05 Runbook section "Extraction failures: diagnose and reprocess" added to `docs/02-architecture/runbook.md`.

---

## R — Regression checks

> These are carried into the [master check](./master-check.md) forever. Automate each one as a test tagged `@step-06`.

- [ ] S06-R01 An uploaded document is not visible in lists, search, widgets or the knowledge facade until it is published, and then only to its scope.
- [ ] S06-R02 A user outside the access scope gets 404 on detail, preview, download and diff endpoints of a restricted item; another tenant's item IDs always return 404.
- [ ] S06-R03 Global search never returns a knowledge item the user cannot open (restricted-user query sample).
- [ ] S06-R04 The four-eyes rule prevents self-approval in collections that require it.
- [ ] S06-R05 A major version resets the acknowledgement requirement and shows the diff since the user's last confirmed version; old acknowledgements remain as evidence.
- [ ] S06-R06 Hidden-text fixtures (zero-width, white text, DOCX hidden runs, HTML comments) never appear in the extracted text layer.
- [ ] S06-R07 Extraction of the large PDF fixture completes in multiple jobs, each under 45 s.
- [ ] S06-R08 Archiving or deleting an item removes it from search within one cron tick; purge removes files, versions and extracted text.
- [ ] S06-R09 Rich-text XSS payloads are neutralised on save and on render.
- [ ] S06-R10 Disabling the Knowledge entitlement hides navigation, widgets, search results and Inbox items and returns 404 on the API.

## Demo script

1. As knowledge owner Petra Schneider (synthetic), upload "Brandschutzordnung Werk 2.pdf" into "Arbeitssicherheit", scope it to location "Werk 2" and request acknowledgement; show extraction status turning to "fertig".
2. Submit for review; as approver Jonas Weber, open the approval queue, view it and approve; Petra publishes.
3. As employee Ayşe Demir (Werk 2), find it with `⌘K` "Brandschutz", open the preview and confirm it; show the Inbox item disappearing.
4. As employee Max Hoffmann (Werk 1), search the same term: no result; open the direct URL: 404 page.
5. Petra uploads a major version with a change summary; Ayşe sees "Was hat sich geändert?" with the diff and confirms again; show the acknowledgement report.
6. Create a wiki page from the "Arbeitsanweisung" template with an internal link; edit it in two tabs to show the conflict dialog.
7. Show "Meine Inhalte" with a stale item and the review reminder; show the audit log entries for publish, approve and acknowledgement.

## Exit criteria

- All checklist items are ticked or `N/A` with a reason.
- The [master check](./master-check.md) passed, including cross-tenant and permission suites for all Knowledge resources.
- Authorised employees find approved documents; unauthorised users cannot detect their existence.
- The cleaned, permission-tagged text layer is ready for the Step 07 RAG pipeline.

## Open questions

- `TODO(decision)` PDF extraction library on shared hosting (pure PHP, e.g. `smalot/pdfparser`, vs. `pdftotext` binary if All-Inkl provides it); quality on German PDFs to be benchmarked.
- `TODO(decision)` Default retention periods for archived documents, superseded versions and acknowledgement evidence (to be reviewed legally).
- `TODO(decision)` Is a digital "read and understood" acknowledgement sufficient evidence for tenant policies, or do some tenants need a signature step? (to be reviewed)
- `TODO(decision)` Maximum upload size default (25 MB proposed) given All-Inkl limits.
- `TODO(decision)` Should folders be allowed to override (narrow) collection scopes, or only individual items?
