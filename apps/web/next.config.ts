import type { NextConfig } from 'next';
import path from 'node:path';

const appRoot = path.resolve(__dirname);
const nextConfig: NextConfig = { reactStrictMode: true, output: 'standalone', poweredByHeader: false, turbopack: { root: appRoot } };
export default nextConfig;
