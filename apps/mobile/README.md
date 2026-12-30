# YBC Mobile

Flutter starter application for the Yangon Baptist Church public/member experience.

## Local setup

Install Flutter, then run:

    cd apps/mobile
    flutter pub get
    flutter run --dart-define=API_URL=http://127.0.0.1:8001/api

For an Android emulator use the host address supported by that emulator, commonly http://10.0.2.2:8001/api. Never place provider credentials or Laravel secrets in the app.

The app uses /api/v1/mobile/auth/login and /api/v1/mobile/auth/mfa for bearer-token authentication. It reads public announcements, events and sermons from the existing Laravel APIs. Tokens are stored in platform preferences for this foundation; production release should use platform secure storage before publishing.

## Current scope

The mobile foundation includes YBC branding, login, MFA challenge input, token logout, public announcements/events/sermons and refresh/network error handling. QR attendance, push-provider registration and native audio/video background playback require Flutter SDK/device verification and provider configuration. No live stream is fabricated; playback is shown only when the Laravel media API returns a configured public URL.
