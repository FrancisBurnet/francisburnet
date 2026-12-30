$ErrorActionPreference = 'Stop'
Set-StrictMode -Version Latest

$deploy = Join-Path $PSScriptRoot 'deploy-live.ps1'
$id = [guid]::NewGuid().ToString('N')
$package = Join-Path $env:TEMP "francisburnet-test-$id.zip"
$other = Join-Path $env:TEMP "francisburnet-invalid-test-$id.zip"
$repo = Split-Path -Parent $PSScriptRoot

function Assert-Rejected([scriptblock]$Action, [string]$Reason) {
    try { & $Action } catch {
        if ($_.Exception.Message -like $Reason) { return }
        throw
    }
    throw "Expected rejection: $Reason"
}

function Test-ZipRejected([string[]]$Names) {
    $stream = [IO.File]::Open($other, 'CreateNew', 'Write', 'None')
    try {
        $zip = [IO.Compression.ZipArchive]::new($stream, 'Create', $true)
        try {
            foreach ($name in $Names) { $zip.CreateEntry($name) | Out-Null }
        } finally { $zip.Dispose() }
    } finally { $stream.Dispose() }
    try {
        $hash = (Get-FileHash -LiteralPath $other).Hash
        Assert-Rejected { & $deploy -ArchivePath $other -ExpectedSha256 $hash } '*Unexpected deployment archive entry*'
    } finally { Remove-Item -LiteralPath $other }
}

try {
    Assert-Rejected { & $deploy } '*Publish an inspected package*'
    Assert-Rejected { & $deploy -PackageOnly } '*nonempty -ReviewedFile list*'
    Assert-Rejected {
        & $deploy -PackageOnly -ReviewedFile 'web/public/../includes/config.php'
    } '*Invalid reviewed release path*'
    Assert-Rejected {
        & $deploy -PackageOnly -ReviewedFile 'web/error_docs/internal_server_error.html'
    } '*Invalid reviewed release path*'
    Assert-Rejected {
        & $deploy -PackageOnly -ReviewedFile @('web/public/robots.txt', 'web/public/robots.txt')
    } '*Duplicate reviewed path*'

    & $deploy -PackageOnly -ReviewedFile @('web/public/robots.txt', 'web/includes/page-metadata.php', 'web/error_docs/not_found.html') -ArchivePath $package
    $archiveHash = (Get-FileHash -LiteralPath $package).Hash
    $zip = [IO.Compression.ZipFile]::OpenRead($package)
    try {
        $sourcePaths = @{
            'httpdocs/robots.txt' = 'web/public/robots.txt'
            'includes/page-metadata.php' = 'web/includes/page-metadata.php'
            'error_docs/not_found.html' = 'web/error_docs/not_found.html'
        }
        if ($zip.Entries.Count -ne $sourcePaths.Count) { throw 'Archive entry count did not match review.' }
        foreach ($entry in $zip.Entries) {
            $source = $sourcePaths[$entry.FullName]
            if (!$source) { throw "Unexpected entry in test package: $($entry.FullName)" }
            $content = $entry.Open()
            try { $packagedHash = (Get-FileHash -InputStream $content).Hash } finally { $content.Dispose() }
            if ($packagedHash -ne (Get-FileHash -LiteralPath (Join-Path $repo $source)).Hash) {
                throw "Packaged bytes changed for $source"
            }
        }
    } finally { $zip.Dispose() }

    Assert-Rejected { & $deploy -ArchivePath $package -ExpectedSha256 ('0' * 64) } '*Archive SHA-256 does not match*'
    Assert-Rejected {
        & $deploy -PackageOnly -ReviewedFile 'web/public/robots.txt' -ArchivePath $package
    } '*already exists*'
    if ((Get-FileHash -LiteralPath $package).Hash -ne $archiveHash) { throw 'Existing archive was altered.' }

    Test-ZipRejected @('httpdocs/../escape.php')
    Test-ZipRejected @('Projects/example.php')
    Test-ZipRejected @('error_docs/internal_server_error.html')
    Test-ZipRejected @('httpdocs/test.php', 'httpdocs/TEST.php')
    Write-Host 'PASS reviewed archive contents, input validation, checksum rejection, and no overwrite.'
} finally {
    foreach ($file in @($package, $other)) {
        if (Test-Path -LiteralPath $file) { Remove-Item -LiteralPath $file }
    }
}
