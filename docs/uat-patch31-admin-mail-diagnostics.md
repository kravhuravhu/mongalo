# Patch 31: Administrator mail diagnostics and retest

## Scope

QA observed UnexpectedResponseException for event registration and order admin alerts. Both use the same configured administrator recipient and mail transport. The root provider rejection remains unproven until an actual SMTP status or provider log is obtained. This patch does not change order or event transactions, does not send duplicate notifications, and does not change payment gateway code.

## Run on staging after deploying

1. Ensure ADMIN_EMAIL is explicitly configured, MAIL_FROM_ADDRESS is an address authorized to send via the provider, MAIL_MAILER is the intended live transport (usually smtp), and mail credentials are valid. Never paste addresses, passwords or full provider errors into chat.
2. Rebuild configuration after updating environment: `php artisan config:clear` then `php artisan config:cache`.
3. Run `php artisan admin:mail-check` (read-only). Resolve any missing/invalid settings; the command never prints mailbox addresses or secrets. The non-delivery fallback warning indicates failover to a log/array transport could misleadingly appear accepted.
4. Only when ready, run `php artisan admin:mail-check --send`. This sends exactly one plaintext email to ADMIN_EMAIL; it does not touch customer data or order/registration records. Confirm inbox receipt and compare the timestamp with the provider console.
5. If the send fails, note only failure class and numeric provider code (e.g. 535 for SMTP authentication or 550 for an SMTP rejection). Provider-specific details must be obtained directly from the provider console. The application deliberately does not log the full response, any address, or credentials.
6. Register ONE new test attendee and complete ONE safe test order, then inspect Admin > Settings > Notifications. A status of 'accepted' means mail transport accepted it, not necessarily inbox delivery.
7. Do not retry event registration as a workaround for a failed admin alert; this may create a duplicate attempt. Do not bulk-resend failed alerts until the provider cause is understood and a deduplication plan is approved.

## Testing safeguards

Before `php artisan test`, run `php artisan config:clear` and force `DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL=`. The test suite creates and drops tables. Never run it against the Mongalo MySQL database. After tests, restore the normal application config with `php artisan config:cache` and `php artisan view:cache`.

## Operational guidance

A 4xx SMTP response usually suggests a temporary condition; 5xx suggests a rejection. The precise reason is provider-specific. Check approved MAIL_FROM_ADDRESS sender/domain, ADMIN_EMAIL recipient eligibility and any sandbox restrictions, SMTP host, port, authentication and SMTP URL overrides. Changing message templates or retrying failed sends without verifying the reason will not resolve an SMTP rejection.
