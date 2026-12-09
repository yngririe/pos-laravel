# Authentication

**Status:** Implemented  
**Reviewed:** 27 November 2026

## Current behavior

- `GET /login` shows the login page; `POST /login` (throttled 10/min) signs in with **username + password** through `Auth::attempt`, regenerates the session, and redirects by role: superadmin to `/super`, owner to `/owner`, admin and cashier to `home`. A failure returns "Invalid username or password."
- `GET /logout` signs out, invalidates the session and CSRF token, and redirects to login. It is a GET on purpose because the navbar buttons use `window.location.href`.
- `GET /` redirects to `home` when signed in, otherwise to `login`.
- Login and reset pages are guest-only. Everything else is behind `auth`.
- Four roles exist: `superadmin`, `owner`, `admin` and `cashier`. Sign-in is refused (and an open session ends on the next request, via `EnsureActiveAccount`) when `users.status` is not `active`, when the user's branch is disabled, or when their business is disabled (`User::signInError()`).

## Gaps and acceptance direction

- Logout over GET (see [security](../../../security.md)).
- A disabled account (`status` other than `active`) can still sign in.
- Verified by static review only. Owner verification is pending.

## Source evidence

`routes/web.php`, `app/Http/Controllers/Auth/AuthController.php`, `resources/views/auth/login.blade.php`, `app/Models/User.php`

## Related documentation

See [domain status](../../../domain-feature-status.md), the relevant [domain page](../../../domains/), and the [feature implementation guide](../../../feature-implementation-guide.md).

## Note (9 December 2026)

The login form no longer trims the password (only the username), and the password-reset form no longer trims the new password, so a password with leading or trailing spaces is stored and checked exactly as typed. Not yet run.
