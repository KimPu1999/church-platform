# Steps 57–58: Pastoral Care and Worship Operations

## Delivered

Step 57 extends the existing prayer and pastoral foundation with:

- restricted care dashboards and non-confidential aggregate cards;
- care request priority, contact consent, preferred contact windows and controlled status transitions;
- case assignment history, case status history, case-level access checks and audit logs;
- counseling appointment conflict checks, hospital/home/bereavement/elder-care visits and follow-up scheduling;
- pastoral care teams, availability records and restricted safeguarding concern intake;
- encrypted pastoral and safeguarding notes, with no clinical diagnosis or treatment automation.

Step 58 extends existing worship services and sermon records with:

- worship dashboard KPIs, date-filtered calendar data and venue conflict validation;
- recurring service occurrences and individual occurrence records;
- sermon preparation revisions with encrypted private preparation notes;
- structured scripture references, song catalog and license restrictions;
- setlists and ordered items, worship teams, volunteer availability and assignment responses;
- rehearsals, attendance, service run sheets, media assets and independent approval requests;
- aggregate reports and a public approved-service endpoint.

## API surface

Admin operations use `/api/v1/admin/pastoral-operations/*` and `/api/v1/admin/worship-operations/*`. Member assignment and availability actions use `/api/v1/member/worship/*`. Approved service listings use `/api/v1/public/worship/services`.

The existing member prayer/pastoral endpoints and public sermon/series endpoints remain in place for compatibility. Confidential notes, safeguarding concern contents, stream credentials and private sermon preparation data are not returned by list or public endpoints.

## Migration and permissions

Migration `2026_12_30_000025_complete_step57_58_pastoral_worship.php` is applied as batch 30. It adds case histories, care teams, safeguarding and audit storage, recurring worship occurrences, sermon revisions, song licensing, setlists, worship teams, availability, choir/rehearsal/run-sheet/media records and approval records. New `pastoral.*` and `worship.*` permissions are granted to the applicable existing roles when present.

## Operational limitations

The platform records pastoral workflows and referrals but does not provide clinical diagnosis, emergency response, legal reporting decisions or guaranteed confidentiality. Local safeguarding policy and qualified services remain required. Stream URLs are records only; the system does not claim a stream is live without an authorized operator/integration. Protected lyrics, recordings and chord sheets require valid licensing. External email/SMS/push delivery, PDF export and media processing remain configuration-dependent and are not fabricated as working integrations.
