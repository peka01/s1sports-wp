# S1 Sports WordPress

Production site: https://s1sports.se (Swedish) and https://s1sports.co (English), one WordPress install with WPML, one domain per language.

Read `AGENTS.md` before changing code; its rules apply here too.

## Repo

- Fork of github.com/maxloman97/s1sports-wp. `origin` is the fork (peka01/s1sports-wp), `upstream` is Max's original.
- The fork is Per's own. Commit and push straight to `main` on `origin`: no feature branches, no pull requests. Never push to `upstream`.
- `s1sports-theme/` is the active theme, `s1sports-content/` the content plugin. Nothing deploys automatically: a change reaches the site only when it is deployed with `scripts/deploy.mjs` (see Deploy below).
- `scripts/wp.mjs` is a REST API client for the live site. Credentials live in `.env` in the repo root (an Application Password, admin rights), or in a cloud session in the environment's network secret. `.env` is gitignored; never print, commit or copy its contents.

## Where each kind of change lives

- Page text, images and layout for the 18 mirrored pages: static HTML in `s1sports-theme/snapshots/` plus `assets/mirror.css`. Editing these pages in wp-admin or through the API does not change what visitors see.
- Athletes (`atleter` post type), media and the Artiklar/Articles pages: live WordPress data, editable in wp-admin or with `scripts/wp.mjs`.
- Live athlete ACF fields are `namn`, `sport`, `skola`, `bio`, `profilbild`, `om_atleten` (field group "Atleter", created in wp-admin, not in code), plus `s1_featured` and `s1_display_order` from the plugin. The READMEs' `s1_sport`/`s1_college` names are out of date.
- Reviews on College-rekrytering / College recruiting (under "Idrotta på college") are page meta `s1_review_<n>_text`/`_name`/`_role`/`_image`/`_show` (n = 1..6) and `s1_reviews_heading_b`/`_i`, edited on the page's tab "Omdömen"; code in `s1sports-theme/inc/reviews.php`, styles in `assets/mirror.css`.
- The editor (Emma) works only in wp-admin. New features should be editable there.
- Events (`s1_event` post type and its ACF fields) live in `s1sports-content/inc/events.php`. Since plugin 0.11.1 events are in the REST API at `/wp/v2/s1_event` (`--en` for the English copies), with every field in `meta` as a string (dates `Ymd`, images an attachment ID, the gallery comma-separated IDs); participant quotes are `s1_event_quote_1_text`/`_name` … `_4_`. The Development Golf/Tennis pages are pages using the theme template `template-development.php`; their rendering, the Golf/Tennis cards on Juniorutveckling and the page fields are in `s1sports-theme/inc/development.php`, styled by `assets/development.css` and `assets/development.js`.

## Local testing

WordPress Playground runs the theme and plugin locally with sample content (`dev/blueprint.json`, `dev/seed.php`; images are downloaded from the live media library). Start it with the `playground` entry in `.claude/launch.json`, or from Git Bash:

    MSYS_NO_PATHCONV=1 npx -y @wp-playground/cli@latest server --port=9400 --login --blueprint=dev/blueprint.json --mount-dir s1sports-theme /wordpress/wp-content/themes/s1sports-theme --mount-dir s1sports-content /wordpress/wp-content/plugins/s1sports-content --mount-dir dev /wordpress/wp-content/s1-dev --mount-dir dev/mu-plugins/s1-dev-autologin.php /wordpress/wp-content/mu-plugins/s1-dev-autologin.php

`MSYS_NO_PATHCONV=1` stops Git Bash from rewriting the `/wordpress/...` paths. `dev/mu-plugins/s1-dev-autologin.php` signs the local browser in as admin; it is only mounted into Playground and must never be uploaded to the live site. WPML is not available locally. `dev/mu-plugins/s1-dev-wpml-mock.php` (mounted the same way) stands in for the WPML language filters: add `?lang=en` to a URL to render it in English. It does not filter content by language. Add `--mount-dir dev/mu-plugins/s1-dev-wpml-mock.php /wordpress/wp-content/mu-plugins/s1-dev-wpml-mock.php` to the command above.

After deploying to the live site, `node scripts/check-live.mjs` runs by itself (run it by hand after a manual upload): a read-only check of all pages on both domains (language, theme version, dropdown, language switcher, spelling, Development pages, sport cards, plugin version).

## Deploy

`scripts/deploy.mjs` installs the theme and/or the plugin on the live site straight from git, no zip files by hand. It works on any computer with the repo and in a cloud session (also from a phone). It builds the zip with `git archive` from a commit (only committed files) and sends it to `/wp-json/s1/v1/deploy`, an admin-only endpoint in the plugin (`s1sports-content/inc/deploy.php`, plugin 0.10.0 or later) that installs it like "Replace current with uploaded" in wp-admin. It only accepts the two S1 Sports packages.

    node scripts/deploy.mjs status                 # installed versions, last deploys
    node scripts/deploy.mjs theme                  # dry run: what would change
    node scripts/deploy.mjs theme --write          # deploy; then runs check-live.mjs
    node scripts/deploy.mjs both --write           # plugin first, then theme
    node scripts/deploy.mjs theme --ref <commit> --write   # roll back to an older commit

Commit and push first, bump the version in `style.css` / `s1sports-content.php` for every release, show the dry run and ask for the go-ahead before `--write`. A zip for a manual upload, if ever needed: `git archive --format=zip -o s1sports-theme-X.Y.Z.zip HEAD s1sports-theme`.

## Cloud sessions

Use the cloud environment **s1sports-wp**: its network allows s1sports.se and s1sports.co, and the Application Password is saved there as a network secret for s1sports.se, which the proxy adds to every request. No `.env` is needed in the cloud. `scripts/lib/env.mjs` makes Node's fetch use the session's proxy (it re-runs the script with `NODE_USE_ENV_PROXY=1`), so `wp.mjs`, `check-live.mjs` and `deploy.mjs` run as usual. Playground does not work in the cloud (it needs wordpress.org).

## Rules

- The live site is production. Ask for an explicit go-ahead before every change to it, and say exactly what will change.
- `scripts/wp.mjs` refuses anything but GET unless `--write` is passed. `--en` targets the English domain.
- In Git Bash, a REST path like `/wp/v2/pages/548` is rewritten to a Windows path unless the command runs with `MSYS_NO_PATHCONV=1` (or the leading slash is left out); `wp.mjs` refuses such paths.
- Swedish and English versions are separate WPML-linked posts with different IDs; change both when content should match.
- After theme changes run `node scripts/verify.mjs` and `node --check s1sports-theme/assets/mirror.js`.

## Examples

    node scripts/wp.mjs check
    node scripts/wp.mjs GET "/wp/v2/atleter?per_page=100&_fields=id,slug,title,acf"
    node scripts/wp.mjs GET "/wp/v2/s1_event?per_page=100&context=edit&_fields=id,title,status,meta"
