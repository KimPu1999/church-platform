# Steps 65–66 — Family Ministry and Community Fellowship

These steps extend the existing `families`, `members`, `fellowships`, education, volunteer, safeguarding, event, facility and communication records.

## Family ministry

The new family ministry API is under `/api/v1/family-ministry` and includes:

- Privacy-safe dashboard aggregates and household discovery.
- Child profiles linked to existing members/households, with encrypted legal names and care instructions.
- Guardian relationships with separate verification, consent authority, pickup permission and emergency-contact permission.
- Programs, classes, sessions, enrollments and youth groups.
- Transactional child check-in, pickup authorization validation, and duplicate-safe child release.
- Purpose-specific consent records and withdrawal history.
- Family events, restricted incident submission, and aggregate reports.

Child release never treats a name or QR code alone as authorization. The release workflow rechecks current, unexpired authorization inside a transaction and records the verifying staff member.

## Community fellowship

The new fellowship operations API is under `/api/v1/fellowship-operations`; member join and RSVP actions are also available under `/api/v1/member/fellowship`.

- Existing fellowship groups are extended with group type, visibility, language, capacity and online meeting reference.
- Join requests, review decisions and capacity-aware membership approval.
- Meetings, RSVP, attendance, study guides, announcements and formation proposals.
- Public group discovery exposes only approved public metadata; member rosters and home addresses remain private.
- Reports distinguish active memberships, unique participants, meetings and attendance records without ranking spiritual worth.

## Permissions

Step 65 adds `family.*` permissions for dashboard, household/child/program management, guardian verification, check-in, pickup, consent, youth, staff, safeguarding, incidents, reports and exports. Step 66 adds `fellowship.*` permissions for dashboard, groups, memberships, join reviews, leaders, meetings, attendance, guides, formation, transfers, referrals, reports, exports and consents. Permissions are granted only to matching existing roles when present.

## Safety and configuration boundaries

Restricted safeguarding incidents, screening documents, pastoral notes, care information and private addresses are not returned by general dashboard or public endpoints. Notification delivery, QR/label printing, facility-calendar synchronization, document storage, media publication, and queue workers remain dependent on the existing integrations being configured and verified.

Migration: `2026_12_31_000030_complete_step65_66_family_fellowship.php`.
