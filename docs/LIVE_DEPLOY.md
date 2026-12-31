# Live Deploy

Use PowerShell 7 and `scripts/deploy-live.ps1` from the repository root (`X:\Dev\FrancisBurnetCom` on this machine) to publish to `francisburnet.com`. The script does not upload a whole checkout.

## Reviewed File Release

After testing, package only the reviewed repository-relative files under `web/public` or `web/includes`, or the exact file `web/error_docs/not_found.html`. Choose an unused local ZIP path. Inspect the contents and keep the SHA-256 printed by the packaging step:

```powershell
$zip = Join-Path $env:TEMP ('francisburnet-reviewed-' + [guid]::NewGuid().ToString('N') + '.zip')
.\scripts\deploy-live.ps1 -PackageOnly -ReviewedFile @('web/public/robots.txt') -ArchivePath $zip
tar.exe -tf $zip
tar.exe -xOf $zip httpdocs/robots.txt
```

Publish the same ZIP using the checksum from that review, not by rebuilding it:

```powershell
.\scripts\deploy-live.ps1 -ArchivePath $zip -ExpectedSha256 '<printed SHA-256>'
```

The publisher rejects mismatched checksums and destinations outside the site's web files. It verifies the uploaded bytes over SFTP before extraction, uses the assigned site account and release lock, and backs up the listed files before replacing them. It preserves permissions on existing files and makes new files under `httpdocs` readable by the web server. Keep the local archive and the printed remote backup path with the release record. For rollback, first compare each current live file against the `incoming` copy for that release. Restore matching paths from `original` and remove only matching files that the release added. Do not replace a newer deployment. Rerun the public checks after recovery.

The portable 404 document maps to the existing, site-owned Plesk `error_docs/not_found.html`. Updating the document does not require a server reload or changes to the Plesk error mappings. Verify a nonexistent nested URL returns HTTP 404 and renders the portfolio recovery links. The loopback preview uses the same file through its own router; check production to verify Plesk's mapping independently.

The `release/portfolio-remediation-2026-12-30` Git branch records the December 30 reviewed source and tooling. Its commits can be merged into `main` without publishing to Plesk. Neither branch is a full artifact mirror or a snapshot of uncommitted course and model work. Use Plesk's existing project artifacts with a reviewed-file release; do not ship the entire working tree from a partial checkout.

To reproduce the smoke tests without the original working tree, follow the reviewed preview restore steps in `docs/HERD_SETUP.md`. This uses only already-public fixtures and does not write to Plesk.

## First Credentialed Run

If the encrypted local credential file does not exist yet, append `-SaveCredential` to the reviewed publish command above. It prompts for the assigned site account and saves the encrypted credential at:

```text
C:\Users\franc\.francisburnet-live.credential.clixml
```

That file is machine- and user-scoped through PowerShell credential export. Later deploys can reuse it without prompting again.

## Local Release Checks

Run `pwsh -NoProfile -File scripts/test-deploy-live.ps1` to check local archive creation, entry validation, checksum rejection, and preservation of an existing archive. It does not connect to Plesk.

## Expected Success Output

Successful runs end with output like:

```text
Created deployment archive: ...
SHA-256: ...
Using saved credential from ...
Uploaded archive to /tmp/...
Backup: /tmp/francisburnet-release-.../original
Live deployment completed successfully.
```

## Post-Deploy Checks

Verify these URLs:

- `https://francisburnet.com/`
- `https://francisburnet.com/projects.php`
- `https://francisburnet.com/incremental-capstone.php`
- `https://francisburnet.com/automating-port-operations.php`
- `https://francisburnet.com/assets/demos/automating-port-operations-detector.html`
- `https://francisburnet.com/assets/models/automating-port-operations-transfer/model.json`
- `https://francisburnet.com/robots.txt`
- `https://francisburnet.com/sitemap.php`

Also confirm:

- the skip link appears when tabbing from the top of the page
- the main page heading is present as a single top-level `h1`
- the response includes the shared hardening headers from `web/includes/header.php`

## Known Failure Modes

- `Permission denied (password)` means the wrong SSH password was entered for `fb123@plesk.bententerprise.com`.
- `Archive SHA-256 does not match` means the ZIP is not the one that was reviewed. Inspect the intended ZIP and checksum instead of rebuilding during publish.
- A missing destination directory stops the release before any application file is replaced. Verify the parent path and create only the intended directory under this site's document root before retrying the inspected package.
