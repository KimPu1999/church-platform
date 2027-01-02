# Step 67 — Evangelism, Discipleship and Baptism Preparation

Step 67 adds consent-led evangelism, new-believer support, discipleship pathways and baptism-preparation workflows without creating a second member identity system.

## Included

- Evangelism campaigns, scheduled outreach activities, teams, public discovery and throttled public support requests.
- Voluntary participant records with separate support, follow-up, discipleship, mentor, progress, baptism, media and membership-handoff consent purposes.
- Pathways, ordered stages, education-course links, participant-accepted learning plans, progress events and private-by-default reflections.
- Mentor eligibility/training/safeguarding flags, workload-limited assignments and session scheduling.
- Reading-plan catalog records and language fields for English/Myanmar content.
- Baptism preparation programs, consent-checked applications, restricted review decisions, service links, completion records and idempotent certificate links to existing `ceremony_requests` and `church_certificates`.
- Optional membership handoff records; participant registration never creates a membership record automatically.
- Permission slugs for dashboard, campaign, activity, team, follow-up, resource, pathway, plan, mentor, session, report and baptism operations.
- Admin pages: `/admin/evangelism`, `/admin/discipleship`, `/admin/baptism`.
- Member page: `/member/discipleship`.

## API boundaries

- Public: `GET /api/v1/public/evangelism`, `POST /api/v1/public/evangelism/support-requests`.
- Protected: `/api/v1/evangelism`, `/api/v1/discipleship`, `/api/v1/baptism`.
- Member-owned: `/api/v1/member/discipleship`.

Public responses contain only approved, public-safe content. Participant identities, mentor notes, baptism review notes and private reflections are protected by authenticated workflows and resource ownership/permission checks. Consent withdrawal closes related outreach follow-up work.

## Verification

- Migration `2026_12_31_000031_complete_step67_evangelism_discipleship_baptism.php` applied successfully.
- Laravel health: HTTP 200.
- Public discovery: HTTP 200.
- Protected evangelism dashboard without a session: HTTP 401.
- The frontend API is configured with `NEXT_PUBLIC_API_URL=http://127.0.0.1:8001/api` for local development.

External notification delivery, calendar/venue synchronization, media/document storage and certificate PDF rendering remain configuration-dependent integrations rather than silently simulated operations.
