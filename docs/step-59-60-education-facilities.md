# Steps 59–60: Education and Facility Operations

## Delivered

Step 59 extends the existing education records with:

- education dashboard KPIs for students, teachers, classes, courses, attendance, enrollment, grading and certificates;
- configurable Sunday School classes and age groups, capacity-aware class/course enrollment and waitlisting;
- course catalog metadata, approval/publication states, curriculum modules and lessons;
- Bible study groups, structured scripture references, assignments, submissions, assessments, attempts and grade records;
- discipleship programs, mentor assignments, progress tracking and certificate issuance with privacy-preserving public verification;
- approved learning resources, education audit logs and member learning dashboard/enrollment endpoints.

Step 60 extends the existing facility and asset records with:

- venue metadata, accessibility/booking rules, public visibility and buffer-aware availability;
- transactional facility booking requests, approval history, capacity checks, status changes and conflict detection;
- recurring-booking-ready occurrence storage and booking resource links;
- equipment reservations, checkout custody, partial return/damage records and overdue reporting;
- event logistics, setup/cleaning task scheduling, assignment controls and facility audit events;
- protected admin/member endpoints and an approved public venue listing.

## API surface

Education admin operations use `/api/v1/admin/education-operations/*`; member learning uses `/api/v1/member/education/*`; public certificate verification uses `/api/v1/public/education/certificates/{token}`. Existing public course/program/schedule endpoints remain available.

Facility admin operations use `/api/v1/admin/facility-management/*`; member booking requests use `/api/v1/member/facilities/*`; public venues use `/api/v1/public/facilities/venues`. Existing facility, asset, event and maintenance routes remain untouched for compatibility.

## Migration and authorization

Migration `2026_12_30_000026_complete_step59_60_education_facilities.php` is applied as batch 31. It adds education curriculum, study groups, assessment, grade, progress, certificate, resource and approval records, plus facility venue metadata, booking, resource, equipment custody, logistics, task and audit records. New `education.*` and `facilities.*` permissions are seeded and assigned to applicable existing administrative roles when present.

Student, guardian, teacher, private reflection, grade, assessment-answer, requester contact and internal facility information remain permission-scoped. Public responses contain only approved/public records and never expose rosters or private booking details.

## Operational limitations

The implementation does not fabricate notification delivery, PDF/Excel export, barcode hardware, licensed learning media, automated safeguarding decisions or external storage processing. Certificate verification exposes only minimal verification data. Existing document, communication, asset and maintenance services must be configured separately for those integrations.
