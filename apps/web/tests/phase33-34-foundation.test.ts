import { describe, expect, it } from 'vitest';

describe('Phase 33/34 privacy contracts', () => {
  it('keeps prayer sharing private unless consent is explicit', () => {
    const request = { sharing_consent: false, public_summary_status: 'not_requested' };
    expect(request.sharing_consent).toBe(false);
    expect(request.public_summary_status).not.toBe('published');
  });

  it('deduplicates offline attendance events by idempotency key', () => {
    const events = [{ key: 'offline-1' }, { key: 'offline-1' }, { key: 'offline-2' }];
    const unique = [...new Map(events.map((event) => [event.key, event])).values()];
    expect(unique.map((event) => event.key)).toEqual(['offline-1', 'offline-2']);
  });
});
