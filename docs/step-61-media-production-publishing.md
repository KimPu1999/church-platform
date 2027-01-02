# Step 61 — Media Production and Publishing

## Delivered

Step 61 adds a persistent media operations layer to the existing YBC media,
sermon, worship, asset, gallery and communication foundations:

- production projects with coordinators, team assignments, tasks, recordings,
  status-transition validation and audit events;
- recording sessions for video, audio, sermons, choir, conferences and
  interviews, with private-original and consent status fields;
- versioned media assets, searchable library records, collections and approved
  public/member filtering;
- church content items, English/Myanmar translation storage, version-specific
  approval requests and independent review enforcement;
- durable idempotent publishing jobs with attempt history, cancellation and
  authorized retry states;
- livestream operator status transitions, readiness provenance and verified
  public watch URLs; scheduled time alone never marks a stream live;
- caption tracks, rights records, consent links, processing jobs, media team
  profiles/overlap checks and first-party/provider-separated analytics;
- provider channel setup records for YouTube and Facebook without fabricating
  OAuth connections or upload success.

## API

The main authenticated resources are under `/api/v1/media`:

`dashboard`, `projects`, `recordings`, `livestreams/{id}/status`, `assets`,
`collections`, `content`, `approvals`, `publishing`, `channels`, `rights`,
`captions`, `processing`, `analytics` and `team`.

Public approved content is available from `/api/v1/public/media`. Member media
uses `/api/v1/member/media/library`. Private originals, credentials, internal
comments and consent evidence are not included in public responses.

## Database and permissions

Migration `2026_12_31_000027_complete_step61_media_production_publishing.php`
is applied as batch 32. It adds the Step 61 production, recording, version,
collection, content, stream destination, provider channel, approval,
publishing attempt, captions, consent, processing, metrics, team and audit
tables, and extends existing media assets/livestream/rights/publication rows.

Permissions include `media.dashboard.view`, `media.projects.manage`,
`media.recordings.manage`, `media.livestreams.manage`, `media.assets.*`,
`media.content.*`, `media.channels.manage`, `media.rights.manage`,
`media.captions.manage`, `media.analytics.view`, `media.team.manage` and
`media.publishing.manage`. They are granted to applicable existing media,
worship, communications and administrative roles when present.

## Configuration limits

YouTube OAuth, Meta Page authorization, provider analytics, FFmpeg/media-worker
processing, resumable object-storage uploads, notifications and actual provider
publishing require deployment-specific credentials and services. The UI marks
these integrations unavailable and keeps publishing jobs local until an
official provider connection is configured. No stream key or OAuth credential
is returned to clients or written to ordinary media records.

## Verification

- migration status: batch 32 applied;
- public media smoke check: HTTP 200;
- protected media dashboard without a session: HTTP 401;
- PHPUnit: 24 tests, 76 assertions passed, 2 existing deprecations;
- Vitest: 2 tests passed;
- TypeScript typecheck passed;
- ESLint passed with existing repository warnings only;
- Next production build passed and generated 555 pages.
