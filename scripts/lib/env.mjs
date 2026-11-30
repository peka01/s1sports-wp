// Shared setup for the scripts that talk to the live site. Import it first.
//
// - In a cloud session, outbound HTTPS goes through a proxy (HTTPS_PROXY). Node's built-in fetch
//   only uses it with NODE_USE_ENV_PROXY=1, so the script restarts itself once with that set.
// - Credentials come from .env in the repo root (never committed) or from the environment. In a
//   cloud session the proxy can add the Application Password itself (a network secret for
//   s1sports.se), so the scripts also work without any credentials on the machine.
import { spawnSync } from 'node:child_process';
import { readFileSync, existsSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

if ((process.env.HTTPS_PROXY || process.env.https_proxy) && !process.env.NODE_USE_ENV_PROXY) {
  const run = spawnSync(process.execPath, process.argv.slice(1), {
    stdio: 'inherit',
    env: { ...process.env, NODE_USE_ENV_PROXY: '1', NODE_NO_WARNINGS: '1' },
  });
  process.exit(run.status ?? 1);
}

export const root = join(dirname(fileURLToPath(import.meta.url)), '..', '..');

export const env = {};
const envFile = join(root, '.env');
if (existsSync(envFile)) {
  for (const line of readFileSync(envFile, 'utf8').split(/\r?\n/)) {
    const m = line.match(/^\s*([A-Z0-9_]+)\s*=\s*(.*?)\s*$/);
    if (m && !line.trim().startsWith('#')) env[m[1]] = m[2].replace(/^(['"])(.*)\1$/, '$2');
  }
}
for (const key of ['WP_URL', 'WP_URL_EN', 'WP_USER', 'WP_APP_PASSWORD']) {
  if (!env[key] && process.env[key]) env[key] = process.env[key];
}

/** Credentials on this machine, or a proxy that may add them (a cloud session's network secret). */
export const hasLocalAuth = Boolean(env.WP_USER && env.WP_APP_PASSWORD);
export const viaProxy = Boolean(process.env.HTTPS_PROXY || process.env.https_proxy);

export function authHeaders() {
  return hasLocalAuth ? { Authorization: 'Basic ' + Buffer.from(`${env.WP_USER}:${env.WP_APP_PASSWORD}`).toString('base64') } : {};
}
