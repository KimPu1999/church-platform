import type { MetadataRoute } from 'next';
export default function sitemap(): MetadataRoute.Sitemap { const routes = ['', '/about', '/leadership', '/announcements', '/events', '/fellowships', '/gallery', '/sermons', '/prayer-request', '/contact', '/giving', '/login']; return routes.map(route => ({ url: `http://localhost:3000${route}`, lastModified: new Date() })); }
