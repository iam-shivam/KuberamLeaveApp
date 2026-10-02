# Leave Application Release-Candidate Audit

Date: 2026-10-02

This checkpoint is based on the current dirty working tree. Pre-existing changes were preserved. No repository reset, commit, deployment, production service change, company-data import, production schema migration/seeding, credential rotation, or backup modification was performed.

The application is **not production-ready**. Several critical accounting, credential-history, private-storage, policy, and database-integration gates remain open.

## Environment and architecture

| Area | Verified evidence | Current state |
| --- | --- | --- |
| PHP | `C:\xampp\php\php.exe -v` | PHP 8.2.12 CLI, using `C:\xampp\php\php.ini`; MySQLi, PDO MySQL, OpenSSL, mbstring, fileinfo, and session extensions are available. |
| Database tooling | XAMPP binaries | MariaDB client/server 10.4.32 are installed. No MariaDB service or listener was running on port 3306. |
| Web server | XAMPP binary and config | Apache 2.4.58, `mod_rewrite` loaded, document root `C:/xampp/htdocs`, and `AllowOverride All`. No Apache process was running before testing. |
| JavaScript runtime | `node --version` | Node.js 22.14.0. |
| Browser tools | Installed executable metadata | Microsoft Edge 154.0.4258.48 and Chrome 154.0.8037.93 are installed. Edge DevTools Protocol was used for exact viewport checks. |
| Routing | `index.php`, `view/`, `controller/` | Direct PHP entry points and form-action controllers; no framework router. Navigation visibility is not treated as authorization. |
| Data access | `model/ConnectionModel.php`, `model/DbOperationModel.php` | MySQLi with both prepared statements and legacy SQL composition. Database configuration now comes from explicit environment values. |
| Active UI | `view/includes/header.php`, `view/includes/footer.php` | Bootstrap 5.3.3, Bootstrap Icons 1.11.3, FullCalendar 6.1.11, Chart.js 4.4.2, custom CSS, and vanilla JavaScript. |
| Legacy UI assets | `assets/bootstrap/`, `assets/js/jquery-1.11.1.min.js` | Bootstrap 3.3.4 and jQuery 1.11.1 remain copied into the repository but are not loaded by the shared header. |
| Mail | `vendor/swiftmailer/swiftmailer/VERSION` | SwiftMailer 5.3.1 is manually vendored. There is no root Composer manifest or lockfile. |
| Storage engines | Reviewed SQL DDL and isolated runtime query | Every surveyed production DDL declaration specifies InnoDB. All 26 tables created by the bounded integration schema reported InnoDB at runtime. This is not evidence for the production database. |
| Tests | `tests/`, root test script | The new authorization suite fails closed unless it receives an explicit loopback, non-3306, test-named database and `.test-runtime` session path. Older database scripts still lack equivalent guards. |

## Test-environment status

- The existing XAMPP MariaDB target, port 3306, and any existing database were not started, stopped, imported, dropped, or modified.
- Guarded target: `APP_ENV=test`, host `127.0.0.1`, port `43306`, database `leaveapp_authz_test`, database-scoped user `leaveapp_test_runner`, and a randomized disposable datadir under `C:\tmp\olma-authz-db-<random>`.
- The server bound only to loopback. Passwordless application-user access was denied. The test runner independently requires the exact host `127.0.0.1`, port `43306`, database `leaveapp_authz_test`, user `leaveapp_test_runner`, a non-empty password, a datadir basename beginning `olma-authz-db-`, a test environment, and a session path inside `.test-runtime`.
- No repository dump was imported. `tests/integration/authorization_schema.sql` is DDL-only and was assembled from the reviewed base/RBAC/central-leave/cancellation structures needed by the exact queries under test. `tests/integration/authorization_fixtures.sql` contains only reserved-domain synthetic identities and records.
- Fixtures: synthetic Super Administrator, HR Administrator, Supervisor A, Supervisor B, Employee A1, Employee A2, Employee B1, and an unassigned employee, plus baseline leave types, allocations, pending/recommended/rejected/approved/cancelled requests, harmless text attachments, and isolated accounting-race records loaded only after the authorization matrix. A1/A2 initially report to Supervisor A; B1 reports to Supervisor B; A2 and B1 share a department to prove department equality grants no scope.
- Runtime checks reported 26 tables, zero non-InnoDB tables, eight employee identities, and zero non-synthetic email domains. The reporting-scope and submission-key migrations passed immediate reruns without duplicate schema state. The final expanded run completed 135 assertions with no failure.
- `tests/integration/run_authorization_suite.ps1` creates a randomized root credential and database-scoped test user, starts MariaDB and PHP on loopback-only test ports, sets an isolated session directory, runs the suite, and removes the processes, credentials, sessions, workspace runtime, and randomized datadir in `finally`.
- A prior workspace-backed datadir reproduced a MariaDB 10.4.32 Windows InnoDB crash during DDL and was abandoned without application data. Final runs used fresh `C:\tmp` targets and left ports `43306`/`48080`, `.test-runtime`, and randomized test datadirs clean.
- Generated database credentials, session identifiers, and attachment contents were not recorded in this audit.

## Findings

| Severity | Classification | Remediation state | Evidence | Affected behavior | Required next verification |
| --- | --- | --- | --- | --- | --- |
| Critical | Confirmed defect | **Partially remediated** | `config/database.php`, `config/smtp_config.php`, `model/ConnectionModel.php`, tracked SQL/README history | Active code contained hardcoded database and SMTP credentials and unsafe database fallbacks. Active defaults are removed, but tracked artifacts/history may still contain exposed values. | Authorized owners must rotate every exposed value, verify old values fail, scrub deployment artifacts/history under an approved incident process, and test environment-provided replacements. |
| Critical | Confirmed defect | **Verified contained; replacement pending** | `controller/vendorSwiftMailerController.php`, `model/LoginModel.php`, `model/vendorSwiftMailerModel.php`, `view/recoverPassword.php` | Recovery authenticated a session from an email lookup and sent/logged the stored password value or hash. The endpoint now returns a neutral 503, the form/query/mailer path is removed, and credential-bearing fallback logs are removed. | Implement and test a single-use, short-expiry, hashed reset-token flow with throttling and session invalidation before re-enabling self-service recovery. |
| Critical | Confirmed defect | **Local Apache mitigation verified; architecture open** | root and directory `.htaccess` files; public document-root layout | SQL, configuration, logs, uploads, test entry points, environment templates, and Git metadata could be reachable from the document root without server denial. Local Apache now returns 403 for all tested sensitive paths while public CSS remains 200. | Re-test the production web server, remove dumps from deploy artifacts, and move private uploads outside the document root. `.htaccess` is not a substitute for private storage. |
| Critical | Confirmed defect | **Patched and concurrency-verified** | `model/LeaveDecisionService.php`, `controller/LeaveApplicationController.php`, approval/cancellation compatibility methods | Final approval now locks the application and shared employee/type credit row, then commits state, one debit, balance, accounting audit, decision history, and notification on one connection. Approved cancellation uses the same boundary and lock order for reversal. | Retain real-process races and failure injection in guarded CI; production remains blocked by unrelated gates and full migration/restore evidence. |
| Critical | Confirmed defect | **Patched and concurrency-verified** | `model/LeaveSubmissionService.php`, `database/migration_atomic_leave_submission.sql`, `controller/LeaveApplicationController.php` | Final submission previously checked balance and overlap on separate autocommit connections, inserted separately, found the latest row racily, then notified on another connection. Submission now locks the employee and shared credit resource, revalidates days/balance/cross-type overlap, and commits one application, history row, and notification atomically. | Apply/rehearse the additive migration through the approved deployment chain; retain real-process final-unit, idempotency, overlap, and decision-interaction races in guarded CI. |
| High | Confirmed defect | **Patched and integration-verified** | `controller/GetEmployeeDetailsController.php`, `model/RbacModel.php` | Self access remains allowed; HR/super-admin access remains permission-backed; supervisors need `leave.recommend` plus a current direct-report assignment. Supervisor contact details are redacted and private-document links remain unavailable. | Production HR/data owners must populate reviewed assignments; null assignments intentionally fail closed. |
| High | Confirmed defect | **Patched and integration-verified** | `model/LeaveApplicationModel.php` | Rejected-history predicates remain employee-scoped. Employee A and Employee B rejected-filter pages showed only their respective synthetic request IDs. | Retain this test in CI against a disposable database. |
| High | Confirmed defect | **Patched and integration-verified** | `controller/LeaveDocumentController.php`, `controller/DocumentController.php`, `view/includes/security.php`, `model/RbacModel.php` | Cross-owner document access now requires both configured `document.view` and `document.download`; role IDs and `employee.view` no longer bypass document authorization. Explicit HR and super-admin download denials were honored. | Move private files outside the document root and repeat against the production web-server topology. |
| High | Confirmed defect | **Patched and integration-verified** | `controller/LeaveApplicationController.php`, `model/LeaveApplicationModel.php`, `model/LeaveDecisionService.php` | Recommendation, approval, and rejection accepted illegal states or self-decisions; repeated approval duplicated effects; malformed IDs silently redirected. Mutations are POST-only, IDs are positive integers, self-decisions fail, and final approval uses a locked conditional transition. | Retain sequential and concurrent repeat tests; define any future rejection-reason policy separately. |
| High | Confirmed defect | **Patched and HTTP-verified for bounded paths** | `controller/LogoutController.php`, `controller/LeaveTypeController.php`, shared views/security | Logout was a GET that only unset variables; leave-type status toggling mutated through GET while the CSRF helper ignored GET. Logout and toggling are now POST-only with CSRF; logout expires the cookie and destroys server state. | Authenticated browser checks for all three logout controls and successful leave-type POST against the isolated database. |
| High | Confirmed defect | **Open** | PHP session defaults and scattered `session_start()` calls | CLI/runtime defaults show strict mode off, Secure off, HttpOnly unset, and SameSite unset. Session initialization is not centralized. | Introduce a shared session bootstrap, test HTTPS/proxy behavior, fixation, timeout, logout, and cookie attributes without breaking local/test configuration. |
| High | Confirmed defect | **Open** | `model/LoginModel.php` | Login regenerates the session ID, but no request throttling or account/IP backoff was found. Failed identifiers are written to audit descriptions. | Define approved throttling, retention, privacy, and lockout behavior; test distributed and account-targeted attempts. |
| High | Confirmed drift | **Partially remediated** | `database/migration_employee_rbac_onboarding.sql`, `database/migration_reporting_manager_scope.sql`, onboarding/notification models | The supervisor role and recommendation permission are now forward-migrated and integration-tested. Older onboarding-state and notification enum drift remains. | Rehearse the complete migration chain on an approved sanitized restore and reconcile the remaining state/enum drift separately. |
| High | Confirmed defect | **Partially remediated and integration-verified** | `model/LeaveApplicationModel.php::notApproved()` | Final rejection now preserves the request, records the rejecting actor, sets rejected states, leaves credits/ledger unchanged, and creates the intended notification/audit entry. The schema still has no approved rejection-reason/timestamp fields. | Confirm rejection reason/retention requirements, then add a forward-only migration and tests if approved. |
| High | Confirmed defect | **Open** | `view/LeaveApplication.php`, `model/LeaveCreditModel.php` | Opening a dashboard can trigger monthly accrual writes and DDL. | Move to an authenticated scheduled CLI job and test repeat/concurrent runs, recovery, caps, periods, and catch-up behavior. |
| Medium | Confirmed defect | **Partially remediated** | `tests/integration/`, existing database test scripts | The new suite has explicit environment/target guards and deterministic synthetic reset fixtures. Older scripts can still write/delete against their configured target and remain unsafe. | Apply equivalent target guards or retire the older scripts before CI use. |
| Medium | Confirmed drift | **Open** | active asset banners, README, manually copied vendor code | Documentation/dependency provenance is stale and installs are not reproducible. Heavy libraries load globally. | Separate dependency patch using supported versions and official migration guidance; add a manifest/lockfile and page-level asset smoke tests. |
| Medium | Missing evidence | **Partially verified** | public browser evidence only | The public password-help page passes exact 320/375/768/1024/1440 reflow checks. Authenticated dashboard, forms, tables, dialogs, printing, enlarged text, and role flows are not browser-verified. | Run the full authenticated matrix with synthetic users after database isolation succeeds. |

## Changes in this phase

### Configuration-secret containment

- Added `config/environment.php` for explicit environment lookup with generic fail-safe errors.
- Changed database configuration to require `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, and `DB_NAME`; production rejects missing or empty credentials.
- Removed the database fallback path from `model/ConnectionModel.php`, added the configured port, a connection timeout, generic exceptions, and `utf8mb4`.
- Removed active SMTP credential literals, replaced `.env.example` values with non-live placeholders, and ignored populated environment files.
- This does not prove rotation and does not remove values from Git history or every tracked dump.

### Account and request protection

- Disabled insecure self-service recovery with a neutral 503 and a non-enumerating public help page.
- Removed stored-password recovery/session paths and credential-bearing email failure details.
- Added self-or-`employee.view` authorization and no-store JSON responses to employee details.
- Made RBAC loading lazy so public authentication/help pages do not initialize the database stack.
- Removed the weak CSRF-token fallback; token initialization now fails closed if secure randomness fails.
- Converted logout and leave-type toggling to POST with CSRF. Logout now expires the session cookie, destroys server-side state, and redirects with 303.

### Four-role authorization and ownership

- Added DDL-only test schema, deterministic synthetic fixtures, and a guarded HTTP/database integration runner under `tests/integration/`.
- Removed document access shortcuts based on admin role or `employee.view`; non-owners need configured document view and download permissions.
- Removed the implicit super-admin permission grant from permission checks. Super-admin operations now rely on configured role/user permissions; an explicit document denial wins.
- Made the leave mutation controller POST-only and added strict positive-ID validation with 400/404/409 responses.
- Prevented recommendation, approval, and rejection of an actor's own request and prevented illegal/repeated state transitions with conditional database updates.
- Replaced rejection deletion with a preserved rejected record and aligned HR rejection with configured `leave.reject` permission.
- Restricted the recommendation queue query to pending, unrecommended requests.

### Direct reporting-manager scope

- Confirmed no existing employee-to-manager field or relationship table in the reviewed employee schemas, models, migrations, fixtures, department/designation data, or authorization helpers.
- Added rerunnable `database/migration_reporting_manager_scope.sql`. It creates/updates the `SUPERVISOR` role and `leave.recommend` permission, grants that permission to the existing super-admin, HR/admin, and supervisor roles, and adds nullable `employeeinfo.reporting_manager_employee_code`.
- Used the existing unique employee-code convention because MariaDB 10.4 rejects a `CHECK` expression involving the auto-increment `eId`. The new code column has an index, a self-referencing foreign key with `ON DELETE SET NULL`, and an enforced no-self-manager check.
- Centralized scope in `RbacModel::canSupervisorAccessEmployee()` and `RbacModel::canAccessEmployeeInScope()`. Both actor identity and permissions come from the authenticated session/database; direct scope requires active actor and target records and never compares departments.
- Scoped recommendation queues/counts, recommendation submission, server-side detail/history actions, employee-detail AJAX, leave attachments, and both print views. Crafted request/employee IDs are denied server-side.
- Preserved HR/admin and super-admin behavior through configured permissions. Supervisor final approval, rejection, unrelated employees, unassigned employees, and private onboarding documents remain denied.
- Leave supporting documents require both existing `document.view` and `document.download`; even then, supervisors are restricted to direct reports. Those document permissions do not unlock private onboarding documents for supervisors.
- Added `Employee::updateReportingManager()` as the validated backend write path. It requires `employee.edit`, rejects missing/inactive/self managers, updates transactionally, and records target, previous/new manager IDs, actor, and timestamp through the existing audit table.
- Kept assignment UI out of this patch because no existing authorized screen safely exposes a reporting relationship without broader employee-management work. Production assignment population remains an HR/authorized-data-owner task.
- Fixed two adjacent authorization-path defects discovered during this work: recommendation pages did not populate their modal row collection, and print views ignored their request ID in favor of mutable session state.

Files changed for this bounded scope patch:

- Schema/write path: `database/migration_reporting_manager_scope.sql`, `model/EmployeeModel.php`.
- Central authorization/query scope: `model/RbacModel.php`, `model/LeaveApplicationModel.php`, `view/includes/security.php`.
- Server endpoints: `controller/GetEmployeeDetailsController.php`, `controller/LeaveApplicationController.php`, `controller/LeaveDocumentController.php`.
- Existing views only: `view/Applications.php`, `view/RecomandedApplications.php`, `view/printApplication.php`, `view/printApplicationForUser.php`, `view/includes/leave-details-modal.php`, `view/includes/sidebar.php`, `view/includes/footer.php`.
- Verification/evidence: `tests/integration/authorization_fixtures.sql`, `tests/integration/authorization_reporting_scope_fixtures.sql`, `tests/integration/run_authorization_integration.php`, `tests/test_employee_details_authorization.php`, `tests/test_leave_ownership_regressions.php`, `tests/test_supervisor_scope.php`, and this audit.

### Atomic final approval and balance accounting

Existing flow discovered before the patch:

- The final-approval controller performed permission/CSRF checks, read the application on one model-created connection, autocommitted the status transition on another, then called `LeaveCreditModel::deductOnApproval()` on a third connection.
- `deductOnApproval()` opened a transaction, but `getBalanceSummary()` opened another connection for entitlement, used, current, and derived reservation reads. The transaction therefore updated from an unlocked snapshot.
- Leave-name lookup, in-app notification creation, and authoritative `audit_logs` history each opened additional connections after the status had already committed. A failure could leave an approved request without matching accounting, history, or notification.
- Approved cancellation began one transaction for the application status but restored credits through separate model-created connections. Rolling back the outer transaction could not roll back the balance restoration.

Existing accounting model preserved:

- `leave_credits.total_credited` is aggregate entitlement for employee + leave type; `used_days` is approved consumption; stored `current_balance` must equal `total_credited - used_days`.
- Reservation is not a stored counter or ledger row. It is derived from the sum of pending/recommended application days. `available_balance` is `current_balance - reserved_balance`, clamped to zero for display/validation.
- Submitted `lIsApproved=0/lIsRecomanded=0` becomes recommended `0/1` without a balance write. Final approval is permitted only from `0/1`; changing the status to approved removes the request from the derived reservation while one debit increases `used_days` and decreases `current_balance`. The reservation is not deducted a second time.
- Final rejection remains permitted only for a recommended request and stores `-1/-1` without changing credits or ledger. Pending/recommended cancellation stores `-2/-2` without a balance write. Approved cancellation stores `-2/-2` and performs one matching credit reversal.
- The current authoritative shared resource is the unique `leave_credits` employee + leave-type row. The model is not entitlement-year-specific even though allocation records contain a year; that pre-existing policy/schema ambiguity remains open.

Implemented transaction boundary and lock order:

1. The controller retains existing authentication, POST, CSRF, `leave.approve`, and self-decision semantics. Those controller permission reads occur before the business transaction and perform no business writes. The service independently rechecks the same configured `leave.approve` semantics on its transaction connection before any business mutation, so direct model callers cannot bypass authorization.
2. `LeaveDecisionService` opens one connection and transaction per attempt, then locks the application row by primary key with `FOR UPDATE` followed by the unique employee + leave-type `leave_credits` row with `FOR UPDATE`.
3. While both locks are held, it validates the current state, actor, positive days, stored-balance invariant, derived reservation, and sufficient current balance.
4. It executes a conditional recommended-to-approved state update, inserts one `DEBIT` ledger row, updates `used_days/current_balance`, inserts `leave_balance_audit`, inserts one authoritative `audit_logs` decision history row, and persists one in-app `system_notifications` row on that same connection.
5. Commit is the only success boundary. Every exception before commit rolls back all business effects. SMTP is not sent in the transaction; the current approval path persists only the in-app notification. A callable post-commit seam demonstrated that delivery failure cannot roll back or duplicate accounting and is not exposed through HTTP input.
6. Approved cancellation follows the same application-then-credit lock order and commits status, one `CREDIT` reversal, balance restoration, and cancellation balance audit together. This makes approval/cancellation races serialize into one legal sequence.

Idempotency and transient-conflict handling:

- The application row lock plus the conditional `lIsApproved=0 AND lIsRecomanded=1` update is the database-enforced operation identity. A second request observes a processed state and returns conflict before any accounting write.
- No schema migration or new uniqueness constraint was required. Existing data has no reliable application-ID ledger column to constrain without a separate compatibility/reconciliation project; adding a redundant counter or parsing historical reason text was rejected.
- MySQL/MariaDB deadlock `1213`, lock-wait timeout `1205`, and SQLSTATE `40001` retry the entire transaction on a fresh connection, with a strict maximum of three attempts and short bounded backoff. Business/state/balance validation failures are never retried.
- Legacy `LeaveApplication::getApproved()`, `LeaveCreditModel::deductOnApproval()`, `LeaveCreditModel::restoreOnCancellation()`, and `LeaveApplication::cancelLeaveApplication()` now delegate to the atomic service so dormant callers cannot re-enter the old split-write path.

Before/after accounting examples from the disposable run:

- Normal approval: total `5`, used `1`, current `4`, reserved `1`, available `3` became total `5`, used `2`, current `3`, reserved `0`, available `3`, with exactly one debit, accounting audit, decision history, and notification.
- Competing final unit: total/current `1` with two one-day recommended requests produced one approved request, one request remaining recommended with an insufficient-balance conflict, used `1`, current `0`, one debit, and one success notification.
- Approval/cancellation race: approval committed one debit, the blocked owner cancellation then observed approved state and committed one reversal. Final state was cancelled with used `0`, current `1`, exactly one debit and one credit, and no partial accounting.

Files changed for this bounded atomicity patch:

- Business path: `model/LeaveDecisionService.php`, `controller/LeaveApplicationController.php`, `model/LeaveApplicationModel.php`, `model/LeaveCreditModel.php`.
- Guarded runtime verification: `tests/integration/leave_accounting_fixtures.sql`, `tests/integration/leave_decision_worker.php`, `tests/integration/run_authorization_integration.php`, `tests/integration/run_authorization_suite.ps1`.
- Focused static verification and evidence: `tests/test_atomic_leave_decision.php`, `documentation/upgrade-audit.md`.
- Schema migration: none. All writes use existing InnoDB tables and the existing unique employee/type credit row.

Exact concurrency method:

- `run_authorization_integration.php` uses `proc_open()` to launch separate CLI PHP worker processes. Each worker creates its own `LeaveDecisionService` and therefore its own independent MySQL connection/transaction.
- An integration-only callable hook writes a marker after the first worker has acquired the selected real row lock. The parent then starts the competing worker, verifies that it remains running while blocked, and releases the first worker through a file barrier under `.test-runtime`. The hook is not reachable from HTTP or request parameters.
- After both workers exit, the parent queries application state, the employee/type credit row, derived reservation, ledger rows, balance audits, authoritative decision history, and notifications directly. HTTP status or worker JSON alone is never treated as proof of accounting correctness.

### Atomic leave submission, reservation, and overlap validation

Existing submission flow discovered before the patch:

- `btnSubmit` authenticated the session employee, denied administrator roles, validated the request, queried cross-type overlap, calculated working days, checked active allocation and available balance, moved an optional document to `uploads/leave_documents`, and stored a review draft in the PHP session. Every model call opened an independent autocommit connection; no application row existed at this stage.
- `btnFinalSubmit` read only the server-held employee/draft values, repeated leave-type, document, overlap, day-count, and balance reads through separate model connections, then called `LeaveApplication::applyForLeave()` for an autocommit insert.
- The controller found the new identifier with a separate “latest employee application” query and created the admin notification through another connection. No authoritative submission history was written. Concurrent requests could pass the same balance/overlap snapshot, and the latest-row lookup could select another request.
- The document file is moved during the review step, before final submission. The database stores only its session-held path in the application row; there is no separate attachment-association table or half-day/session representation.

Reservation model confirmed and preserved:

- Reserved balance is derived, not stored: sum `lTotalLeaveDays` for the same employee + leave type where `lIsApproved` is `0`/`NULL` and `lIsRecomanded` is not `-1`/`NULL` as expressed by the existing predicate. In practice pending `0/0` and recommended `0/1` reserve; recommendation does not change the amount.
- Approved rows do not reserve because `lIsApproved=1`. Rejected `-1/-1` and cancelled `-2/-2` rows do not reserve. A review draft exists only in the session and reserves nothing.
- Requested units are calculated server-side and stored in `lTotalLeaveDays`; reservation sums that stored value. The protected decision formula is `available = leave_credits.current_balance - active reserved days`, where `current_balance = total_credited - used_days` must also hold.
- No dedicated per-request maximum exists. `max_annual_allocation` is an annual entitlement cap, not documented as a request-duration rule; the test range exceeding that value is safely rejected by authoritative available balance without inventing a new policy.

Implemented transaction boundary and lock order:

1. The final-submit controller still derives the employee exclusively from the authenticated session and retains POST, CSRF, draft, active-allocation, and document-path checks. It passes no posted employee or document identity to the service.
2. `LeaveSubmissionService` opens one fresh connection/transaction per attempt and locks the verified employee row with `FOR UPDATE`. This smallest existing employee-wide resource serializes overlap decisions across different leave types without a global table lock.
3. It recognizes an existing employee/submission-key row as an idempotent retry, then revalidates active employee eligibility, active/applicable/allocated leave type, required-document presence, and locks the unique employee + leave-type `leave_credits` row with `FOR UPDATE`.
4. Submission uses `READ COMMITTED` so a request that waited for approval/cancellation sees the newly committed credit and application state together rather than combining a current locking read with a stale repeatable-read reservation snapshot. While both locks are held, it verifies the stored balance invariant, recalculates working days from server settings/holidays, reruns employee-wide overlap validation, recomputes derived reservation, and rejects insufficient availability.
5. It inserts the pending application with the authoritative day count and remaining-availability snapshot, obtains the identifier from that connection, then inserts one `LEAVE_SUBMITTED` audit-history row and one admin in-app notification on the same connection. Commit is the only success boundary; no balance or ledger row is written because reservation remains derived.
6. Global common-lock order is: submission `employee -> credit -> new application/dependent rows`; approval/cancellation `existing application -> credit -> dependent rows`. Decision flows never acquire the employee lock, and submission has no existing application to lock, so no shared lock is acquired in opposite order. Submission versus approval/cancellation is serialized on the credit row.
7. Deadlock `1213`, lock-wait timeout `1205`, and SQLSTATE `40001` retry the whole transaction on a fresh connection, at most three times. Validation conflicts are not retried.

Duplicate-submit and attachment strategy:

- A reviewed draft receives a cryptographically random 64-hex server-side `leaveSubmissionKey`; it is not the CSRF token and is not derived from dates/content. `lSubmissionKey` is nullable for historical rows, with unique employee/key index `uq_leave_submission_key`, added by the rerunnable forward migration.
- Reusing one key returns the already-created application without a second reservation, history row, notification, or delivery attempt. Different keys remain distinct business intents and still pass balance/overlap policy, so identical dates are not treated as duplicates merely by content.
- Optional files remain review-step temporary/session-owned artifacts. Final submission associates only that server-held path in the application insert. A transaction failure leaves no database association and retains the draft for retry; explicit draft discard removes the file. Abandoned-session orphan cleanup remains an operational gap, and private-storage redesign remains out of scope.

Before/after submission examples from the disposable run:

- Normal one-day request: total/current `5`, used `0`, reserved `0`, available `5` became one pending row with stored days `1`, current still `5`, reserved `1`, available `4`, one history row, and one notification.
- Competing final unit: total/current `1` with two independent one-day requests on non-overlapping dates produced one pending row and one `insufficient_balance`; reserved was exactly `1`, with one history and one notification.
- Concurrent retry: two processes used one submission key; one returned `submitted`, one `already_submitted`, and direct queries found one application and one notification.
- Exact, partial, containing, and cross-leave-type overlap races each produced one success and one `overlap_conflict`; adjacent dates with two available units produced two valid pending requests.
- Submission versus approval ended with one approved debit and one pending reservation against total `2`; submission versus cancellation consumed only the committed restored unit. Both results matched a legal serialization.

Files changed for this bounded submission patch:

- Business path and migration: `model/LeaveSubmissionService.php`, `controller/LeaveApplicationController.php`, `database/migration_atomic_leave_submission.sql`.
- Guarded runtime verification: `tests/integration/authorization_schema.sql`, `tests/integration/leave_submission_fixtures.sql`, `tests/integration/leave_submission_worker.php`, `tests/integration/run_authorization_integration.php`.
- Focused static verification and evidence: `tests/test_atomic_leave_submission.php`, `documentation/upgrade-audit.md`.

Exact concurrency and rollback method:

- Independent `proc_open()` workers each construct their own service and MySQL connection. A test-only callable hook pauses the first transaction after its real employee/credit lock; the parent proves the competing worker remains running, releases the barrier, then queries exact database counts.
- Real races cover final balance, same-key retry, exact/partial/containing overlap, different leave types, adjacent non-overlap, submission versus approval, and submission versus approved cancellation.
- Internal-only failures after application insert, attachment-path association, history insert, and notification insert each restored exact application, credit, reservation, history, and notification state. No failure switch is accepted from HTTP.
- Half-day/session collision is **NOT APPLICABLE**: neither the request/controller nor application schema represents AM/PM, start/end session, or fractional request units.

### Public-file boundary

- Added root Apache denial rules for hidden files, private implementation/data directories, README/test entry points, and directory indexes.
- Existing directory rules remain in place for configuration, database artifacts, logs, and uploads.

### UI evidence

- Preserved the existing light workspace design and added a flat auth-page override with no shadow or decorative gradient.
- Added a clear password-help state with one safe action and no account lookup form.
- Exact Edge device metrics found no horizontal overflow at 320, 375, 768, 1024, or 1440 CSS pixels.

## Test commands and evidence

Representative commands actually executed:

```text
C:\xampp\php\php.exe -l <each first-party PHP file>
C:\Program Files\nodejs\node.exe --check <each non-minified first-party JS file>
C:\xampp\php\php.exe tests/test_configuration_security.php
C:\xampp\php\php.exe tests/test_password_recovery_containment.php
C:\xampp\php\php.exe tests/test_employee_details_authorization.php
C:\xampp\php\php.exe tests/test_leave_ownership_regressions.php
C:\xampp\php\php.exe tests/test_request_protection.php
C:\xampp\php\php.exe tests/test_supervisor_scope.php
C:\xampp\php\php.exe tests/test_atomic_leave_decision.php
C:\xampp\php\php.exe tests/test_atomic_leave_submission.php
& .\tests\integration\run_authorization_suite.ps1
C:\xampp\apache\bin\httpd.exe -t -f C:\xampp\apache\conf\httpd.conf
curl.exe against short-lived PHP and Apache listeners
Microsoft Edge DevTools Protocol with Emulation.setDeviceMetricsOverride
git diff --check -- <phase files>
```

## Test result matrix

| Check | Result | Evidence/limitation |
| --- | --- | --- |
| First-party PHP syntax | **PASS** | 95 first-party files; third-party vendor sources excluded. |
| Focused static security assertions | **PASS** | 103 assertions across configuration, recovery containment, employee details, leave/document ownership, request protection, supervisor scope, atomic leave decisions, and atomic leave submissions. |
| First-party non-minified JavaScript parse | **PASS** | Seven files checked with Node. |
| Custom CSS structural check | **PASS** | Balanced braces in `modern-app.css` and `hr-workspace.css`. |
| Configuration fail-safe assertions | **PASS** | Incomplete production target rejected; explicit test target accepted; no active literal DB/SMTP credentials in tested config paths. |
| Recovery containment assertions | **PASS** | Eight assertions; no account query, password session value, recovered-password mailer, or credential-bearing fallback log. |
| Recovery endpoint HTTP | **PASS** | POST returned neutral 503 with `Cache-Control: no-store` and `Retry-After`; no database initialization. |
| Employee-details endpoint unauthenticated HTTP | **PASS** | JSON 401 and no database initialization. |
| Guarded DB provision | **PASS** | Loopback `127.0.0.1:43306`, test-marked database, database-scoped user, randomized disposable datadir, schema-only DDL, and synthetic-only fixtures. Existing port 3306 target untouched. |
| Integration target negative guards | **PASS** | The runner returned its refusal exit code for `APP_ENV=production` and for port 3306 before opening/resetting a test schema. |
| Schema/fixture integrity | **PASS** | 26/26 tables reported InnoDB; eight synthetic identities; every fixture email used `example.invalid`; explicit A1/A2/B1/unassigned relationships matched fixtures. |
| Reporting-scope migration | **PASS (disposable schema)** | Existing synthetic users survived; nullable column, index, code-based self foreign key, `SET NULL` delete rule, no-self check, role, and permission were verified. Immediate rerun produced one of each schema object. |
| Employee-details role/self integration | **PASS** | Self, unrelated employee, HR, configured super admin, both supervisors, unassigned, missing, oversized, numeric, and manipulated-string cases passed. Supervisor contact/private-document metadata was redacted. |
| Rejected-history ownership regression | **PASS** | Static assertions plus Employee A/Employee B rejected-page HTTP checks passed without cross-record IDs. |
| Leave/private-document ownership | **PASS** | Owners allowed; HR/super admin remained permission-backed; supervisors with explicit document permissions could open only direct-report leave evidence, while unrelated leave evidence and all private onboarding documents stayed denied. |
| Leave mutation request protection | **PASS** | GET 405; missing/invalid CSRF 403; malformed ID 400; unknown ID 404; invalid state/repeat 409; denied requests produced no tested state, ledger, notification, attachment, or audit side effect. |
| Atomic service authorization | **PASS** | A direct supervisor worker without `leave.approve` returned `forbidden`; exact application, balance, reservation, ledger, audit/history, and notification snapshots remained unchanged. |
| Employee submission/cancellation ownership | **PASS** | Employee A and B submissions were session-bound despite manipulated target/path fields; each could cancel their own pending request and could not cancel the other's. |
| HR decision workflow | **PASS (sequential)** | Valid recommendation, approval, and rejection passed; self-decision, unrecommended approval, approved-request recommendation/rejection, and repeated approval were denied without side effects. |
| Super-admin configured capability | **PASS** | Configured employee/document/recommendation paths succeeded; explicit document denial was enforced. |
| Four-role plus accounting integration assertions | **PASS** | Final expanded run: 137 passed, 0 failed, including isolated synthetic login/logout. Prior approval checkpoint: 115 passed, 0 failed; original pre-fix baseline: 44 passed, 11 failed. |
| Logout request protection | **PASS** | GET 405, missing-CSRF POST 403, valid isolated-session POST 303, cookie expiry, and server-side session destruction. |
| Leave-type GET mutation | **PASS** | Synthetic privileged session received 405 before model/database initialization. |
| Apache sensitive-path protection | **PASS (local XAMPP)** | Public CSS returned 200; synthetic SQL/config/upload/log probes plus `.git`, `.env.example`, and root test entry returned 403. |
| Public responsive browser matrix | **PASS** | Exact 320/375/768/1024/1440 CSS viewports; each `scrollWidth` equaled viewport width. |
| Authenticated browser workflows and printing | **NOT RUN** | Direct HTTP/controller and database integration completed; real-browser authenticated rendering, dialogs, printing, and enlarged-text checks remain separate. |
| Existing DB-mutating scripts | **NOT RUN** | Intentionally excluded because they lack the new target guards and could mutate whichever database they are configured to use. |
| Reset-token invalid/expired/reuse/concurrent redemption | **NOT RUN** | Secure reset-token implementation does not yet exist; insecure recovery is disabled. |
| Normal approval accounting | **PASS** | Recommended request became approved with one status transition, debit, balance update, accounting audit, decision history, and in-app notification; the derived reservation disappeared without a second deduction. |
| Sequential double-submit | **PASS** | First request succeeded; repeat returned conflict and exact database snapshots showed zero additional effects. |
| Real concurrent same-request approval | **PASS** | Two independent PHP workers overlapped while one held the application lock; exactly one succeeded, one returned `already_processed`, and every success effect counted exactly one. |
| Real insufficient-balance race | **PASS** | Independent workers competed for one employee/type credit row with one available day. One approved; the other remained recommended with `insufficient_balance`; no overspend or partial notification occurred. |
| Real approval/cancellation race | **PASS** | Approval held both locks while owner cancellation blocked. The legal approve-then-cancel sequence ended cancelled with one debit, one reversal, and the original balance restored. |
| Injected transaction failures | **PASS** | Internal callable failures after state update, ledger insert, and balance update each rolled back application, credit, reservation, ledger, both audits/history, and notification to the exact pre-call snapshot. No HTTP failure switch exists. |
| Post-commit delivery failure | **PASS (simulated)** | An internal post-commit callback failure left one valid approval and one notification; retry returned conflict with no duplicate accounting. Real SMTP delivery is **NOT RUN** because approval currently sends no SMTP and no isolated capture service was introduced. |
| Normal atomic submission | **PASS** | One working-day request created one pending application with authoritative days, one derived reservation, one history row, and one in-app notification; credits and ledger were unchanged. |
| Real concurrent final-unit reservation | **PASS** | Two independent workers requested the same final available unit on non-overlapping dates. One submitted; one returned `insufficient_balance`; direct counts showed one application/reservation/history/notification. |
| Real concurrent duplicate retry | **PASS** | Two independent workers reused one server submission key. One returned `submitted`, one `already_submitted`; one application and one notification existed. |
| Real concurrent overlap matrix | **PASS** | Exact, partial, containing, and cross-leave-type collisions each produced one success and one `overlap_conflict`; adjacent non-overlapping requests both succeeded when two units were available. |
| Half-day/session overlap | **NOT APPLICABLE** | No controller field or application column represents AM/PM, start/end sessions, half-days, or fractional requested units. |
| Invalid submission matrix | **PASS** | End-before-start, malformed date, zero chargeable Sunday, balance-exceeding range, missing required document, inactive type, and ineligible employee all produced no application. |
| Submission rollback injection | **PASS** | Failures after application insert, attachment-path association, history insert, and notification insert left no application/reservation/history/notification and did not change credit. |
| Submission post-commit delivery | **PASS (simulated)** | Delivery-hook failure left one valid submission; retry with the same key returned `already_submitted` with one reservation and notification. Real SMTP delivery remains **NOT RUN**. |
| Submission versus decision races | **PASS** | Submission blocked on the same credit row while approval/cancellation committed. Final states matched legal serializations with no overspend or transient restored-balance use. |
| Deadlock/timeout retry branch | **STATIC PASS / FORCED DEADLOCK NOT RUN** | Whole-transaction retry is bounded to three attempts for MariaDB codes 1205/1213 and SQLSTATE 40001. Real lock waits were exercised; deterministic lock order prevented a deadlock. |
| Accrual concurrency and failure injection | **NOT RUN** | Dashboard-triggered accrual remains a separate open defect and was not changed in this bounded task. |
| Bounded reporting-scope migration rehearsal | **PASS** | Applied and rerun against the disposable pre-migration integration schema only; no production target or real assignment data was used. |
| Full migration-chain and backup/restore rehearsal | **BLOCKED** | No approved sanitized backup/restore source was provided; this remains separate from the bounded reporting-scope migration test. |

## Four-role authorization matrix

| Role | Action | Result | Evidence/limitation |
| --- | --- | --- | --- |
| Employee A / B | Own profile API and profile page | **ALLOW** | HTTP 200; session identity controlled the record. |
| Employee A / B | Other employee profile API | **DENY** | HTTP 403 without target details. |
| Employee A / B | Own rejected leave history | **ALLOW** | HTTP 200; only the owner's request IDs appeared. |
| Employee A / B | Own leave/private attachment | **ALLOW** | HTTP 200 with the matching harmless synthetic file. |
| Employee A / B | Other employee attachment/document | **DENY** | HTTP 403; no success audit entry. |
| Employee A / B | Create review draft and final-submit own leave | **ALLOW** | HTTP 302; database owner came from session and a posted other-user/document path was ignored. |
| Employee A / B | Cancel own pending leave | **ALLOW** | HTTP 302; only the intended request and cancellation audit changed. |
| Employee A / B | Cancel another employee's leave | **DENY** | HTTP 403; application, credits, ledger, notifications, attachments, and audits were unchanged. |
| Employee A / B | Edit/delete a persisted draft | **NOT RUN** | No employee draft edit/delete controller route exists. The legacy admin edit form posts an unhandled action. |
| Supervisor A | A1/A2 queue, profile/detail/print, and recommendation | **ALLOW** | Direct assignments plus `leave.recommend`; HTTP 200/302 and only the intended recommendation/audit changed. |
| Supervisor A | B1 profile/list/detail/print/recommendation | **DENY** | HTTP 403 with unchanged request, credits, ledger, balance audit, notifications, and success audit. A2 and B1 shared a department, proving department equality was irrelevant. |
| Supervisor B | B1 queue, profile/detail/print, and recommendation | **ALLOW** | Inverse direct-assignment tests passed with HTTP 200/302. |
| Supervisor B | A1/A2 before manager change | **DENY** | HTTP 403 despite same-department records. |
| Supervisors A / B | Unassigned employee and own/final decision | **DENY** | Null manager fails closed; self-recommendation and final approval returned 403 without side effects. |
| Supervisors A / B | Direct-report leave attachment with explicit document permissions | **ALLOW** | HTTP 200 only when both `document.view` and `document.download` were explicitly granted. |
| Supervisors A / B | Unrelated leave attachment or private onboarding document | **DENY** | HTTP 403; direct-report leave scope never unlocked private employee documents. |
| Manager change A2: A -> B | Current/new scope follows B; historical actor remains A | **PASS** | A lost profile/queue/recommendation access, B gained it, a post-change request followed B, and the prior `lWhoRecomand` value was unchanged. |
| HR / Admin | Employee profile and configured documents | **ALLOW** | HTTP 200 with configured permissions. |
| HR / Admin | Document after explicit download denial | **DENY** | HTTP 403; role did not bypass the user-level denial. |
| HR / Admin | Recommend pending non-self request | **ALLOW** | Intended row moved to recommended and actor was recorded. |
| HR / Admin | Final approve recommended non-self request | **ALLOW** | Intended request, balance, ledger, balance audit, notification, and audit log changed once. |
| HR / Admin | Reject recommended non-self request | **ALLOW** | Request was preserved as rejected; credit and ledger remained unchanged. |
| HR / Admin | Self-decision or invalid/repeated transition | **DENY** | HTTP 403/409; snapshot unchanged. |
| Super Admin | Configured employee/document/recommendation capability | **ALLOW** | Permission-backed paths succeeded. |
| Super Admin | Document after explicit download denial | **DENY** | HTTP 403; super-admin status did not override configured document denial. |

## Screenshot evidence

These are genuine renders of the **public, unauthenticated password-help page only**. They are not evidence for authenticated authorization or leave workflows.

- `documentation/evidence/password-help-public-320.png`
- `documentation/evidence/password-help-public-375.png`
- `documentation/evidence/password-help-public-768.png`
- `documentation/evidence/password-help-public-1024.png`
- `documentation/evidence/password-help-public-1440.png`

## Schema, configuration, and deployment requirements

- No production schema or company-data change was made. Test-only DDL and synthetic fixtures were added under `tests/integration/` and applied only to the disposable test database.
- Deploy `database/migration_reporting_manager_scope.sql` before the scoped application code. It does not populate real manager assignments; all existing employees remain unassigned/null until an authorized HR/data owner supplies a reviewed mapping.
- Deployment must inject all database credentials and any SMTP credentials through protected environment/service configuration. The application does not load a repository `.env` file.
- Keep `APP_ENV=production`; incomplete production database configuration must remain a startup failure rather than selecting a fallback database.
- Require HTTPS, validate proxy/TLS handling before enabling Secure cookies, centralize session options, and use least-privilege database accounts.
- Preserve the tested Apache denials or implement equivalent web-server rules. Restrict the production document root and move private attachments outside it.
- Remove database dumps, logs, tests, setup/seed endpoints, and repository metadata from deploy artifacts.
- Add protected operational logs, monitoring, a durable notification/outbox design, and an authenticated scheduled accrual CLI with run history and repeat-safe period identities.
- Rehearse forward migrations and restores using disposable data. Backups must cover both the database and private attachments.

## Recovery and rollback notes

- Code rollback is file-level reversal of the bounded changes; do not use destructive Git reset in this dirty working tree.
- Recovery is currently intentionally unavailable rather than insecurely degraded.
- No company database, backup, attachment, or production service was changed.
- The disposable MariaDB/PHP processes, generated credentials, session files, harmless attachments, workspace runtime, and randomized temp datadir are removed after verification.
- A successful backup command or syntax check was not treated as restore/runtime evidence.
- Reporting-scope roll-forward: stop deployment on any schema conflict, preserve the existing employee rows, reconcile the conflicting role/permission/column/constraint with an authorized owner, and rerun the idempotent migration. Null relationships fail closed, and manager deletion clears only the current assignment through `ON DELETE SET NULL`; it does not rewrite historical leave actors.
- No destructive down migration is supplied. Removing the column would discard assignment data, so recovery after code rollback should leave the additive nullable column in place and roll forward with corrected code/mapping after validation.
- The atomic-decision patch has no schema migration. A file-level rollback would reintroduce the verified split-transaction defect, so deployed recovery should prefer roll-forward correction after stopping approval/cancellation traffic and reconciling application, credit, ledger, audit, and notification counts.
- Atomic submission requires the additive nullable `lSubmissionKey` column and unique employee/key index. Rehearse `database/migration_atomic_leave_submission.sql` before code deployment; if code rollback is required, leave the compatible nullable column/index in place. Reconcile submission keys, pending rows, derived reservation, `LEAVE_SUBMITTED` history, and notifications before resuming traffic rather than dropping idempotency data.

## HR and policy decisions still required

The bounded direct-report and recommendation policy is now implemented. Remaining decisions include the production assignment owner/review process, whether supervisors should ever receive leave-document permissions, reassignment timing for inactive/departing managers, any future substitute/delegation policy, and whether the legacy leave-edit form should be implemented or removed. Delegation, nested hierarchy, department-derived access, multi-manager workflows, and supervisor final approval remain intentionally absent.

Final approval and submission now preserve the existing non-negative balance intent and derived-reservation model while guaranteeing one committed effect. Cross-leave-type overlap remains prohibited, and half-day support remains absent. Preserve current behavior until authorized decisions are recorded for entitlement-year selection, accrual date, proration, caps, eligibility, day-count method, location calendars, Saturday rules, half-days, carry-forward expiry/consumption order, unpaid leave, retrospective requests, cancellation restrictions, rejection reason/retention fields, and abandoned temporary-upload cleanup. Self-decision remains denied.

## Authorized-owner actions

1. Rotate all database, SMTP, bootstrap-admin, and reused credentials that appeared in tracked files or history; verify prior values no longer work.
2. Approve a history/deploy-artifact cleanup plan and confirm whether any exposed value accessed live services.
3. Approve a durable CI/container database method and sanitized restore source before full migration-chain or restore testing; do not use employee-bearing dumps.
4. Assign and independently review real reporting-manager mappings through an authorized data-owner process; decide whether/where to expose the existing validated write method in a future management UI.
5. Confirm remaining HR accounting and authority decisions before accrual, entitlement-year, half-day, cancellation-policy, or rejection-reason changes.
6. Confirm production HTTPS, web-root, private-storage, database least-privilege, backup, restore, monitoring, and scheduled-job controls.

## Next exact bounded task

Remove leave accrual writes/DDL from dashboard and ordinary request flow as a separate bounded patch. Implement an authenticated testable CLI/job entry point with an explicit accrual-period identity, one transaction-compatible lock/idempotency strategy, and real concurrent repeat/failure tests against the disposable database. Do not combine it with entitlement-year policy changes, restore rehearsal, credential rotation, session hardening, SMTP infrastructure, or private-storage migration.
