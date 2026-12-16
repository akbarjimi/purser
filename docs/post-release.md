# Post-release checklist

Use this checklist after tagging and publishing a Purser release. A GitHub
release does not by itself guarantee that Packagist has indexed the Composer
version.

## Publish and confirm the release

1. Confirm the reviewed commit is on the intended default branch and the tag
   points to that commit.
2. Publish the matching GitHub release, for example `v1.0.2`, with the relevant
   changelog notes. Do not move or rewrite a tag after publication.
3. Check Packagist for `akbarjimi/purser` and confirm it exposes version
   `1.0.2`. If it is missing, check the repository webhook or trigger an
   update from Packagist.
4. In a clean Laravel application, run
   `composer require akbarjimi/purser:^1.0.2` and confirm Composer resolves the
   expected release.

## Verify a clean installation

1. Confirm Laravel discovers `Akbarjimi\Purser\PurserServiceProvider` without
   a manually added provider entry.
2. Run `php artisan vendor:publish --tag=purser` and
   `php artisan vendor:publish --tag=purser-sheets`; confirm both files are
   published and contain the expected configuration.
3. Run `php artisan migrate` and confirm the package tables are created.
4. Check `php artisan list` for `excel:status`, `excel:retry`, and
   `excel:benchmark`.
5. Process a small synthetic workbook with the configured queue and reader.
   Confirm imported data, row errors, and final status.

## Monitor production

1. Check queue worker health, failed jobs, application logs, database capacity,
   and access to the configured storage disk.
2. Follow representative imports with `php artisan excel:status FILE_ID` and
   reconcile imported, rejected, and expected row counts.
3. Retry failed chunks only after addressing their cause and confirming that
   the application's import handler can safely repeat writes.
4. Record confirmed issues with supported PHP/Laravel versions, selected
   reader, queue backend, and a minimal reproduction. Remove customer data,
   credentials, and personal information.

## Roll back if needed

1. Pause new imports and the relevant queue workers so more files are not
   processed by the affected release.
2. Pin the application to the last known-good package version, update the
   Composer lock file in the deployment build, and deploy through the normal
   release process.
3. Check whether the affected release changed schema or persisted data before
   considering migration rollback. Version 1.0.2 has no schema changes.
4. Resume workers after checking application health and running a small import.
5. Review in-flight files and failed jobs. Reconcile any committed handler
   writes before retrying, because queue retries can repeat application work.
6. Document impact, recovery steps, and the follow-up fix for the next changelog
   entry.

## Prepare the next release

1. Triage bug reports and route security reports through the private process in
   [SECURITY.md](../SECURITY.md).
2. Add regression coverage for confirmed defects and update user-facing docs
   when behavior changes.
3. Keep unreleased changes under an `Unreleased` changelog section. When the
   next tag is ready, record the release date and exact changes.
4. For every release, have GitHub Actions pass, review the built package in a
   clean Laravel application, publish the tag and release, then confirm
   Packagist has indexed it.
