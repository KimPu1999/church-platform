export type Locale = 'en' | 'my';
export type Theme = 'light' | 'dark' | 'system';
export type Role = 'super_admin' | 'admin' | 'editor' | 'viewer';

export interface Member { id: number; memberNo: string; name: string; phone?: string; status: 'active' | 'inactive'; }
export interface FellowshipRecord { id: number; fellowshipId: number; year: number; memberCount: number; notes?: string; }
