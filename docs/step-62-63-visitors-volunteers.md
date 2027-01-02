# Steps 62–63 — Visitors and Volunteers

## Delivered

Step 62 adds a privacy-aware visitor and newcomer workflow:

- visitor records linked to existing CRM data, service visits, anonymous guest
  counts, duplicate check-in prevention and public registration;
- separate consent records and contact preferences for follow-up, announcements
  and ministry information;
- connect cards, QR-token-ready intake storage, follow-up tasks/events,
  restricted visitor activity, welcome teams, hospitality sessions and
  newcomer orientation with capacity checks;
- optional ministry interests, invitations, feedback, pastoral referral links,
  aggregate reports and audit events;
- public visitor registration/feedback and protected coordinator APIs.

Step 63 adds volunteer management:

- recruitment campaigns and opportunities with approved/public filtering;
- applications, review history, volunteer profiles, skills, availability,
  teams and reusable volunteer positions;
- shift scheduling linked to worship services, events, ministries and facilities;
- transactional assignment conflict checks, eligibility/safeguarding checks,
  confirmation, replacement requests, check-in and service-hour approval;
- training requirements, eligibility reviews, interviews, leave, recognition,
  certificates, feedback, reports and audit events;
- public opportunity/application endpoints and protected coordinator APIs.

## API

Visitor resources are under `/api/v1/visitors`: `dashboard`, records, visits,
followups, welcome teams, orientations, feedback and reports. Public intake is
separate under `/api/v1/public/visitors/register` and
`/api/v1/public/visitors/feedback`.

Volunteer resources are under `/api/v1/volunteers`: dashboard, campaigns,
opportunities, applications, profiles, skills, availability, teams, positions,
shifts, assignments, check-ins, service hours, training, safeguarding,
replacements, recognitions and reports. Public opportunities and applications
use `/api/v1/public/volunteers/*`.

Public responses never expose visitor search, private contact records,
follow-up notes, pastoral details, safeguarding notes, applicant identities or
volunteer contact lists.

## Database and permissions

Migration `2026_12_31_000028_complete_step62_63_visitors_volunteers.php` is
applied as batch 33. It creates the visitor/welcome tables and volunteer
recruitment, scheduling, training, eligibility, recognition and audit tables.

Visitor permissions include `visitors.dashboard.view`, `visitors.records.*`,
`visitors.checkin.record`, `visitors.followups.*`, `visitors.teams.manage`,
`visitors.orientations.manage`, `visitors.invitations.approve`,
`visitors.consents.manage`, `visitors.reports.view` and
`visitors.exports.create`.

Volunteer permissions include `volunteers.dashboard.view`,
`volunteers.records.*`, `volunteers.applications.review`,
`volunteers.campaigns.manage`, `volunteers.teams.manage`,
`volunteers.shifts.manage`, `volunteers.assignments.manage`,
`volunteers.checkins.record`, `volunteers.hours.*`,
`volunteers.training.manage`, `volunteers.safeguarding.review`,
`volunteers.recognitions.approve`, `volunteers.reports.view` and
`volunteers.exports.create`.

## Privacy boundaries

Registration does not require phone, email, address, membership or an account.
Optional contact consent is stored independently and is checked before creating
follow-up contact tasks. Pastoral referrals store only a restricted link and do
not copy pastoral notes into visitor records. Safeguarding and restricted
application notes are exposed only through dedicated permissions. Volunteer
service hours remain separate from payroll.

## Configuration limits

The migration/API layer records the workflows and authorization boundaries, but
does not claim configured SMS/email/push delivery, QR image rendering, PDF/CSV
export generation, automated notifications, external background workers or
membership conversion. Existing Communication Center, Education, Facility,
Pastoral Care, Worship and Membership services must be configured separately
for those integrations.

## Verification

- migration status: batch 33 applied;
- public visitor registration smoke check: HTTP 201, temporary smoke data removed;
- public volunteer opportunities: HTTP 200;
- protected visitor and volunteer dashboards without a session: HTTP 401;
- PHPUnit: 24 tests, 76 assertions passed, 2 existing deprecations;
- Vitest: 2 tests passed;
- TypeScript typecheck passed;
- ESLint passed with existing repository warnings only;
- Next production build passed and generated 556 pages.
