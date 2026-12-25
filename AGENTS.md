# AGENTS.md — E-Surat UNSRI

## Source of Truth
- Specification: `ESurat_UNSRI_v2/Spesifikasi_ESurat_UNSRI_v2.md`
- Project skill: `ESurat_UNSRI_v2/esurat-unsri/SKILL.md`
- Backlog: `TASKS.md` (exactly one task `in_progress` at a time)
- Risk & bug register: `BUGS.md`
- Task details & evidence: `tasks/T01.md` – `tasks/T32.md`

## Conventions
- **Naming (user-approved override of Spec §9):** Domain database tables, columns, indexes, and safe domain helper methods/constants use **Indonesian** (`unit`, `jabatan`, `pegawai`, `peran`, `izin`, `peran_izin`, `penugasan`, etc.). Laravel core tables/columns (`users`, `sessions`, `cache`, `jobs`, `password_reset_tokens`, `id`, `created_at`, `updated_at`), filenames, class names, and framework-required method names (`casts()`, `booted()`, policy hooks, PHPUnit `test_*`) remain **English** so framework conventions never break.
- User-facing UI text and business vocabulary: **Indonesian** (via translation keys).
- Architecture: Single Laravel modular monolith, MySQL InnoDB (`utf8mb4`), Eloquent ORM, Blade + Alpine.js + Tailwind. Apply YAGNI to every dependency.
- Keep controllers thin: Form Request -> Policy -> Action (DB transaction) -> Model -> Job (post-commit).
- Store timestamps in **UTC**; display in **Asia/Jakarta (WIB)**.

## Local Commands
- Test suite (MySQL `esurat_unsri_testing`): `php artisan test`
- Code style check: `vendor/bin/pint --test`
- Format code: `vendor/bin/pint`
- Migrations: `php artisan migrate`, `php artisan migrate:rollback`, `php artisan migrate:fresh`

## Environment Notes
- Target in spec: PHP 8.4, MySQL 8.4 LTS.
- Local workspace (Laragon): PHP 8.3.6 (PATH), MySQL 8.0.30 (`127.0.0.1:3306`, user `root`). Record exact versions in every task's evidence section.
- Do not touch databases other than `esurat_unsri` and `esurat_unsri_testing`.
- Preserve `ESurat_UNSRI_v2/` unmodified.
