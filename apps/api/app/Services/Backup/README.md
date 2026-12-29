# Backup service boundary

PostgreSQL and private media backups are operational scripts in `/scripts`. Backup execution must use credentials supplied by the deployment environment and must never be implemented as a public API action.
