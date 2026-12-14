#!/usr/bin/env node
// Deploy the theme and/or the plugin to the live site straight from git, without zip files by hand.
// Works on any computer with the repo and in a cloud session (also from a phone).
//
//   node scripts/deploy.mjs status                       installed versions and the last deploys
//   node scripts/deploy.mjs theme                        dry run: what would change
//   node scripts/deploy.mjs theme --write                deploy the theme (s1sports-theme/ at HEAD)
//   node scripts/deploy.mjs plugin --write               deploy the plugin (s1sports-content/)
//   node scripts/deploy.mjs both --write                 plugin first, then theme
//   node scripts/deploy.mjs theme --ref 8f41ef9 --write  roll back: deploy an older commit
//
// Flags:  --write     required to change the live site (ask for the go-ahead first, see CLAUDE.md)
//         --ref X     the git commit, tag or branch to deploy (default HEAD, i.e. what is committed)
//         --no-check  skip scripts/check-live.mjs after the deploy
//
// The zip is built with `git archive` from the commit, so only committed files are sent. The site
// side is the endpoint /wp-json/s1/v1/deploy in the plugin (s1sports-content/inc/deploy.php), which
// needs plugin 0.10.0 or later on the site and an administrator's Application Password: in .env
// (WP_USER, WP_APP_PASSWORD) or, in a cloud session, as the environment's network secret for
// s1sports.se.
import { env, root, authHeaders, hasLocalAuth, viaProxy } from './lib/env.mjs';
import { execFileSync, spawnSync } from 'node:child_process';
import { readFileSync, rmSync, mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const PACKAGES = {
  plugin: { folder: 's1sports-content', main: 's1sports-content.php' },
  theme: { folder: 's1sports-theme', main: 'style.css' },
};

const args = process.argv.slice(2);
const flag = (name) => { const i = args.indexOf(name); if (i === -1) return false; args.splice(i, 1); return true; };
const option = (name) => { const i = args.indexOf(name); if (i === -1) return ''; const v = args[i + 1] || ''; args.splice(i, 2); return v; };
const write = flag('--write');
const noCheck = flag('--no-check');
const ref = option('--ref') || 'HEAD';
const [command] = args;

const base = (env.WP_URL || 'https://s1sports.se').replace(/\/+$/, '');
const endpoint = base + '/wp-json/s1/v1/deploy';
const headers = { 'User-Agent': 's1sports-deploy', Accept: 'application/json', ...authHeaders() };

function fail(message) {
  console.error('\n' + message);
  process.exit(1);
}

const git = (...a) => execFileSync('git', a, { cwd: root, encoding: 'utf8' }).trim();

async function api(method, body) {
  let res;
  try {
    res = await fetch(endpoint, { method, headers, body });
  } catch (e) {
    fail(`Could not reach ${base}: ${e.cause?.code || e.message}.` + (viaProxy ? ' In a cloud session the environment must allow s1sports.se.' : ''));
  }
  const text = await res.text();
  let data;
  try { data = JSON.parse(text); } catch { data = { message: text.slice(0, 300) }; }
  if (res.status === 401 || res.status === 403) {
    fail(`${res.status}: ${data.message || 'not allowed'}\n` + (hasLocalAuth
      ? 'The Application Password in .env was refused, or the user is not an administrator.'
      : viaProxy ? 'No credentials: save the Application Password as a network secret for s1sports.se in the cloud environment.' : 'Set WP_USER and WP_APP_PASSWORD in .env.'));
  }
  if (res.status === 404 && data.code === 'rest_no_route') {
    fail('The site has no deploy endpoint yet: upload plugin 0.10.0 (s1sports-content) once in wp-admin. After that, deploys go through this script.');
  }
  if (!res.ok) fail(`${method} ${endpoint} -> ${res.status} ${data.code || ''}\n${data.message || text.slice(0, 300)}`);
  return data;
}

function versionAt(sha, pkg) {
  const main = git('show', `${sha}:${pkg.folder}/${pkg.main}`);
  return (main.match(/^[ \t/*#@]*Version:\s*([0-9][0-9A-Za-z.-]*)/m) || [])[1] || '?';
}

function printLog(log) {
  if (!log?.length) return;
  console.log('\nLast deploys:');
  for (const e of log.slice(0, 5)) console.log(`  ${e.time}  ${e.type.padEnd(6)} ${e.from || '-'} -> ${e.to}${e.ref ? '  (' + e.ref + ')' : ''}  ${e.user}`);
}

if (!['status', 'theme', 'plugin', 'both'].includes(command)) {
  fail('Usage: node scripts/deploy.mjs status | theme | plugin | both  [--ref <commit>] [--write] [--no-check]');
}

const status = await api('GET');
console.log(`${base}: theme ${status.installed.theme.version || '(none)'}${status.installed.theme.active ? '' : ' (not active)'}, plugin ${status.installed.plugin.version || '(none)'}${status.installed.plugin.active ? '' : ' (not active)'}`);
if (command === 'status') {
  if (!status.can_deploy) console.log('Deploys cannot run: ' + status.blocker);
  printLog(status.log);
  process.exit(0);
}
if (!status.can_deploy) fail('Deploys cannot run on the server: ' + status.blocker);

let sha;
try { sha = git('rev-parse', '--short', `${ref}^{commit}`); } catch { fail(`Unknown git ref "${ref}".`); }
const types = command === 'both' ? ['plugin', 'theme'] : [command];

// What would change.
const plan = types.map((type) => {
  const pkg = PACKAGES[type];
  return { type, pkg, version: versionAt(sha, pkg), installed: status.installed[type].version };
});
console.log(`\nDeploy from commit ${sha} (${git('log', '-1', '--format=%s', sha)}):`);
for (const p of plan) {
  const same = p.version === p.installed;
  console.log(`  ${p.type.padEnd(6)} ${p.installed || '(none)'} -> ${p.version}${same ? '   (same version number: the files are replaced anyway)' : ''}`);
}
if (ref === 'HEAD') {
  const dirty = git('status', '--porcelain', '--', ...plan.map((p) => p.pkg.folder));
  if (dirty) console.log('\nNote: uncommitted changes are NOT included (only committed files are deployed):\n' + dirty.split('\n').map((l) => '  ' + l).join('\n'));
}
// Two developers push to main. Deploying a commit that is not pushed, or a checkout that is behind
// origin/main, would roll back what the other one has already deployed. --write refuses both.
let fetched = true;
try { git('fetch', '--quiet', 'origin', 'main'); } catch { fetched = false; }
const problems = [];
let remoteKnown = true;
try {
  const isAncestor = (a, b) => spawnSync('git', ['merge-base', '--is-ancestor', a, b], { cwd: root }).status === 0;
  const remote = git('rev-parse', '--short', 'origin/main');
  if (!isAncestor(sha, 'origin/main')) problems.push(`${sha} is not on origin/main: push it first (git pull --rebase, then git push).`);
  if (ref === 'HEAD' && !isAncestor('origin/main', sha)) {
    const behind = git('rev-list', '--count', `${sha}..origin/main`);
    problems.push(`This checkout is ${behind} commit(s) behind origin/main (${remote}): someone else has pushed. Run git pull --rebase first.`);
  }
} catch { remoteKnown = false; }
if (!fetched) console.log('\nNote: could not fetch origin; checked against the last known origin/main.');
if (!remoteKnown) problems.push('origin/main is unknown here, so this commit cannot be checked: run git fetch origin.');
if (problems.length) console.log('\n' + (write ? 'Not deployed:' : 'Before --write:') + '\n' + problems.map((p) => '  - ' + p).join('\n'));
if (write && problems.length) process.exit(1);

if (!write) {
  console.log('\nDry run, nothing changed. Add --write to deploy.');
  process.exit(0);
}

const dir = mkdtempSync(join(tmpdir(), 's1-deploy-'));
const deployed = {};
try {
  for (const p of plan) {
    const zip = join(dir, `${p.pkg.folder}-${p.version}.zip`);
    execFileSync('git', ['archive', '--format=zip', '-o', zip, sha, p.pkg.folder], { cwd: root });
    const bytes = readFileSync(zip);
    const form = new FormData();
    form.set('type', p.type);
    form.set('ref', sha);
    form.set('package', new Blob([bytes], { type: 'application/zip' }), `${p.pkg.folder}-${p.version}.zip`);
    process.stdout.write(`\nDeploying ${p.type} ${p.version} (${Math.round(bytes.length / 1024)} kB) ... `);
    const result = await api('POST', form);
    if (result.to !== p.version) fail(`the site now reports ${p.type} ${result.to}, expected ${p.version}.`);
    console.log(`done: ${result.from || '(none)'} -> ${result.to}`);
    deployed[p.type] = result.to;
  }
} finally {
  rmSync(dir, { recursive: true, force: true });
}

if (!noCheck) {
  console.log('\nRunning the live check ...\n');
  const installed = (await api('GET')).installed;
  const check = spawnSync(process.execPath, [join(root, 'scripts', 'check-live.mjs')], {
    stdio: 'inherit',
    env: { ...process.env, S1_EXPECT_THEME: installed.theme.version, S1_EXPECT_PLUGIN: installed.plugin.version },
  });
  process.exit(check.status ?? 1);
}
