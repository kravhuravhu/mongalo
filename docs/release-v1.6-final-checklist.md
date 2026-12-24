# v1.6 release readiness checklist

Use this after applying Patch 21 and before a production deployment.
No automatic database changes are part of Patch 21.

## Staging checks

- [ ] Verify `preprod/v1.6` is up to date and `git diff --check` is clean.
- [ ] Run `composer install` and `php artisan test` with the checked-in lock file.
- [ ] Run `php artisan route:list` and `php artisan view:cache` then `php artisan view:clear`.
- [ ] Confirm the Patch 16 `event_registrations.payment_status` ENUM contains `cancelled`.
- [ ] Confirm the Patch 17 `notification_attempts` table exists and is writable.
- [ ] Test super admin creating a restricted admin with each intended role.
- [ ] Confirm scoped staff see only links to routes permitted by their role.
- [ ] Test live polling with two browsers while changing orders, collections and registrations.
- [ ] Start selecting free collection requests; revoke one eligibility elsewhere and confirm the screen clears it on refresh.
- [ ] Confirm batch submit still uses the controller's row locks and shows accepted/failed counts.
- [ ] Check recurring registration resends include the booked occurrence date in the branded email.
- [ ] Confirm CSV exports neutralize a contact field beginning with `=1+1` in a spreadsheet.
- [ ] Confirm CSV downloads use private, no-store response headers.
- [ ] Check all admin pages at narrow mobile widths, including table keyboard scrolling.
- [ ] Verify page icons appear on public, admin and error pages.

## Deploy and monitor

- [ ] Back up the production database and document your rollback revision.
- [ ] Apply outstanding Patch 16 and Patch 17 standalone SQL separately if not deployed.
- [ ] Deploy the tested application revision; do not run migration commands for these patches.
- [ ] Clear/rebuild application and view caches using your normal deployment workflow.
- [ ] Test a signed customer self-service link and event booking cancellation.
- [ ] Verify a real branded email is accepted by transport; monitor notification failures.
- [ ] Smoke-test payment and order flows without changing Payfast settings.
- [ ] If any regression occurs, roll back the application revision, keeping data backups ready.

**Note:** A transport-accepted email does not prove inbox delivery.
Livewire polling updates visible pages; it is not push-based WebSocket delivery.
