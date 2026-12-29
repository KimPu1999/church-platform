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
