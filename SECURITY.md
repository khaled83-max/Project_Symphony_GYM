# GymPulse security audit

Scope: the Symfony application in `gympulse/`, reviewed on 24 December 2026.
Method: source review, proof-of-concept requests against the running code, a browser check of the Content Security Policy, and an automated regression suite.

**Result:** 12 issues found and fixed. The most serious one let a disabled member keep using an open session. The suite `tests/smoke_security.php` (104 checks) covers the controls below.

The legacy code in `gym_oop/` is kept for reference only. It was not audited and must not be deployed.

## Threat model

| Actor | Goal | Main defences |
|---|---|---|
| Anonymous visitor | Reach accounts or the back office, guess passwords | Firewall, `access_control`, login throttling |
| Member | Read or change another member's data, pay less, overbook a class, become admin | Voters, server-side calculation, row locking, form field allow-lists |
| Malicious website | Trigger actions in a logged-in browser | CSRF tokens, `SameSite=Lax` cookies, `frame-ancestors 'none'` |
| Content author | Run script in other users' browsers | Twig escaping, nonce-based CSP, upload validation |
| Mistaken administrator | Save values that break prices or capacity | Entity constraints, prices computed from the plan |

Out of scope: hosting, TLS, the database server and real payment processing (checkout records a subscription without charging).

## Findings and fixes

| # | Severity | Finding | Fix |
|---|---|---|---|
| 1 | High | A disabled user kept full access until logging out, because `UserChecker` only runs at login. | `User::isEqualTo()` ends the session on the next request when the account is disabled or its roles, email or password change. |
| 2 | Medium | A fixed `APP_SECRET` was committed in `.env`. A server using it would sign remember-me cookies with a public key. | `.env` is now empty, so pages that need the secret fail in production until one is set. Dev and test use throwaway values. |
| 3 | Medium | Cart quantity had no upper limit. A tampered value reached 9.2 × 10¹⁸ and made checkout fail with a 500. | Quantity is limited to 1–10 in `CartService` and checked again at checkout. |
| 4 | Medium | An administrator could set a class capacity below its confirmed bookings, or move a slot to a smaller class. | Both edits are refused with a form error. |
| 5 | Medium | The admin subscription edit form accepted any posted total price. | The field is read-only. The server sets the price from the plan. |
| 6 | Medium | There was no Content Security Policy. | A nonce-based CSP was added and inline event handlers moved to `assets/app.js`. |
| 7 | Low | Retired plans were visible through `?active=0` or by id, and could be added to the cart. Checkout already refused them. | Only administrators can see them, and the cart refuses them. |
| 8 | Low | A rejected profile edit (for example, an email already in use) left bad data in the session and logged the user out. | The user is reloaded from the database after a failed edit. |
| 9 | Low | Deleting a plan broke the cart page (500) for anyone who had it in their cart. | The cart shows the missing item with a working Remove button. |
| 10 | Low | Oversized prices or calories, empty subscription dates and huge page numbers caused 500 errors in the back office. | Range constraints, nullable date setters and a page limit. |
| 11 | Low | Five admin controllers relied only on the `^/admin` URL rule. | They now also declare `#[IsGranted('ROLE_ADMIN')]`. |
| 12 | Low | `bcmath` is required for price calculation but was not declared. | `ext-bcmath` added to `composer.json`. |

## Controls verified

| Area | Status |
|---|---|
| Password hashing | `auto` hasher; stored values are bcrypt or argon2 |
| Login throttling | Already enabled: 5 attempts per 15 minutes |
| Cookies | Session and remember-me: `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS |
| RBAC | All 62 admin endpoints redirect anonymous users to login and return 403 to members |
| IDOR | Voters protect bookings, subscriptions and calorie entries |
| CSRF | All 20 POST-only routes tested, plus the calorie, logout and Symfony forms, refuse forged tokens |
| XSS | Twig auto-escaping everywhere, no `\|raw`, no inline handlers |
| SQL injection | Doctrine queries with bound parameters |
| Uploads | Type checked from file content (JPEG, PNG, WebP), 2 MB limit, extension derived from content, unique name |
| Prices and calories | Always computed from database records; posted totals are ignored or refused |
| Overbooking | Row lock in a transaction. Six parallel processes competing for one seat produce one booking |
| Error pages | Custom 403, 404 and 500 pages in `prod`, with no stack trace, path or exception message |

### HTTP headers

Set by `SecurityHeadersSubscriber` on every Symfony response:

| Header | Value |
|---|---|
| `X-Frame-Options` | `DENY` |
| `X-Content-Type-Options` | `nosniff` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `Permissions-Policy` | camera, microphone, geolocation and payment disabled |
| `Strict-Transport-Security` | one year, HTTPS only |
| `Content-Security-Policy` | see below |

- **Scripts:** this site only. The inline scripts written by `importmap()` carry a nonce that changes on each request. `unsafe-inline` and `unsafe-eval` are not allowed.
- **Styles:** this site and Google Fonts. `style=""` attributes are allowed because templates use them; inline `<style>` blocks are not.
- **Compatibility:** checked in Chrome. Bootstrap components, all Chart.js charts, confirmation dialogs and the cart work without violations.

For new templates, do not use `onclick` or `onsubmit`. Add `data-confirm="Message"` to a form to ask for confirmation. Inline scripts need `nonce="{{ csp_nonce() }}"`.

## Remaining risks

| Risk | Recommendation |
|---|---|
| A quantity of 3 costs three times the price but still grants one plan duration. | Team decision: extend the duration, or remove the quantity field. |
| Dependencies were not checked against the advisory database during this audit, and `composer.json` sets advisory blocking to `false`. | Run `composer audit` before release. |
| Registration is not rate limited and reveals whether an email is registered. | Add a rate limiter and email verification. |
| Changing the account email does not ask for the current password. | Ask for it, as the password form does. |
| Files in `public/uploads/` are served by the web server, without the headers above. | Set `nosniff` there and disable PHP execution in that folder. |
| The old `APP_SECRET` remains in Git history. | Never reuse it on a server. |

## Production checklist

1. In `gympulse/.env.local`, set `APP_ENV=prod`, a dedicated database user, and `APP_SECRET` to the output of `openssl rand -hex 32`.
2. Run `composer install --no-dev --optimize-autoloader`, `php bin/console asset-map:compile` and `php bin/console cache:clear`.
3. Serve only `gympulse/public/`, over HTTPS.
4. Do not load the fixtures: their passwords are public.

## Running the security suite

From `gympulse/`, with the test database ready (see the [README](README.md#testing-and-quality-checks)):

```bash
php tests/smoke_security.php
```

It prints `[PASS]` or `[FAIL]` per check and exits with a non-zero code on failure. It uses only the `gympulse_test` database, creates its own accounts and records, and removes them at the end even if a check fails. The last two checks compare the database content and upload folders with their initial state.

## Reporting a vulnerability

Contact a team member privately rather than opening a public issue.
