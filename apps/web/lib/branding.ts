export type Branding = {
  church_name: string;
  short_name: string;
  platform_name: string;
  admin_name: string;
  member_name: string;
  primary_color: string;
  secondary_color: string;
  accent_color: string;
  background_color: string;
  card_color: string;
  text_color: string;
  dark_background_color: string;
  logo_url: string | null;
  dark_logo_url: string | null;
  favicon_url: string | null;
  login_background_url: string | null;
};

export const defaultBranding: Branding = {
  church_name: 'Yangon Baptist Church', short_name: 'YBC', platform_name: 'YBC Church Platform', admin_name: 'YBC Admin Dashboard', member_name: 'YBC Member Portal',
  primary_color: '#58152D', secondary_color: '#350D20', accent_color: '#C99A45', background_color: '#FAF7F2', card_color: '#FFFFFF', text_color: '#222127', dark_background_color: '#21131B',
  logo_url: null, dark_logo_url: null, favicon_url: null, login_background_url: null,
};
