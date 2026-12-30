# YBC Mobile

Flutter starter application for the Yangon Baptist Church public/member experience.

## Local setup

Install Flutter, then run:

    cd apps/mobile
    flutter pub get
    flutter run --dart-define=API_URL=http://127.0.0.1:8001/api

For an Android emulator use the host address supported by that emulator, commonly http://10.0.2.2:8001/api. Never place provider credentials or Laravel secrets in the app.

The app uses `/api/v1/mobile/auth/login` and `/api/v1/mobile/auth/mfa` for bearer-token authentication, then loads the authenticated member dashboard from `/api/v1/member/dashboard`, profile from `/api/v1/member/profile`, and member-visible events and announcements. Tokens are stored in `shared_preferences` for this foundation; production release must use platform secure storage before publishing.

## Current scope

The mobile foundation includes YBC branding, member login, MFA challenge input, authenticated dashboard/profile, events, announcements, logout and refresh/network error handling. An unlinked account shows an actionable church-office message. Biometric login, QR attendance, push-provider registration, native audio/video background playback and live-stream controls require additional Flutter packages, device verification and provider configuration; they are not claimed as implemented here. No live stream or member statistic is fabricated.
