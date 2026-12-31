# Step 54 — Church Document Management

Step 54 extends the existing `church_documents` record into a permissioned digital-records workflow. Existing HR, finance, membership, asset, ministry and archive records remain authoritative; centralized documents can reference those records through `source_module` and `source_record_id` instead of copying confidential data.

## Reused and implemented

- Reused the existing `church_documents` table, Sanctum authentication, RBAC, AuditActivity middleware, local private storage, member document ownership and the existing admin shell.
- Added private version storage with SHA-256 hashes, immutable approved-version history, secure download authorization, review requests, approval decisions and changes-requested workflow.
- Added collections, categories, access grants and requests, retention policies/holds, archive records, integrity checks, templates, official letters, meeting minutes, action items and committee resolutions.
- Added document audit events with redacted summaries; document content, private paths and credentials are not logged or returned in list APIs.
- Added member self-service, secretary, pastor, committee and staff document routes with server-side authorization.

## Lifecycle

`draft → in_review → approved` or `changes_requested → draft`; approved versions remain available in history. Archiving is blocked when an active retention hold exists. A download requires authorization and an approved private file. A later version never overwrites an earlier version.

## Configuration and limitations

The local private disk is the configured storage backend. External antivirus, OCR, PDF rendering, signing providers, object-storage URLs and background workers remain configuration-dependent and are not invoked by this local implementation. Document signing tables and authorized signature records are migration-ready; production signing should remain disabled until an approved signer policy and provider are configured. Report responses are aggregated and permission-scoped; export generation is intentionally not enabled until a private export worker and Myanmar-font PDF/Excel pipeline are configured.

## Main routes

Admin routes are under `/api/v1/admin/documents` for overview, repository, versions, review/approval, categories, collections, templates, letters, minutes, resolutions, reports, retention, integrity and audit logs. Member routes are `/api/v1/member/documents` and `/api/v1/member/document-requests`. Secretary, pastor, committee and staff routes are under `/api/v1/secretary`, `/api/v1/pastor`, `/api/v1/committee` and `/api/v1/staff`.
