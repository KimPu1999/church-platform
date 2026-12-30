# Backup and restore

## PostgreSQL

```bash
BACKUP_DIR=./backups/postgres PGHOST=localhost PGDATABASE=church PGUSER=church ./scripts/backup-postgres.sh
./scripts/verify-postgres-backup.sh ./backups/postgres/church_<timestamp>.dump
TEST_DATABASE=church_restore_test ./scripts/restore-postgres-test.sh ./backups/postgres/church_<timestamp>.dump
```

The restore script refuses protected database names and must only target an isolated test database.

## Private media

```bash
MEDIA_PATH=./apps/api/storage/app/private ./scripts/backup-media.sh
```

Store backups outside the application host, encrypt them at rest, restrict access, and test restoration on a defined schedule.
# YBC backup operations

Backup execution remains an operator/deployment concern. The admin system API records private backup requests and verification metadata; it does not run pg_dump inside an HTTP request and never exposes backup files publicly.

## PostgreSQL backup

    BACKUP_DIR=./backups/postgres PGHOST=127.0.0.1 PGPORT=5432 \
      PGDATABASE=church PGUSER=church ./scripts/backup-postgres.sh
    ./scripts/verify-postgres-backup.sh ./backups/postgres/church_<timestamp>.dump

Use PGPASSWORD or the deployment secret manager for credentials. Do not place database passwords in shell history or commit them.

## Restore test

Restore only into an isolated non-production database:

    TEST_DATABASE=church_restore_test \
      ./scripts/restore-postgres-test.sh ./backups/postgres/<backup>.dump

The restore script refuses protected database names. It must not be used as a production restore command.

## Admin operations API

The protected endpoints under /api/v1/admin/system expose live health status, backup metadata, verification status, schedules, security incidents and production readiness. A queued backup request is not a successful backup; the record must be completed by the deployment worker and then verified with a recorded checksum.
