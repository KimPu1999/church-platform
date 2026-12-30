#!/usr/bin/env bash
set -euo pipefail

export WEB_URL="${WEB_URL:-http://127.0.0.1:3000}"
export API_ROOT="${API_ROOT:-http://127.0.0.1:8001/api}"

node <<'NODE'
const web = process.env.WEB_URL.replace(/\/$/, '');
const api = process.env.API_ROOT.replace(/\/$/, '');
const checks = [
  ['public homepage', web + '/', 200],
  ['public events', web + '/events', 200],
  ['public gallery', web + '/gallery', 200],
  ['admin shell', web + '/admin/system-health', 200],
  ['member shell', web + '/member/login', 200],
  ['API health', api + '/v1/health', 200],
  ['protected API rejection', api + '/v1/admin/system/dashboard', 401],
];
let failed = false;
for (const [name, url, expected] of checks) {
  try {
    const response = await fetch(url, { redirect: 'manual' });
    const result = response.status === expected ? 'PASS' : 'FAIL';
    console.log(result + ' ' + name + ': HTTP ' + response.status + ' (expected ' + expected + ')');
    if (result === 'FAIL') failed = true;
  } catch (error) {
    console.log('FAIL ' + name + ': ' + error.message);
    failed = true;
  }
}
if (failed) process.exit(1);
NODE
