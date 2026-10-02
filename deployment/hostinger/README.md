# Hostinger Migration Runbook

This directory is operator material. Do not upload it under the public web root and do not run migrations automatically.

## Migration classification

| Migration | Classification | Deployment rule |
|---|---|---|
| `database/migration_atomic_leave_submission.sql` | Required; safely tested twice on a disposable database | Apply manually before the new code is allowed to accept writes if `lSubmissionKey` or its unique employee/key index is absent. The additive change can coexist with the old code. |
| `database/migration_reporting_manager_scope.sql` | Required for supervisor scope; safely tested and rerun on a disposable database | Apply manually if its column, index, self-reference, constraint, role, or permission is absent. Validate real manager assignments separately. The additive schema can coexist with the old code. |
| `database/migration_leave_cancellation_documents.sql` | Required only when its five `leavedetails` columns are absent; not migration-rehearsed in the current guarded suite | Rehearse on a sanitized clone before any live use. Do not deploy cancellation/document-dependent code over a schema missing these columns. |
| `database/migration_employee_rbac_onboarding.sql` | Baseline dependency; unsafe to rerun blindly | Do not run as a release migration. It contains employee-specific role updates and an onboarding enum that does not cover all statuses used by current code. A missing baseline is a deployment blocker requiring a corrected, rehearsed migration. |
| `database/migration_centralized_leave_management.sql` | Baseline dependency; unsafe to rerun blindly | Do not run as a release migration. It seeds policy rows and can alter allocations. Missing baseline tables are a blocker requiring a corrected, rehearsed migration. |
| `database/update_monthly_accruals.sql` | Deferred | Accrual redesign remains out of scope. |
| `database/update_leave_system.sql` | Obsolete/dangerous | Never run or upload. It includes destructive data operations and credential material. |
| Dumps and seeders in `database/` | Not migrations | Never run or upload. |

The new code is not fully compatible with an unmigrated schema: final leave submission references `leavedetails.lSubmissionKey`. Keep writes disabled until the read-only preflight and required migrations pass.

## Package

Run `powershell -ExecutionPolicy Bypass -File deployment/hostinger/build-staging-package.ps1`. The output contains only the reviewed runtime code, empty protected runtime directories, and `.htaccess` files. It deliberately excludes databases, migrations, dumps, seeders, tests, documentation, logs, existing uploads, environment files, and this deployment directory.

Run `deployment/hostinger/schema-preflight.sql` manually before scheduling production work. Save its output with the change record; it exposes schema metadata and row counts, not secrets or row contents.

## Sanitized staging clone

Run `powershell -ExecutionPolicy Bypass -File deployment/hostinger/build-sanitized-staging-clone.ps1` to create a local-only synthetic SQL artifact. The builder uses a disposable MariaDB instance under `C:\tmp`, removes the three target schema additions, applies each candidate migration twice, exports the resulting synthetic database, restores that export into a second isolated database, compares aggregate counts, and then removes both disposable databases.

The generated files are written under `deployment/hostinger/output/` and must remain outside the public web root. They contain synthetic integration fixtures only and are not evidence that a current production backup restores successfully.

Synthetic login passwords remain disabled unless the operator supplies `STAGING_SYNTHETIC_PASSWORD` to the builder process. Never hard-code that value, add it to the repository, or reuse a production password.

Production remains blocked until the SELECT-only preflight is run with approved read-only production credentials, a current production backup is restored in isolation, Hostinger runtime configuration is verified, and the password-protected Hostinger workflow smoke tests pass.
