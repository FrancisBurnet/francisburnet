# Herd PHP Runtime Setup

The repository contains the site's source, browser models, and local verification tools. The full course datasets and some already-public evidence files are not all in Git.

## Current State

Herd is installed and working on this machine.

Verified local Herd state:

- Herd config root exists at `%USERPROFILE%\.config\herd`
- Herd CLI is available as `herd`
- On December 30, 2026, Windows canceled Herd's elevation for the site link and certificate trust. The CLI printed a success footer despite those failures; the project link and hosts entry were absent and the hostname did not resolve. The relocated project was verified instead with a loopback PHP 8.4 preview.
- Use the project-specific link command below when elevation is available, then verify the actual target using `herd links` and a request to `https://francisburnet.test/`.

The relocated checkout at `X:\Dev\FrancisBurnetCom` now tracks the reviewed GitHub `main`. The baseline was advanced without changing working files. Local course, model, and submission edits remain outside releases unless reviewed explicitly; do not stage the entire worktree. The public route wrappers and fallback images were checked against production before reconciling their source in Git.

## Preferred Local URL

Use this as the main local development URL for the new domain root:

```text
https://francisburnet.test
```

This Herd link must point to:

```text
X:\Dev\FrancisBurnetCom\web\public
```

Do not link the repository root directly for the production-style Herd domain, because this app serves from `web/public`.

When a loopback request on Windows uses `francisburnet.test`, the app keeps redirects, canonical URLs, and artifact links on that hostname. Preview pages and the preview sitemap send `noindex`; the shared `robots.txt` is kept identical to production. An explicit `SITE_BASE_URL` remains available for an isolated preview with a different name or port.

## Link This Project In Herd

Run these commands:

```powershell
Set-Location .\web\public
herd link francisburnet --secure
```

To inspect the current linked site later:

```powershell
herd links
herd sites
herd which-php francisburnet
Resolve-DnsName francisburnet.test -Type A
curl.exe -I https://francisburnet.test/
```

Check for HTTP 200 and `X-Robots-Tag: noindex, nofollow` without skipping TLS verification.

## Fallback Local Server

To serve a checkout without changing Herd links or certificate trust, run this from the repository root:

```powershell
.\scripts\serve-with-herd.ps1
```

Fallback local URL:

```text
http://127.0.0.1:8080
```

Optional custom host or port:

```powershell
.\scripts\serve-with-herd.ps1 -HostName localhost -Port 8081
```

Use the loopback preview for development or verification where elevation is not available.

The fallback uses Herd PHP 8.4 by default and scopes `SITE_BASE_URL` to its loopback address, so canonical URLs and redirects stay on the preview while it runs. The preview router serves the checked-in 404 for missing pages and assets instead of falling back to the homepage. It does not reproduce Plesk configuration or replace verification of the named HTTPS link. Select another installed runtime with `-PhpVersion 85` only when testing that specific version.

## Restore a Reviewed Preview

Use the verified Git revision for a fresh preview. Leave unresolved local work in its current checkout; `git worktree add --detach <unused-preview-path> <verified-revision>` creates an isolated checkout. For smoke testing only, set `GIT_LFS_SKIP_SMUDGE=1` for that command and hydrate the single tracked fixture below. Use Git LFS normally when developing with the full course datasets.

```powershell
py -3.12 scripts/restore-preview-assets.py
py -3.12 scripts/restore-preview-assets.py --check
.\scripts\serve-with-herd.ps1
```

The restore command fetches 24 public demo fixtures, 17 driving case-study artifacts, and 10 missing certificate images or PDFs (about 19 MB total) from `francisburnet.com` at their original project-relative paths. It checks sizes and SHA-256 digests before writing and refuses to overwrite anything. A second run verifies what is already present without downloading it again. This is a local preview recovery step, not a deployment command or a full artifact mirror.

For a preview created with Git LFS smudging disabled, hydrate the tracked image used by the online smoke check from that checkout before running the test:

```powershell
git lfs pull --include="Incremental Capstones/Deep Learning Specialization/Capstone Session 10/data/with_mask/with_mask_1.jpg" --exclude=""
py -3.12 scripts/verify-portfolio.py --url http://127.0.0.1:8080 --comparison --media
```

The ResNet50 browser descriptor and label metadata must match the published weight bundle, including its output class order. The vessel comparison summary and notes must agree with the live case study. Verify these against the reviewed revision before publishing.

## Deployability Rule

Keep all site code, scripts, content, data copies, assets, and deployment notes inside the `FrancisBurnetCom` folder.

## Notes

- The current app is a PHP site served from `web/public`.
- No database setup is currently required for the working pages that were verified.
- The live assets used by the app are under `web/public/assets`.
- The copied capstone source material lives under `Incremental Capstones` inside this root.

## Next Structural Step

Use the copied capstone source assets already staged inside `FrancisBurnetCom\Incremental Capstones` so the project does not depend on external course folders at deploy time.
