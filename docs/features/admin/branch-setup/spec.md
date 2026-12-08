# Branch Setup

**Status:** Replaced on 7 December 2026 by [superadmin branches and accounts](../../superadmin/branches-and-accounts/spec.md).
**Reviewed:** 7 December 2026

## What changed

- The public `GET /branches/create` and `POST /branches` pages, `Admin\BranchController`, the `admin.branches.create` view and `config/pos.php` (`BRANCH_SETUP_KEY`) were **removed**. Nobody can create a branch without signing in as a superadmin.
- Branches are now rows in the `branches` table. The superadmin adds them at `/super/branches/create` and then adds the branch's admin account at `/super/accounts/create`.
- Seeding (`DatabaseSeeder`) still creates a first admin and its `branches` row for a clean install.

## Follow-up for the owner

- `BRANCH_SETUP_KEY` in `.env` (local and live) is no longer read. Remove it when convenient.

## Source evidence

`routes/web.php`, `app/Http/Controllers/Super/BranchController.php`, `app/Models/Branch.php`
