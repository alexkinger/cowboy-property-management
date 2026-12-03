# security/

Shared helpers for authentication, session management, authorization, and CSRF. Pattern from Week 8 (Lab 7 `includes/auth.php`): one consistent security decision for every protected page, not menu-only hiding.

- `auth.php`
  - `startSecureSession` sets cookie params (`httponly`, `samesite=Lax`, `secure` under HTTPS) before `session_start`
  - `authenticateUser` prepared SELECT by username, Active status, `password_verify`; one generic failure message
  - `establishSession` `session_regenerate_id(true)` (session fixation control) then stores a minimal trusted identity: `user_id`, `display_name`, `role`, `renter_id`, `last_activity`
  - `requireLogin` session guard: no session, idle over 1200 seconds, or Inactive account all redirect to login; reloads the user row on every request
  - `requireRole` role check; other roles redirect to `unauthorized.php`
  - `isAdmin`, `sessionRenterId` support ownership checks in SQL on shared pages
  - `csrfToken`, `csrfField`, `verifyCsrfToken` (`hash_equals`, 403 on failure)
  - `logoutSession` clears `$_SESSION`, expires the cookie, `session_destroy()`
- `validation.php` server-side validation (`cleanText`, `cleanId`, `cleanMoney`, `cleanDate`, `cleanPeriod`, `cleanChoice`, `validateUsername`, `validatePasswordStrength`) and output encoding (`escapeHtml` = `htmlspecialchars` with `ENT_QUOTES`)

Order on every page: authenticate first (`requireLogin`), then authorize (`requireRole` or ownership in the query). All SQL goes through PDO prepared statements. All state-changing forms carry a CSRF token.
