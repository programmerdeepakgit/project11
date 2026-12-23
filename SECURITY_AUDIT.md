# Security Review — Prakash Digital X-Ray & Ultrasound

Review branch: `security-hardening`
Baseline: `main`
Scope: PHP backend, authentication, private report access, uploads, installer, payment workflows, and server configuration.

## Important findings confirmed from source review

### High — Patient report download authorization is too broad
File: `api/report-download.php`

The report download endpoint currently treats any authenticated admin or staff session as authorized to download any report by numeric report ID. It does not check a staff member's report-view permission or limit the download to the appointment being viewed. This creates an insecure direct-object-reference risk for private medical records.

Required remediation:
- Require an explicit administrative or report-view permission for staff.
- Keep patient-portal access bound to the exact appointment authenticated in `$_SESSION['report_auth']`.
- Do not treat the mere existence of an authenticated session as sufficient authorization.
- Preserve the existing download URL and response behavior for authorized users.

### High — Payment-proof and prescription downloads also use broad session checks
File: `api/report-download.php`

The `payment_proof` and `prescription` branches only check whether any authenticated session exists. They do not enforce a relevant role/permission check or verify that the requested record is within the staff member's permitted scope.

Required remediation:
- Enforce the appropriate permission for each document type.
- Restrict access to authorized admin/operator roles and preserve current dashboard workflows.
- Keep these files private and avoid exposing their storage paths.

### High — Installer POST actions have no visible CSRF validation
File: `install/index.php`

The installer processes database configuration, schema import, administrator creation, and final configuration writes through POST actions. The reviewed POST handler does not validate a CSRF token.

Required remediation:
- Add server-side request-origin/CSRF protection to installer state-changing actions.
- Keep the existing wizard appearance and steps unchanged.
- Ensure the installer remains locked after successful setup and cannot be re-run against an installed instance.

### Medium — Client IP trusts an unvalidated forwarding header
File: `app/bootstrap.php`

The `client_ip()` helper trusts the first value in `HTTP_X_FORWARDED_FOR` without validating that the request came through a trusted proxy. This can undermine IP-based login/report throttling and audit attribution.

Required remediation:
- Use `REMOTE_ADDR` by default.
- Only honor forwarding headers when the hosting environment has a documented trusted-proxy configuration.
- Validate accepted IP values before use.

### Medium — Session cookie security depends on HTTPS detection
File: `app/bootstrap.php`

The session cookie uses HttpOnly and SameSite=Lax, which are positive controls. The Secure flag is based on direct server variables and may not reflect HTTPS termination at a trusted proxy.

Required remediation:
- Keep Secure enabled for HTTPS production requests using a trusted deployment-aware detection strategy.
- Do not trust arbitrary client-supplied forwarding headers.

### Medium — Upload validation should be enforced at every call site
File: `app/Core/Uploader.php`

The uploader checks upload status, size, and MIME type and generates random filenames. These are useful safeguards. The review still needs to verify every upload call site, storage exposure rules, and whether uploaded content can be served inline.

Required remediation:
- Confirm all upload destinations are outside the public web root or deny direct web access.
- Apply per-purpose MIME allowlists and size limits at every call site.
- Serve private documents only through permission-checked download handlers.

## Confirmed positive controls

- Database access uses PDO prepared statements and disables emulated prepares.
- CSRF helper uses a random session token and `hash_equals`.
- Admin and staff passwords use `password_verify` and `password_hash`.
- Login attempts are counted and throttled.
- Login success regenerates the session ID.
- Upload filenames are generated randomly and MIME type is checked using Fileinfo.

## Review limitations

This is an initial source-based review, not a claim that the whole application has passed security testing. The remaining review must cover every admin/staff action, payment state transition, appointment/report query, upload call site, schema constraint, and production server behavior. No live database or production patient data has been accessed.

## Preservation requirements

- Do not redesign or restyle the public website, admin dashboard, or staff dashboard.
- Do not change existing navigation, page structure, labels, animations, or responsive behavior.
- Do not remove or rename existing features, routes, database tables, or workflows.
- Do not run schema imports, destructive tests, or production data mutations as part of this review.
- Submit backend security changes separately for review before merging into `main`.
