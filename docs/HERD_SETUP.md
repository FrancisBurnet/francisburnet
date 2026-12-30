# Herd PHP Runtime Setup

The reviewed release branch contains the site's source, browser models, and local verification tools. The full course datasets and some already-public evidence files are not all in Git.

## Current State

Herd is installed and working on this machine.

Verified local Herd state:

- Herd config root exists at `%USERPROFILE%\.config\herd`
- Herd CLI is available as `herd`
- On December 30, 2026, Windows canceled Herd's elevation for the site link and certificate trust. The relocated project was verified instead with a loopback PHP 8.4 preview.
- Use the project-specific link command below when elevation is available, then verify the actual target using `herd links` and a request to `https://francisburnet.test/`.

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
```

## Fallback Local Server

If you need a quick direct PHP server outside Herd routing, from the `FrancisBurnet` folder run:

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

Use the fallback server only for troubleshooting or quick checks. Prefer `https://francisburnet.test` for normal development.

The fallback uses Herd PHP 8.4 by default and scopes `SITE_BASE_URL` to the preview address, so canonical URLs and redirects stay on the preview while it runs. Select another installed runtime with `-PhpVersion 85` only when testing that specific version.

## Restore a Reviewed Preview

From the relocated checkout, use the reviewed release branch for a fresh preview. Keep unresolved local work in its current checkout; use a separate checkout for recovery verification. Keep the tracked files required by the selected smoke tests available, including the course CSVs and source artifacts. Use Git LFS for any tracked course images needed by broader project workflows.

```powershell
py -3.12 scripts/restore-preview-assets.py
py -3.12 scripts/restore-preview-assets.py --check
.\scripts\serve-with-herd.ps1
```

The restore command fetches 24 existing public demo fixtures and 17 driving case-study artifacts (about 16 MB total) from `francisburnet.com` at their original project-relative paths. It checks the size and SHA-256 from the reviewed manifest before writing each file and refuses to overwrite anything. A second run verifies what is already staged without downloading it again. This is a local preview recovery step, not a deployment command and not a complete copy of the production artifact repository. It does not rewrite course datasets, publish assets to GitHub, or access anything private.

For a preview created with Git LFS smudging disabled, hydrate the tracked image used by the online smoke check from that checkout before running the test:

```powershell
git lfs pull --include="Incremental Capstones/Deep Learning Specialization/Capstone Session 10/data/with_mask/with_mask_1.jpg" --exclude=""
py -3.12 scripts/verify-portfolio.py --url http://127.0.0.1:8080 --comparison
```

The ResNet50 browser descriptor and label metadata must match the published weight bundle. The reviewed branch keeps the descriptors that the live demo serves, including its output class order. The vessel comparison summary and its companion notes also match the public results. Do not deploy older copies from `main` over these files.

## Deployability Rule

Keep all site code, scripts, content, data copies, assets, and deployment notes inside the `FrancisBurnetCom` folder.

## Notes

- The current app is a PHP site served from `web/public`.
- No database setup is currently required for the working pages that were verified.
- The live assets used by the app are under `web/public/assets`.
- The copied capstone source material lives under `Incremental Capstones` inside this root.

## Next Structural Step

Use the copied capstone source assets already staged inside `FrancisBurnetCom\Incremental Capstones` so the project does not depend on external course folders at deploy time.
