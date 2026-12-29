# Disaster recovery

1. Declare the incident and preserve audit/log evidence.
2. Provision clean PostgreSQL, Redis, and private storage resources.
3. Restore the latest verified PostgreSQL dump into an isolated database first.
4. Restore private media separately and verify checksums.
5. Install the exact application dependencies and run migrations only after backup verification.
6. Rotate credentials and invalidate sessions if compromise is suspected.
7. Validate authentication, RBAC, member isolation, finance totals, and public content before reopening traffic.

Recovery time and recovery point objectives must be set by the church operator; they are not inferred by this repository.
