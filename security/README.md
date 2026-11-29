# security/

- `auth.php` — session startup (httponly/samesite cookie), `authenticateUser` (`password_verify`), `establishSession` (`session_regenerate_id`), `requireLogin` (session check + 20-min idle timeout on every page), `requireRole` (redirects to `unauthorized.php`), `logoutSession` (full session destroy), CSRF token helpers
- `validation.php` — input sanitization (`cleanText`, `cleanId`, `cleanMoney`, `cleanDate`, `cleanPeriod`, `cleanChoice`, username/password rules) and output escaping (`escapeHtml`)

Every page except `login.php` starts with `requireLogin($pdo)`; admin-only pages add `requireRole($user, ['Admin'])`. All forms carry a CSRF token verified on POST. All SQL goes through PDO prepared statements.
