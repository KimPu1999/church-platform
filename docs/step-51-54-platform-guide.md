# YBC Steps 51–54 Platform Guide

## Implemented core

### Digital Archive

- Rights-aware archive collections and historical records
- Date precision for uncertain historical dates
- Archive assets, tags, publication review and integrity-check records
- Admin archive dashboard and member digital library
- Public history endpoint returns published public records only

### Website CMS

- Reuses the existing YBC Website CMS
- Page version snapshots
- Publication approval requests
- English/Myanmar page translations
- Internal redirects
- Per-page SEO settings
- Existing homepage, navigation, branding and public rendering remain intact

### Knowledge Base

- Knowledge collections and authorized source registration
- Source classification and pending-review state
- Safe text chunking for indexed sources
- Permission-filtered keyword search
- Assistant endpoint reports provider-unavailable instead of inventing an answer
- No API key or private storage path is returned

### Digital Learning Academy

- Programs and courses
- Course version records
- Modules and lessons
- Member enrollment with duplicate prevention
- Member progress and private study notes
- Admin and member academy pages

## Local commands

    cd apps/api
    php artisan serve --host=127.0.0.1 --port=8001

    cd apps/web
    npm run dev -- --hostname 127.0.0.1 --port 3000

    cd apps/api
    php artisan migrate --force
    ./vendor/bin/phpunit

    cd ../web
    npm run typecheck
    npm run build

## Safety and limitations

- Migration 2026_12_30_000010 is additive and does not reset church records.
- Private archive records are excluded from public history and member results.
- The knowledge assistant does not call an external AI provider until one is
  explicitly configured and approved.
- Semantic/vector search, OCR, media transcoding, PDF generation, external AI,
  Flutter screens and offline mobile caching remain environment-dependent or
  unverified.
- Existing Next.js lint warnings about image optimization and old effect
  dependencies are non-fatal; the production build succeeds.
