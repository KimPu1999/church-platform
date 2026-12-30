# YBC Steps 49–50: Membership and Communications

## Implemented core

Step 49 adds an authorized membership lifecycle and ceremony workspace:

- Membership overview and register API
- New member application submission, review, approval and decline
- Transactional member creation with the existing YBC member-number sequence
- Membership status history and transfer requests
- Baptism, marriage, dedication, thanksgiving and funeral request records
- Ceremony approval, scheduling and completion states
- Certificate issuance and public verification status
- Member portal membership summary and ceremony schedule

Step 50 extends the existing communication center rather than creating a
second notification system:

- Campaign drafts, approval states and local delivery queue state
- Audience metadata, consent and suppression records
- Newsletter and Sunday bulletin records
- Private member conversations and participant-scoped inbox
- Member communication preferences and unsubscribe suppression
- Delivery attempts and provider webhook audit records
- Provider health reports only configured capabilities; no provider is called
  by local tests

## Important privacy rules

- Ceremony notes are never returned by member portal endpoints.
- Conversation records are returned only to conversation participants.
- Campaigns are drafts until an authorized approval action.
- The dispatch action records a queued state only; it does not send email,
  SMS, WhatsApp or push notifications.
- Public certificate verification returns status and certificate metadata,
  not private member details.

## Local startup

    cd apps/api
    php artisan serve --host=127.0.0.1 --port=8001

    cd apps/web
    npm run dev -- --hostname 127.0.0.1 --port 3000

Run migrations only against the intended development database:

    cd apps/api
    php artisan migrate --force

Run checks:

    ./vendor/bin/phpunit
    cd ../web && npm run typecheck && npm run build

Myanmar text can be stored in the language field as my. Provider setup,
real delivery, PDF rendering, push credentials and Flutter SDK verification
remain environment-dependent and are not enabled by local tests.
