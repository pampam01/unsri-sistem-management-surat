# E-Surat UNSRI — Task Backlog

Rules:
- Keep **exactly one** task `in_progress` at a time.
- Execute tasks in order unless an explicit dependency requires a documented adjustment.
- Never mark a task `done` without test evidence recorded in its `tasks/Txx.md` file.
- See `ESurat_UNSRI_v2/Spesifikasi_ESurat_UNSRI_v2.md` (Section 12) and `ESurat_UNSRI_v2/esurat-unsri/SKILL.md`.

| ID | Deliverable | Risk | Status | Task File |
|---|---|---|---|---|
| T01 | MySQL foundation | R01 · Schema drift or silent truncation | done | [tasks/T01.md](tasks/T01.md) |
| T02 | Organization | R02 · Duplicate positions across faculties | done | [tasks/T02.md](tasks/T02.md) |
| T03 | Accounts and policies | R03 · Privilege leaks across roles | done | [tasks/T03.md](tasks/T03.md) |
| T04 | Authentication | R04 · Stale sessions or leaked secrets | done | [tasks/T04.md](tasks/T04.md) |
| T05 | Delegation | R05 · Overlapping substitutes | in_progress | [tasks/T05.md](tasks/T05.md) |
| T06 | Design system | R06 · Low contrast or inaccessible controls | pending | [tasks/T06.md](tasks/T06.md) |
| T07 | Master data | R07 · P-10 collision or missing instructions | pending | [tasks/T07.md](tasks/T07.md) |
| T08 | Program submission | R08 · Origin spoofing or lost destination | pending | [tasks/T08.md](tasks/T08.md) |
| T09 | PPID recommendation | R09 · Incorrect ranking or forced assignment | pending | [tasks/T09.md](tasks/T09.md) |
| T10 | Takeover | R10 · Two agents process one pending request | pending | [tasks/T10.md](tasks/T10.md) |
| T11 | Archive registration | R11 · Duplicate local numbers | pending | [tasks/T11.md](tasks/T11.md) |
| T12 | Transfer | R12 · Double click or stale holder | pending | [tasks/T12.md](tasks/T12.md) |
| T13 | Interfaculty routing | R13 · Repeated registration on return | pending | [tasks/T13.md](tasks/T13.md) |
| T14 | Return | R14 · Lost history or invalid previous position | pending | [tasks/T14.md](tasks/T14.md) |
| T15 | Copies | R15 · Duplicate recipients or unintended control | pending | [tasks/T15.md](tasks/T15.md) |
| T16 | Inbox and history | R16 · Wrong age or unrelated rows | pending | [tasks/T16.md](tasks/T16.md) |
| T17 | Disposition dialog | R17 · Clipped actions or missing fields | pending | [tasks/T17.md](tasks/T17.md) |
| T18 | Private uploads | R18 · Partial files or accidental exposure | pending | [tasks/T18.md](tasks/T18.md) |
| T19 | Draft and initials | R19 · Old approvals reused after edit | pending | [tasks/T19.md](tasks/T19.md) |
| T20 | Number allocation | R20 · Gaps reused or duplicate series | pending | [tasks/T20.md](tasks/T20.md) |
| T21 | Outgoing register | R21 · Inconsistent per-type controls | pending | [tasks/T21.md](tasks/T21.md) |
| T22 | Final reply | R22 · Duplicate registration on repeated upload | pending | [tasks/T22.md](tasks/T22.md) |
| T23 | Completion | R23 · Unfinished request marked complete | pending | [tasks/T23.md](tasks/T23.md) |
| T24 | Reopening | R24 · Stale public file or lost elapsed time | pending | [tasks/T24.md](tasks/T24.md) |
| T25 | Tracking | R25 · Ambiguous number or recipient disclosure | pending | [tasks/T25.md](tasks/T25.md) |
| T26 | Web notifications | R26 · Missed events or duplicate badges | pending | [tasks/T26.md](tasks/T26.md) |
| T27 | WhatsApp | R27 · Worker crash or duplicate deliveries | pending | [tasks/T27.md](tasks/T27.md) |
| T28 | Dashboard | R28 · Wrong totals or cross-unit cached data | pending | [tasks/T28.md](tasks/T28.md) |
| T29 | Reports | R29 · Export leakage or excessive memory | pending | [tasks/T29.md](tasks/T29.md) |
| T30 | Legacy import | R30 · Mismatched counts or missing files | pending | [tasks/T30.md](tasks/T30.md) |
| T31 | Performance | R31 · Slow tabs or N+1 queries | pending | [tasks/T31.md](tasks/T31.md) |
| T32 | Release rehearsal | R32 · Undetected regression or unrecoverable deployment | pending | [tasks/T32.md](tasks/T32.md) |
