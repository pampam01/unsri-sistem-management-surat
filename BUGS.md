# E-Surat UNSRI — Risk Register & Bug Log

State workflow: `Risk → Reproduced → Fixed → Verified` or `Risk → Tested without reproduction`. Reopen on regression.
Redact screenshots, logs, document bodies, contact details, and QR tokens.

---

## R01 — Schema drift or silent truncation
- **Task:** T01
- **Severity:** High
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** Clean install and rollback/re-migrate on `esurat_unsri`; run `MysqlFoundationTest` on `esurat_unsri_testing` probing strict modes, overlong `VARCHAR(10)`, invalid date `2026-02-30`, leading zeros (`0575/UN9.FT/SK.AF.AF1/2026`, `0001`), Unicode text, and idempotent `migrate` on existing `users` row.
- **Expected Behavior:** Clean install and idempotent migration upgrade; strict mode rejects bad values; leading zeros and Unicode preserved verbatim.
- **Observed Behavior:** All 4 foundation tests passed; strict mode threw `QueryException` (`22001`) on overlong string and rejected `2026-02-30`; leading zeros and Unicode round-tripped verbatim; `migrate` was idempotent.
- **Impact:** Data loss, corrupted archive/letter identifiers, or silent truncation.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** Explicit MySQL `utf8mb4` / `utf8mb4_unicode_ci`, `InnoDB`, `strict => true`, explicit SQL `modes`, `UTC` storage timezone, and `Asia/Jakarta` display timezone config (`config/esurat.php`).
- **Regression Test:** `tests/Feature/Foundation/MysqlFoundationTest.php`
- **Retest Evidence:** `php artisan test` -> `6 passed (29 assertions)` in `6.32s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-26 WIB).

## R02 — Duplicate positions across faculties
- **Task:** T02
- **Severity:** High
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** Create `Dekan` in both `FT` and `FE`; attempt duplicate `Dekan` in `FT`; create two distinct positions sharing legacy code `P-10` in `FT`; attempt orphan program, nested faculty, program-under-program, position cycles, and deleting a faculty with child program.
- **Expected Behavior:** Same label in two units resolves to distinct IDs; duplicate name in same unit rejected; `P-10` collision preserved separately; cycles and orphan programs rejected; restrictive FK blocks parent deletion.
- **Observed Behavior:** All 6 organization tests passed as expected.
- **Impact:** Wrong custody assignment or cross-faculty data exposure.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `unit` (`uq_unit_jenis_kode`, restrictive `induk_id` FK) and `jabatan` (`uq_jabatan_unit_nama`, non-unique `kode`, restrictive `unit_id` & `atasan_jabatan_id` FKs) with Eloquent `saving` hierarchy/cycle validation.
- **Regression Test:** `tests/Feature/Organization/OrganizationTest.php`
- **Retest Evidence:** `php artisan test` -> `12 passed (42 assertions)` in `5.29s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-26 WIB).

## R03 — Privilege leaks across roles
- **Task:** T03
- **Severity:** Critical
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U01 and U17 across Super Admin, AF, Operator Prodi, PPID FT/FE, Dekan, inactive user/employee/position, revoked/expired assignment, and multi-position employee.
- **Expected Behavior:** Only active Super Admin manages global system (without automatic `letter.sign`); cross-faculty unit/broadcast access denied; revoked/expired/inactive states denied; permissions scoped to selected active position.
- **Observed Behavior:** All 4 RBAC tests passed. During test run, caught and fixed a missing `return` in `User::adalahSuperAdmin()` closure and stale in-memory `aktif` check in `User::bolehAksesUnit()`.
- **Impact:** Unauthorized administration or disclosure of letters across units.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** Separated `pegawai`, `users`, `peran`, `izin`, `peran_izin`, `penugasan` with `UnitPolicy`, `PositionPolicy` (`subscribeChannel`), and `manage-global-admin` Gate checking live DB state.
- **Regression Test:** `tests/Feature/Rbac/AccountsAndPoliciesTest.php`
- **Retest Evidence:** `php artisan test` -> `16 passed (68 assertions)` in `12.46s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-26 WIB).

## R04 — Stale sessions or leaked secrets
- **Task:** T04
- **Severity:** Critical
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** Login with valid credentials (verify session ID rotates), logout and retry `/me`; login with inactive `users.aktif` or `pegawai.aktif`; deactivate mid-session; hit login 6 times with wrong password; pass secrets/tokens/contacts into `RedactSensitiveDataProcessor`.
- **Expected Behavior:** Old sessions cannot access private routes; deactivated accounts evicted immediately; brute force blocked (429); sensitive log context masked to `[REDACTED]`.
- **Observed Behavior:** All 4 auth tests passed as expected.
- **Impact:** Session hijacking or credential exposure.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `AuthController` (regeneration, invalidation, rate limiting, generic errors), `EnsureActiveSession` middleware (`aktif.sesi`), and `RedactSensitiveDataProcessor` via `CustomizeMonolog` tap.
- **Regression Test:** `tests/Feature/Auth/AuthenticationTest.php`
- **Retest Evidence:** `php artisan test` -> `20 passed (100 assertions)` in `8.20s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-26 WIB).

## R05 — Overlapping substitutes
- **Task:** T05
- **Severity:** High
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U10: grant limited delegation for `letter.transfer`, verify before/during/at-end/after-revocation; attempt overlapping period for same `jabatan`, adjacent non-overlapping period, self-delegation, inverted range, and `A -> B -> A` cycle.
- **Expected Behavior:** Only scoped permissions active inside `[mulai_pada, berakhir_pada)`; expired/revoked substitute denied immediately; overlapping periods, self-delegation, and cycles rejected.
- **Observed Behavior:** All 3 delegation tests passed as expected.
- **Impact:** Ambiguous authority or unauthorized action after leave ends.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `delegasi` table + `Delegation` model + `CreateDelegation` action locking parent `jabatan` row (`lockForUpdate()`) inside `DB::transaction(..., 3)` + `User::delegasiAktif()` checked in `punyaIzinAktif()`.
- **Regression Test:** `tests/Feature/Delegation/DelegationTest.php`
- **Retest Evidence:** `php artisan test` -> `23 passed (110 assertions)` in `48.72s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-26 WIB).

## R06 — Low contrast or inaccessible controls
- **Task:** T06
- **Severity:** Medium
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, `antislop-human/contrast-check.py`
- **Anonymized Reproduction:** Verify all 10 UNSRI palette pairings mathematically; render `/login` HTML and `x-status-badge` components; inspect `resources/css/app.css` for focus ring, cursor affordances, and `prefers-reduced-motion`.
- **Expected Behavior:** Normal text >= 4.5:1, essential controls >= 3:1, keyboard reachable, state survives grayscale.
- **Observed Behavior:** All 10 palette pairings passed (`6.22:1`–`15.40:1`); all 3 `DesignSystemTest` assertions passed. Live browser pass at 360/768/1440 px + 200% zoom still pending `npm install` + Vite build.
- **Impact:** Unusable interface for keyboard or low-vision users.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** UNSRI palette tokens, accessible base layer (`:focus-visible`, `cursor: pointer`, `cursor: not-allowed`, `prefers-reduced-motion`), `components/layout/app.blade.php`, `components/button.blade.php`, `components/status-badge.blade.php`, and `auth/login.blade.php`.
- **Regression Test:** `tests/Feature/Ui/DesignSystemTest.php`
- **Retest Evidence:** `php artisan test` -> `26 passed (143 assertions)` in `12.90s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-26 WIB).

## R07 — P-10 collision or missing instructions
- **Task:** T07
- **Severity:** High
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** Run `MasterDataSeeder` twice; check counts of instructions, properties, statuses; verify two distinct `jabatan` rows sharing `P-10` stay separate; verify `scopeAktif()` excludes inactive classification while preserving row.
- **Expected Behavior:** Distinct legacy IDs kept separate; 19 instructions, 4 properties, 5 statuses (4 selectable in transfer dialog) seeded idempotently.
- **Observed Behavior:** Both `MasterDataTest` cases passed as expected.
- **Impact:** Merged positions or missing disposition options.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** Indonesian master tables (`instruksi_disposisi`, `sifat_surat`, `status_surat`, `klasifikasi_surat`, `asal_surat`) with `id_lama` and `aktif`, models, and idempotent `MasterDataSeeder`.
- **Regression Test:** `tests/Feature/MasterData/MasterDataTest.php`
- **Retest Evidence:** `php artisan test` -> `28 passed (159 assertions)` in `18.97s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-26 WIB).

## R08 — Origin spoofing or lost destination
- **Task:** T08
- **Severity:** High
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U02: Kaprodi submits with 2 active operators (secondary older, primary newer); verify origin/faculty/prodi/sender/primary operator auto-filled from DB, `tanggal_surat` kept separate from `diajukan_pada`, cross-faculty PPID forward rejected, same-faculty PPID forward preserves locked fields; submit with zero active operators.
- **Expected Behavior:** Origin/faculty/prodi/operator auto-filled from assignment; initial destination preserved; missing operator keeps recoverable draft; real document date separate from UTC global age timestamp.
- **Observed Behavior:** Both `ProgramSubmissionTest` cases passed as expected.
- **Impact:** Forged provenance or lost incoming request.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `surat` table (`tanggal_surat` separated from `diajukan_pada`/`diterima_awal_pada`), `Letter` model, and `SubmitProgramLetter` action deriving provenance strictly from active DB assignments.
- **Regression Test:** `tests/Feature/Letter/ProgramSubmissionTest.php`
- **Retest Evidence:** `php artisan test` -> `30 passed (182 assertions)` in `55.43s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-27 WIB).

## R09 — Incorrect ranking or forced assignment
- **Task:** T09
- **Severity:** Medium
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U03: query faculty with 0 active PPID; seed 3 active PPIDs (2 pending, 1 pending recent, 1 pending older) + 1 PPID without active assignment; attempt forwarding to vacant PPID and to valid non-recommended PPID.
- **Expected Behavior:** Smallest queue recommended, oldest-idle tie-breaker, valid manual choice kept, inactive/vacant PPID rejected.
- **Observed Behavior:** Both `PpidRecommendationTest` cases passed; caught and fixed `ProgramSubmissionTest` fixture that previously lacked active PPID assignment.
- **Impact:** Unbalanced workload or routing to inactive officer.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `RecommendPpidQuery` (`listForFaculty` + `isSelectablePpid`) reused inside `SubmitProgramLetter::forwardToPpid()`.
- **Regression Test:** `tests/Feature/Letter/PpidRecommendationTest.php`
- **Retest Evidence:** `php artisan test` -> `32 passed (191 assertions)` in `14.00s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-27 WIB).

## R10 — Two agents process one pending request
- **Task:** T10
- **Severity:** Critical
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U04: takeover with mandatory reason, verify `versi` increment + `log_audit` entry; test missing reason, cross-faculty PPID, registered letter, stale version (`409`); simulate concurrent registration winning against takeover with separate MySQL PDO connections.
- **Expected Behavior:** Exactly one winner; losing request rejected cleanly with HTTP 409; audit event recorded.
- **Observed Behavior:** All 3 `PpidTakeoverConcurrencyTest` cases passed. Note: full multi-process OS barrier race remains to be exercised alongside `T11`/`T12`/`T32`.
- **Impact:** Double handling or split custody prior to registration.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `VersionConflictException` (`409`), `log_audit` table + `AuditEvent`, and `TakeoverPendingLetter` locking `surat` with `lockForUpdate()` inside `DB::transaction(..., 3)`.
- **Regression Test:** `tests/Feature/Letter/PpidTakeoverConcurrencyTest.php`
- **Retest Evidence:** `php artisan test` -> `35 passed (209 assertions)` in `16.38s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-27 WIB).

## R11 — Duplicate local numbers
- **Task:** T11
- **Severity:** Critical
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U04: register 20 distinct letters in one `seri_nomor`; replay request #1 with identical key+payload; replay with mutated payload (`409`); verify `tanggal_surat` distinct from `terdaftar_pada` and audited correction.
- **Expected Behavior:** All committed distinct requests receive unique sequential numbers; replay returns original result; mutated replay fails with HTTP 409.
- **Observed Behavior:** Both `ArchiveRegistrationConcurrencyTest` cases passed (`0001/ARS.FT/2026`–`0020/ARS.FT/2026`). Multi-process parallel barrier stress test remains for `T32`.
- **Impact:** Duplicate official archive numbers.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `seri_nomor`, `alokasi_nomor`, `registrasi_fakultas`, `kunci_idempotensi` with non-null `ruang_lingkup_bidang`, `lockForUpdate()` in consistent order (`surat -> seri_nomor`), `RegisterFacultyArchive`, and `CorrectLetterMetadata`.
- **Regression Test:** `tests/Feature/Letter/ArchiveRegistrationConcurrencyTest.php`
- **Retest Evidence:** `php artisan test` -> `37 passed (246 assertions)` in `19.85s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-27 WIB).

## R12 — Double click or stale holder
- **Task:** T12
- **Severity:** Critical
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U08: attempt second open `perpindahan_surat` insert directly; execute atomic transfer with multi-select instructions + exact replay + mutated replay (`409`) + non-holder rejection; inject `RuntimeException` inside `LetterTransfer::creating` right after closing prior transfer.
- **Expected Behavior:** At most one open holder enforced by MySQL; replay returns original result without duplicate rows; failure rolls back fully keeping prior holder open.
- **Observed Behavior:** All 3 `TransferConcurrencyTest` cases passed as expected. Full `send` vs `complete` dual-process race completes once `CompleteLetter` (`T23`) exists.
- **Impact:** Zero or multiple active holders.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `perpindahan_surat` stored generated column `surat_terbuka_id` (`uq_perpindahan_surat_terbuka`), `perpindahan_instruksi`, and atomic `TransferLetter` action closing prior custody before inserting successor inside `DB::transaction(..., 3)`.
- **Regression Test:** `tests/Feature/Letter/TransferConcurrencyTest.php`
- **Retest Evidence:** `php artisan test` -> `40 passed (261 assertions)` in `23.46s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-27 WIB).

## R13 — Repeated registration on return
- **Task:** T13
- **Severity:** High
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U05: register in FT; attempt direct FT -> Dekan FE (rejected); route FT PPID -> FE PPID -> FE archive -> Dekan FE -> Dekan FT directly.
- **Expected Behavior:** Two local archives, one global ID, direct return to FT, all custody intervals preserved.
- **Observed Behavior:** `InterfacultyRoutingTest` passed; caught and fixed `TransferConcurrencyTest` fixture missing FT archive row.
- **Impact:** Split letter identity across faculties.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `TransferLetter` checks `registrasi_fakultas` for target faculty (resolving `prodi` to `induk_id`), requiring `ppid` entry when unregistered and allowing direct routing when registered.
- **Regression Test:** `tests/Feature/Letter/InterfacultyRoutingTest.php`
- **Retest Evidence:** `php artisan test` -> `41 passed (269 assertions)` in `21.18s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-27 WIB).

## R14 — Lost history or invalid previous position
- **Task:** T14
- **Severity:** High
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U09: return letter with empty reason (rejected); return validly and verify new `perpindahan_surat` row, `returned` status, and prior visit timestamp intact; deactivate previous holder and verify escalation is mandatory and recorded.
- **Expected Behavior:** Reason required; new custody row created; inactive former holder escalated without losing custody.
- **Observed Behavior:** Both `ReturnLetterTest` cases passed as expected.
- **Impact:** Orphaned letter or erased routing history.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `ReturnLetter` action reusing `TransferLetter` with `AKSI_KEMBALI` + `returned` status and active-holder check / escalation handling.
- **Regression Test:** `tests/Feature/Letter/ReturnLetterTest.php`
- **Retest Evidence:** `php artisan test` -> `43 passed (279 assertions)` in `23.79s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-27 WIB).

## R15 — Duplicate recipients or unintended control
- **Task:** T15
- **Severity:** High
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U06 and U07: attempt CC to unregistered faculty (rejected); send with duplicate WD1 + primary Dekan FT + WD2; verify read-only `LetterCopyPolicy` and denied transfer/status/upload/complete from copy context.
- **Expected Behavior:** Deduplicated copies, no primary overlap, read-only versioned access, no task or handling duration added.
- **Observed Behavior:** Both `LetterCopiesTest` cases passed as expected.
- **Impact:** Unauthorized mutations from CC recipients or inflated queues.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `tembusan_surat` table (`uq_tembusan_perpindahan_jabatan`), `LetterCopy` model, `LetterCopyPolicy` (strictly read-only), and registered-faculty + deduplicated CC logic inside `TransferLetter`.
- **Regression Test:** `tests/Feature/Letter/LetterCopiesTest.php`
- **Retest Evidence:** `php artisan test` -> `45 passed (292 assertions)` in `25.52s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-27 WIB).

## R16 — Wrong age or unrelated rows
- **Task:** T16
- **Severity:** Medium
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U17 and U18: test `2026-12-26 17:30 UTC` (`27/12/2026 00:30 WIB`), `tanggal_surat` exclusion from global age, reopen pause subtraction, unread state (`null`), CC exclusion from `Tugas Saya`, cross-faculty isolation, WIB date filter boundaries, and rendered `/tugas-saya` + `/surat-masuk` Blade views.
- **Expected Behavior:** Accurate UTC-to-WIB display, unread state separate from received, deterministic sort with ID tie-breaker, strict faculty/position isolation.
- **Observed Behavior:** Both `InboxAndHistoryTest` cases passed as expected.
- **Impact:** Misleading SLA aging or leaked rows across positions.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `LetterTiming` helper, `LetterInboxQuery` (scoped + WIB-to-UTC boundary conversion + `id` tie-breaker), `letters/tasks.blade.php`, and `letters/incoming.blade.php`.
- **Regression Test:** `tests/Feature/Letter/InboxAndHistoryTest.php`
- **Retest Evidence:** `php artisan test` -> `47 passed (309 assertions)` in `26.14s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-27 WIB).

## R17 — Clipped actions or missing fields
- **Task:** T17
- **Severity:** Medium
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U16: render `/tugas-saya` dialog, verify 19 instructions, only 4 selectable statuses (`in_progress` excluded), scrollable history (`overflow-y-auto`), zero writes on view/cancel, and valid `POST /surat/{surat}/kirim`.
- **Expected Behavior:** Dialog scrollable to last history entry, keyboard accessible, no writes on cancel, atomic submission.
- **Observed Behavior:** `DispositionDialogTest` passed as expected; manual visual check on `360`/`768`/`1440` px + `200%` zoom remains pending.
- **Impact:** Unusable mobile workflow or accidental state mutation.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `disposition-dialog.blade.php` (full-height scrollable drawer, Escape/Batal close + focus restore), `TransferController`, `Letter::perpindahan()`, and real `Kirim` trigger in `letters/tasks.blade.php`.
- **Regression Test:** `tests/Feature/Letter/DispositionDialogTest.php`
- **Retest Evidence:** `php artisan test` -> `48 passed (329 assertions)` in `36.81s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-27 WIB).

## R18 — Partial files or accidental exposure
- **Task:** T18
- **Severity:** Critical
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** Store immutable private document versions via `StorePrivateDocumentVersion`, attempt cross-faculty download (403) and missing version (404), reject invalid file extension, and inject DB error after file write to verify orphan cleanup.
- **Expected Behavior:** Files stored privately outside web root; no broken published references; unauthorized downloads denied.
- **Observed Behavior:** Both `PrivateUploadTest` cases passed; also caught and fixed `LetterCopiesTest` dummy `versi_dokumen_id` values failing the new `fk_tembusan_versi_dokumen` foreign key.
- **Impact:** Public exposure of private letters or corrupted attachments.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `dokumen` & `versi_dokumen` tables + `fk_tembusan_versi_dokumen` FK, `StorePrivateDocumentVersion` (validation, SHA-256, `local` private disk, locked version numbering, orphan cleanup on DB failure), and `DocumentDownloadController` (`403`/`404`, `Cache-Control: private, no-store`).
- **Regression Test:** `tests/Feature/Document/PrivateUploadTest.php`
- **Retest Evidence:** `php artisan test` -> `50 passed (343 assertions)` in `29.26s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-27 WIB).

## R19 — Old approvals reused after edit
- **Task:** T19
- **Severity:** High
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U11: upload DOCX draft -> upload PDF initials -> revise DOCX draft -> attempt final PDF upload -> verify blocked -> re-initial referencing draft v2 -> upload final PDF; test missing draft, unauthorized role per stage, and wrong extension.
- **Expected Behavior:** Prior versions preserved; re-validation required (`perlu_paraf_ulang`) after draft revision; role and file-extension checks enforced per stage.
- **Observed Behavior:** Both `DraftAndInitialsTest` cases passed as expected.
- **Impact:** Signing unreviewed revisions.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `tahap_balasan` & `versi_paraf_mengacu_id` columns on `surat` + `UploadReplyStage` action (permission checks, extension rules, draft revision invalidation, audited `versi` increment, orphan cleanup on outer DB failure).
- **Regression Test:** `tests/Feature/Document/DraftAndInitialsTest.php`
- **Retest Evidence:** `php artisan test` -> `52 passed (359 assertions)` in `39.03s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-27 WIB).

## R20 — Gaps reused or duplicate series
- **Task:** T20
- **Severity:** Critical
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** Allocate numbers across shared (`ALL`) and separate (`AF1`, `AF2`) series, roll over `2026` -> `2027`, cancel #2 with reason and allocate #3, double-cancel #2, freeze series and attempt allocation, and inject insert failure to verify rollback.
- **Expected Behavior:** Serial allocation without COUNT/MAX; cancelled numbers retained and never reused; clean year rollover; frozen series rejected; failed transactions roll back cleanly.
- **Observed Behavior:** All 3 `NumberAllocationTest` cases passed as expected.
- **Impact:** Duplicate or legally invalid outgoing letter numbers.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `AllocateOfficialNumber` (serializes via `lockForUpdate()` on `seri_nomor`, non-null `ruang_lingkup_bidang`, leading-zero formatting, blocks `dibekukan`) and `CancelNumberAllocation` (mandatory reason, keeps `nomor_terakhir` unchanged, writes `AuditEvent`).
- **Regression Test:** `tests/Feature/Numbering/NumberAllocationTest.php`
- **Retest Evidence:** `php artisan test` -> `55 passed (378 assertions)` in `31.01s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-27 WIB).

## R21 — Inconsistent per-type controls
- **Task:** T21
- **Severity:** Medium
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** Render all 11 outgoing register types with empty and populated fixtures; verify cross-faculty isolation; check `OutgoingLetterPolicy` for `sk_dekan` (cancelable), `surat_edaran` (edit meta only), and `surat_undangan` (view-only pending SOP); attempt editing an issued `nomor_surat`.
- **Expected Behavior:** Explicit approved permissions per type; unknown legacy behavior documented; issued numbers protected from free alteration.
- **Observed Behavior:** Both `OutgoingRegisterTest` cases passed as expected.
- **Impact:** Unauthorized deletion or missing required register controls.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `surat_keluar` table (`uq_surat_keluar_surat_asal`, `tanggal_keluar` DATE), `config/outgoing_registers.php` (11-type matrix), `OutgoingLetter` (immutable `nomor_surat` guard), `OutgoingLetterPolicy`, reusable `resources/views/outgoing/index.blade.php`, and `/surat-keluar/{jenis?}` route.
- **Regression Test:** `tests/Feature/Outgoing/OutgoingRegisterTest.php`
- **Retest Evidence:** `php artisan test` -> `57 passed (478 assertions)` in `37.40s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-27 WIB).

## R22 — Duplicate registration on repeated upload
- **Task:** T22
- **Severity:** High
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U11: upload draft -> initials -> final v1 -> final v2; verify single `surat_keluar` and single `alokasi_nomor`, `versi_final_id` updated to v2, 4 total files (no duplicates); revise draft to trigger `perlu_paraf_ulang` and verify next final upload blocked.
- **Expected Behavior:** One linked outgoing reply record, correct final version, no reallocated number, zero copied files.
- **Observed Behavior:** `FinalReplyTest` passed as expected.
- **Impact:** Duplicate outgoing register entries for one reply.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `UploadFinalReply` action reusing `UploadReplyStage` and `AllocateOfficialNumber`, leveraging `uq_surat_keluar_surat_asal` with `lockForUpdate()`, plus allowing direct final PDF revision in `UploadReplyStage` when `tahap_balasan` is `paraf` or `final` and draft still matches.
- **Regression Test:** `tests/Feature/Document/FinalReplyTest.php`
- **Retest Evidence:** `php artisan test` -> `58 passed (491 assertions)` in `33.26s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-27 WIB).

## R23 — Unfinished request marked complete
- **Task:** T23
- **Severity:** High
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U12: attempt completion with empty note (both modes), attempt `butuh_balasan = true` without final reply/outgoing record, complete `butuh_balasan = false` without attachment, complete `butuh_balasan = true` after `UploadFinalReply` + replay, and race stale `TransferLetter` against committed `CompleteLetter`.
- **Expected Behavior:** Note always required; final reply and linked `surat_keluar` required only when `butuh_balasan` is true; global age stops at `selesai_pada`; stale send rejected with HTTP 409.
- **Observed Behavior:** Both `CompletionTest` cases passed after fixing `LetterTiming::umurGlobalDetik()` call name.
- **Impact:** Premature closure of letters requiring official response.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `CompleteLetter` action (`lockForUpdate()` on `surat` & open `perpindahan_surat`, idempotency key `selesai_surat`, mandatory note, final reply/`surat_keluar` check for `butuh_balasan`, `selesai_pada`, `AuditEvent`).
- **Regression Test:** `tests/Feature/Letter/CompletionTest.php`
- **Retest Evidence:** `php artisan test tests/Feature/Letter/CompletionTest.php` -> `2 passed (13 assertions)` in `9.24s`; prior full suite `59 passed` (same run); `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-27 WIB).

## R24 — Stale public file or lost elapsed time
- **Task:** T24
- **Severity:** High
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U13 and U18: complete letter at 03:00 UTC (2h active), mark old final version `aktif_publik = true`, verify non-Super Admin and missing reason rejected, reopen at 07:00 UTC (4h pause), verify `aktif_publik` revoked without deleting version, check `umurGlobalDetik()` at 08:00 UTC equals 3h (10800s), and re-complete.
- **Expected Behavior:** Old result access revoked; new cycle recorded; paused duration excluded from active time; only Super Administrator may reopen.
- **Observed Behavior:** Passed after adding fallback to `AuditEvent` (`letter.completed`) `aktor_jabatan_id` when no `perpindahan_surat` row exists yet.
- **Impact:** Serving revoked documents or wrong SLA duration.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `riwayat_status` table + `StatusHistory` model + `ReopenLetter` action (`manage-global-admin` gate, mandatory reason, revokes `aktif_publik` on old versions, adds completed pause to `total_jeda_detik`, restores custody with `buka_kembali` transfer, records `riwayat_status` and `AuditEvent`).
- **Regression Test:** `tests/Feature/Letter/ReopenLetterTest.php`
- **Retest Evidence:** `php artisan test tests/Feature/Letter/ReopenLetterTest.php` -> `1 passed (13 assertions)` in `9.54s`; prior full suite `60 passed`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-29 WIB).

## R25 — Ambiguous number or recipient disclosure
- **Task:** T25
- **Severity:** Critical
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U13: look up shared `nomor_asal` across FT and FE (ambiguous prompt), disambiguate with faculty+year (verify zero internal notes/contacts/names leaked), issue QR token (verify only SHA-256 hash stored), download public final PDF, rotate token (old returns 404), reopen letter (download returns 404), and request confidential letter download (403).
- **Expected Behavior:** Ambiguous lookup prompts faculty/year or QR; revoked QR fails; confidential letters blocked publicly; drafts/notes/contacts never exposed publicly.
- **Observed Behavior:** Both `PublicTrackingTest` cases passed as expected.
- **Impact:** Public disclosure of confidential or internal correspondence.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `token_pelacakan` table (SHA-256 `hash_token`), `TrackingToken`, `RotateTrackingToken` (revokes prior active token + `AuditEvent`), rate-limited `PublicTrackingController` (`/lacak`, `/lacak/{token}`, `/lacak/{token}/unduh`) using strict public allow-list DTO, and `resources/views/tracking/index.blade.php`.
- **Regression Test:** `tests/Feature/Tracking/PublicTrackingTest.php`
- **Retest Evidence:** `php artisan test` -> `63 passed (540 assertions)` in `40.44s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-29 WIB).

## R26 — Missed events or duplicate badges
- **Task:** T26
- **Severity:** Medium
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** Roll back DB transaction containing `OutboxMessage::enqueueOnce()` (verify 0 rows & 0 jobs); enqueue duplicate event key (verify 1 row & 1 job); execute `DispatchOutboxNotification`; call `/notifikasi/belum-dibaca` across FT/FE; verify `PositionPolicy::subscribeChannel`.
- **Expected Behavior:** Events dispatched post-commit only; duplicate keys deduplicated; isolated per authorized user/position.
- **Observed Behavior:** Both `WebNotificationTest` cases passed after fixing `Queueable::$afterCommit` conflict and wrapping dispatch inside `DB::afterCommit()`.
- **Impact:** Missed task alerts or cross-user event leakage.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `outbox` table (`uq_outbox_kunci_dedup`), `OutboxMessage::enqueueOnce()` with `DB::afterCommit()`, `DispatchOutboxNotification`, `routes/channels.php` wired to `PositionPolicy::subscribeChannel`, and `/notifikasi/belum-dibaca` reconnect endpoint.
- **Regression Test:** `tests/Feature/Notification/WebNotificationTest.php`
- **Retest Evidence:** `php artisan test` -> `65 passed (554 assertions)` in `61.65s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-29 WIB).

## R27 — Worker crash or duplicate deliveries
- **Task:** T27
- **Severity:** Medium
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U14: opt-out and live consent withdrawal (skip send); minimal message check (no notes/attachments); simulate timeout during transfer (verify transfer and web outbox stay committed, WA marked `tidak_diketahui`); non-Super Admin retry denied; Super Admin retry reconciles first as `terkirim` with zero duplicate resend; verify fresh worker lease skipped and expired lease recovered.
- **Expected Behavior:** Letter delivery unaffected; web notification preserved; failed/uncertain queue retryable with reconciliation and deduplication; zero private notes/attachments or plaintext phone numbers leaked.
- **Observed Behavior:** All 3 `WhatsappNotificationTest` cases passed on first run.
- **Impact:** Dropped or spammed external notifications.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `maks_percobaan`, `diambil_pada`, `id_pesan_penyedia` columns on `outbox`; `WhatsappProvider` contract + `FakeWhatsappProvider` (default DI binding); `SendWhatsappNotification` (atomic lease claim outside HTTP call, live opt-in check, minimal allow-listed message, sanitized error masking digits, bounded retries, reconciliation before resend); `RetryFailedWhatsappOutbox` (Super Admin only + `AuditEvent`).
- **Regression Test:** `tests/Feature/Notification/WhatsappNotificationTest.php`
- **Retest Evidence:** `php artisan test` -> `68 passed (581 assertions)` in `68.99s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-29 WIB).

## R28 — Wrong totals or cross-unit cached data
- **Task:** T28
- **Severity:** High
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U17: seed FT and FE letters plus active/cancelled FT outgoing letter; warm caches for FT and FE; render `/dashboard` for FT (verify no FE bleed); transfer FT letter to Dekan FT and complete it (verify live cache invalidation); revoke Dekan assignment and verify warm cache is never served.
- **Expected Behavior:** Totals match access scope exactly; caches properly scoped by `(user_id, jabatan_id, unit_id, role_hash, versi_akses)` and invalidated post-commit; never trust cache for permissions.
- **Observed Behavior:** `DashboardScopeTest` passed on first run.
- **Impact:** Leaked counts across faculties or stale management reports.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `DashboardSummaryQuery` (live permission check before cache read, WIB→UTC boundary counts, real aggregates, UUID version invalidation key), post-commit invalidation hooks in `TransferLetter` & `CompleteLetter`, `resources/views/dashboard.blade.php`, `/dashboard` route, and sidebar nav link.
- **Regression Test:** `tests/Feature/Dashboard/DashboardScopeTest.php`
- **Retest Evidence:** `php artisan test` -> `69 passed (595 assertions)` in `75.42s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-29 WIB).

## R29 — Export leakage or excessive memory
- **Task:** T29
- **Severity:** High
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U17: seed FT letters at `2026-11-30 16:59:59 UTC`, `17:00:00 UTC`, `2026-12-31 16:59:59 UTC`, `17:00:00 UTC` plus FE letter inside Dec 2026; include formula payloads (`=CMD|...`, `+628123`, `@SUM(A1:A2)`, `-2+3`, leading-space `  =HYPERLINK(...)`); tamper `?fakultas_id=`; test invalid month (`422`), printable disposition cross-faculty (`403`), and revoked assignment (`403`).
- **Expected Behavior:** Scoped exports, bounded memory streaming (`chunkById(200)`), accurate half-open WIB month boundaries, formula-injection-safe CSV text, `private, no-store` & `nosniff` headers.
- **Observed Behavior:** Both `ReportsAndExportTest` cases passed on first run.
- **Impact:** Data leakage or OOM during monthly recap exports.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `MonthlyRecapQuery` (`parseMonthRangeWib`, `baseQuery`, `csvSafe`), `ReportController` (`recap`, streamed `exportCsv` with `chunkById(200)`, `dispositionPrint`), `reports/recap.blade.php`, `reports/disposition-print.blade.php`, routes `/laporan/*`, and sidebar link.
- **Regression Test:** `tests/Feature/Report/ReportsAndExportTest.php`
- **Retest Evidence:** `php artisan test` -> `71 passed (628 assertions)` in `82.55s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-29 WIB).

## R30 — Mismatched counts or missing files
- **Task:** T30
- **Severity:** High
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing`
- **Anonymized Reproduction:** U15: run `esurat:import-legacy --dry-run` (verify 0 writes), then run twice on synthetic JSON snapshot with colliding `P-10` positions (`PPID FT 2`, `Kehumasan`), `2026` series max `575`, `2027` rollover, ambiguous `AF2` series, leading-zero `0575/UN9.FT/SK.AF.AF1/2026`, and missing file row (`file_exists: false`).
- **Expected Behavior:** Idempotent import, zero duplicate rows, ambiguous `P-10` and series quarantined/frozen, leading zeros preserved, rollover clean, zero notifications emitted.
- **Observed Behavior:** `LegacyImportTest` passed on first run.
- **Impact:** Broken migration counts or lost historical attachments.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** `karantina_impor_lama` table (`uq_karantina_asal_id_lama`), `LegacyImportQuarantine` model, and `esurat:import-legacy` Artisan command (`--dry-run`, idempotent upsert, zero outbox/job emission, reconciliation summary).
- **Regression Test:** `tests/Feature/Migration/LegacyImportTest.php`
- **Retest Evidence:** `php artisan test` -> `72 passed (645 assertions)` in `92.55s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-30 WIB).

## R31 — Slow tabs or N+1 queries
- **Task:** T31
- **Severity:** Medium
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, database `esurat_unsri_testing` (120 synthetic rows)
- **Anonymized Reproduction:** Compare SQL query counts between 25 and 100 rows on `/tugas-saya`, `/surat-masuk`, `/laporan/rekap-bulanan`; check warm vs cold `/dashboard` and `/surat-keluar/sk_dekan`; run `EXPLAIN` on 3 core indexed queries; measure gzip CSS/JS sizes.
- **Expected Behavior:** Constant SQL query count between 25 and 100 rows; indexed `EXPLAIN` plans; JS <= 90 KiB and CSS <= 45 KiB gzipped.
- **Observed Behavior:** `QueryScalingTest` passed (zero N+1); JS gzip `23.26 KiB`, CSS gzip `13.16 KiB`; all 3 `EXPLAIN` queries used designed indexes with `Backward index scan`. Note: full 100k/500k 50-session steady load & p50/p95/p99 remain UNVERIFIED on staging.
- **Impact:** Degraded UX under realistic multi-faculty load.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** Added `SyntheticLoadSeeder` (configurable `ESURAT_LOAD_COUNT`) and `QueryScalingTest` guarding constant SQL scaling across all list routes.
- **Regression Test:** `tests/Feature/Performance/QueryScalingTest.php`
- **Retest Evidence:** `php artisan test tests/Feature/Performance/QueryScalingTest.php` -> `1 passed (16 assertions)` in `33.79s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}` (2026-12-30 WIB).

## R32 — Undetected regression or unrecoverable deployment
- **Task:** T32
- **Severity:** Critical
- **Environment:** Windows (Laragon), PHP `8.3.6`, MySQL `8.0.30`, Laravel `13.49.0`, databases `esurat_unsri` & `esurat_unsri_testing`
- **Anonymized Reproduction:** Execute full PHPUnit acceptance suite (`U01`–`U18`), Pint style check, production Vite build, `queue:restart`, `migrate:status`, and `mysqldump` backup + restore rehearsal into `esurat_unsri_testing`.
- **Expected Behavior:** All acceptance tests pass; production assets within budgets; backup restore and rollback documented and verified; zero unresolved critical/high bugs.
- **Observed Behavior:** All checks passed cleanly: `73 passed (661 assertions)`, Pint passed, Vite build within budgets (`13.72 kB` CSS / `23.90 kB` JS gzip), `38/38` tables restored cleanly. Note: 8 explicit `UNVERIFIED` items remain documented in `docs/recovery-runbook.md` (PHP 8.4/MySQL 8.4 LTS target CI, antivirus, live WA gateway, 6 legacy SOP matrices, 100k/500k load test, live legacy DB dump, manual visual checks, multi-process stress test).
- **Impact:** Unrecoverable production incident or silent regression.
- **Owner:** Engineering Agent
- **State:** Tested without reproduction
- **Cause:** —
- **Fix:** Cleaned `ReopenLetter` unused key, completed post-commit dashboard cache invalidation hooks across `RegisterFacultyArchive`, `ReopenLetter`, and `UploadFinalReply`, and added `docs/recovery-runbook.md`.
- **Regression Test:** Full suite (`73 passed, 661 assertions`) + `mysqldump`/restore rehearsal
- **Retest Evidence:** `php artisan test` -> `73 passed (661 assertions)` in `70.63s`; `php vendor/bin/pint --test` -> `{"tool":"pint","result":"passed"}`; `npm run build` -> `built in 3.62s` (2026-12-30 WIB).
