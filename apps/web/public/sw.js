// Minimal service-worker endpoint. It intentionally does not cache application
// responses; Next.js remains the source of truth during development.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));
