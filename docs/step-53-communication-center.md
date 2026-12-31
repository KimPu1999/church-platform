# Step 53 — Church Communication Center

Step 53 completes the operational communication center on top of the existing campaign, member inbox, notification, consent and suppression tables.

## Implemented

- Permission-scoped campaign, template, audience, approval, delivery, provider, schedule, consent, report and emergency-notice endpoints under `/api/v1/admin/communications`.
- Campaign-specific idempotent delivery rows with bounded retry/backoff and delivery-event deduplication.
- Approval requests bind to a SHA-256 content/audience/schedule fingerprint. A changed campaign must be submitted again; authors cannot approve their own campaign.
- Recipient previews and queueing apply active-account, preference, consent and suppression checks. The UI receives counts and exclusion categories, never recipient contact details.
- Provider settings store only a non-secret configuration reference. Unconfigured providers are reported as `not_configured`; dispatch creates local queue records and does not contact email, SMS or push providers.
- Signed webhook ingestion requires `COMMUNICATION_WEBHOOKS_{PROVIDER}`-style service configuration and deduplicates `(provider, event_id)`.
- Public unsubscribe uses a short-lived, hashed token. Member preference updates remain available through the existing member endpoint.
- Emergency notices require the dedicated approval permission and are never delivered by the local workflow.
- Communication audit records are written for campaign, provider, retry and emergency actions.

## Production activation checklist

Before enabling external delivery, configure a queue worker and scheduler, secret-manager references for the selected provider adapters, SMTP SPF/DKIM/DMARC, SMS sender/compliance settings, push application credentials, authenticated callbacks, retention rules, and a staging sandbox. Add provider-specific adapters behind the queue worker and keep the local “not configured” behavior as the safe default. Do not use production recipients for acceptance tests.
