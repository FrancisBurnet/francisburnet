# Live Deploy

Use `scripts/deploy-live.ps1` from the repository root (`X:\Dev\FrancisBurnetCom` on this machine) to publish the public site to `francisburnet.com`.

## Standard Deploy

Run:

```powershell
Set-Location 'X:\Dev\FrancisBurnetCom'
.\scripts\deploy-live.ps1
```

What it deploys:

- `web\public` to `/httpdocs`
- `web\includes` to `/includes`
- `Incremental Capstones` to `/Incremental Capstones`
- `Projects` to `/Projects`

## Reviewed File Release

For a focused fix, pass the exact reviewed repository-relative paths under `web/public` or `web/includes`. First run with `-PackageOnly` and inspect the archive with `tar.exe -tf`. Run with the same list and without `-PackageOnly` to deploy.

```powershell
.\scripts\deploy-live.ps1 -ReviewedFile @('web/public/example.php') -PackageOnly
```

The reviewed mode uses the site account, locks against another reviewed release, and backs up only the listed files before replacing them. The command prints the backup directory. For a post-deploy rollback, verify the backup and current live files, then restore the matching paths from `original` and remove only files that this release added. Confirm the same public checks after recovery.

The `release/portfolio-remediation-2026-12-30` Git branch is a reviewed source checkpoint for the December 30 live changes. Its scope is the checked release files and tooling, not a full artifact mirror or a snapshot of all uncommitted course and model work. Use Plesk's existing project artifacts with a reviewed-file release; do not ship the entire working tree from a partial checkout.

## First Credentialed Run

If the encrypted local credential file does not exist yet, run:

```powershell
Set-Location 'X:\Dev\FrancisBurnetCom'
.\scripts\deploy-live.ps1 -SaveCredential
```

This stores an encrypted credential at:

```text
C:\Users\franc\.francisburnet-live.credential.clixml
```

That file is machine- and user-scoped through PowerShell credential export. Later deploys can reuse it without prompting again.

## Package Only

To build the archive without uploading it:

```powershell
Set-Location 'X:\Dev\FrancisBurnetCom'
.\scripts\deploy-live.ps1 -PackageOnly
```

## Expected Success Output

Successful runs end with output like:

```text
Created deployment archive: ...
Using saved credential from ...
Uploaded archive to /tmp/...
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
- `File already exists on remote host` was caused by reusing a fixed archive filename; the script now generates a unique archive name per deploy.
- `Specified path is not a directory` was caused by uploading to a file path with `Set-SFTPItem`; the script now uploads into the remote directory and extracts the uploaded archive by name.
