# Production deployment guide

This repository is prepared for an operator-controlled Docker deployment. It does not deploy to a live environment automatically.

## Services

`nginx` is the only public service. It routes HTTPS traffic to the Next.js `frontend` and Laravel `backend`. PostgreSQL, Redis, queue-worker, and scheduler use the private Compose network and persistent named volumes. Private media is mounted only into the API container and is never served from a public Nginx location.

## Configuration

Copy `.env.production.example` to `.env.production` through the deployment secret-management process. Generate one stable Laravel `APP_KEY`, set strong database/Redis credentials, set exact production origins, and provide TLS files at `infrastructure/tls/fullchain.pem` and `infrastructure/tls/privkey.pem`. Never commit `.env.production`, credentials, TLS private keys, or backups.

The example uses the single-domain API layout:

- Website/member/admin: `https://church.example.org`
- API: `https://api.church.example.org`

Subdomain routing can instead be placed behind an external load balancer; keep CORS and Sanctum stateful domains explicit and never use wildcard credentialed CORS.

## Deployment

```bash
cp .env.production.example .env.production
# Inject real secrets using the deployment secret manager.
./scripts/deploy-production.sh --plan
PRODUCTION_AUTHORIZED=true ./scripts/deploy-production.sh --apply
APP_URL=https://church.example.org API_URL=https://api.church.example.org ./scripts/smoke-production.sh
```

The deployment script validates production configuration, checks the Compose model, starts PostgreSQL/Redis, runs only forward migrations with `--force`, starts application services, and prints service status. It does not reset databases, remove volumes, reverse migrations, or delete media.

## Rollback

```bash
PRODUCTION_AUTHORIZED=true ./scripts/rollback-release.sh previous-release-id
```

Application images are rolled back; database migrations are not automatically reversed. Use a forward-compatible migration or an explicitly authorized disaster-recovery procedure after reviewing schema compatibility.

## TLS and backups

Terminate HTTPS at Nginx or an approved managed load balancer. Renew certificates before expiry and validate Nginx configuration before reload. Run the Phase 17 PostgreSQL and private-media backup scripts from a protected operator environment, store encrypted copies outside the host, retain checksums, and perform isolated restore drills.

## Current blockers

- Docker is not installed in the current development environment, so image builds and Compose validation cannot be executed here. Run the Compose checks on the deployment host before rollout.
- The local development dependencies are currently installed, but a fresh deployment must run the locked Composer/npm installs from the Dockerfiles.
- No production domain, TLS certificate, secret manager, registry, managed database, or monitoring provider has been supplied.
- Queue, scheduler, export workers, and live smoke tests require the deployed infrastructure.
# Production deployment safety

Production rollout is intentionally approval-gated. No real deployment target or credentials are configured in this repository.

## Preflight

    cp .env.production.example .env.production
    # inject real secrets through the deployment secret manager
    ./scripts/verify-release.sh
    ./scripts/deploy-production.sh --plan

The preflight rejects debug mode and placeholder secrets. deploy-production.sh --plan validates Compose and builds images without migrating or starting production services.

## Staging

Create .env.staging from the production example with staging-only credentials, then run:

    ./scripts/deploy-staging.sh
    STAGING_AUTHORIZED=true ./scripts/deploy-staging.sh

The authorized staging path runs migrations against the configured staging database and starts the Compose services. It never targets the local development database unless explicitly configured to do so.

## Production

After review, backup verification and approval:

    PRODUCTION_AUTHORIZED=true ./scripts/deploy-production.sh --apply
    APP_URL=https://church.example.org ./scripts/check-health.sh

Database migrations are forward-only during deployment. Rollback restores application images only; migrations are not reversed automatically. Use the documented isolated restore workflow and a forward-compatible fix for schema recovery.

## Runtime services

backend, frontend, postgres, redis, queue-worker, scheduler and nginx are defined in docker-compose.production.yml. Redis has a password and PostgreSQL remains on the private Compose network. TLS certificates are mounted from infrastructure/tls; certificate issuance and DNS remain deployment-provider responsibilities.
