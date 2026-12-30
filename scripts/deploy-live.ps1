param(
    [string]$ArchivePath,
    [string]$CredentialPath = (Join-Path $env:USERPROFILE '.francisburnet-live.credential.clixml'),
    [string[]]$ReviewedFile = @(),
    [string]$ExpectedSha256,
    [switch]$SaveCredential,
    [switch]$PackageOnly
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

function New-LiveCredential {
    param(
        [Parameter(Mandatory = $true)]
        [string]$UserName,

        [Parameter(Mandatory = $true)]
        [string]$HostName,

        [Parameter(Mandatory = $true)]
        [string]$CredentialPath,

        [switch]$SaveCredential
    )

    if ($CredentialPath -and (Test-Path -LiteralPath $CredentialPath)) {
        $storedCredential = Import-Clixml -LiteralPath $CredentialPath
        if ($storedCredential -isnot [pscredential]) {
            throw "Stored credential is invalid: $CredentialPath"
        }

        if ($storedCredential.UserName -ne $UserName) {
            throw "Stored credential user '$($storedCredential.UserName)' does not match requested user '$UserName'."
        }

        Write-Host "Using saved credential from $CredentialPath"
        return $storedCredential
    }

    $securePassword = Read-Host -Prompt "Enter SSH password for $UserName@$HostName" -AsSecureString
    $credential = [pscredential]::new($UserName, $securePassword)

    if ($SaveCredential) {
        $credentialDirectory = Split-Path -Parent $CredentialPath
        if ($credentialDirectory -and !(Test-Path -LiteralPath $credentialDirectory)) {
            New-Item -ItemType Directory -Path $credentialDirectory -Force | Out-Null
        }

        $credential | Export-Clixml -LiteralPath $CredentialPath
        Write-Host "Saved encrypted credential to $CredentialPath"
    }

    return $credential
}

$repoRoot = (Resolve-Path -LiteralPath (Split-Path -Parent $PSScriptRoot)).Path
$releaseId = [guid]::NewGuid().ToString('N')
$hostName = 'plesk.bententerprise.com'
$userName = 'fb123'
$remoteArchivePath = "/tmp/francisburnet-live-$releaseId.zip"
$filePattern = '([a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+\.[a-zA-Z0-9_-]+'
$entryPattern = "\A(?:(?:httpdocs|includes)/$filePattern|error_docs/not_found\.html)\z"

if ($PackageOnly) {
    if (!$ReviewedFile.Count -or $ExpectedSha256 -or $SaveCredential) {
        throw 'Package with -PackageOnly and a nonempty -ReviewedFile list.'
    }
    if (!$ArchivePath) {
        $ArchivePath = Join-Path $env:TEMP "francisburnet-live-$releaseId.zip"
    }

    $seen = [Collections.Generic.HashSet[string]]::new([StringComparer]::OrdinalIgnoreCase)
    $payloads = @(foreach ($file in $ReviewedFile) {
        if ($file -ceq 'web/error_docs/not_found.html') {
            $target = 'error_docs/not_found.html'
        } elseif ($file -cmatch "\Aweb/(public|includes)/($filePattern)\z") {
            $targetRoot = if ($Matches[1] -eq 'public') { 'httpdocs' } else { 'includes' }
            $target = "$targetRoot/$($Matches[2])"
        } else {
            throw "Invalid reviewed release path: $file"
        }
        if (!$seen.Add($target)) { throw "Duplicate reviewed path: $file" }
        $source = Join-Path $repoRoot $file
        if (!(Test-Path -LiteralPath $source -PathType Leaf)) {
            throw "Reviewed file does not exist: $file"
        }
        $item = Get-Item -LiteralPath $source
        while ($item.FullName -ne $repoRoot) {
            if ($item.Attributes -band [IO.FileAttributes]::ReparsePoint) {
                throw "Reviewed file traverses a link: $file"
            }
            $item = if ($item -is [IO.FileInfo]) { $item.Directory } else { $item.Parent }
        }
        @{ Source = $source; Target = $target }
    })
    $ArchivePath = $ExecutionContext.SessionState.Path.GetUnresolvedProviderPathFromPSPath($ArchivePath)
    if ([IO.Path]::GetExtension($ArchivePath) -ine '.zip') {
        throw 'ArchivePath must name a .zip file.'
    }

    $output = [IO.File]::Open($ArchivePath, 'CreateNew', 'ReadWrite', 'None')
    try {
        $zip = [IO.Compression.ZipArchive]::new($output, 'Create', $true)
        try {
            foreach ($payload in $payloads) {
                [IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $payload.Source, $payload.Target) | Out-Null
            }
        } finally { $zip.Dispose() }
        $output.Position = 0
        $checksum = (Get-FileHash -InputStream $output).Hash
    } catch {
        $output.Dispose()
        Remove-Item -LiteralPath $ArchivePath
        throw
    } finally { $output.Dispose() }

    Write-Host "Created deployment archive: $ArchivePath"
    Write-Host "SHA-256: $checksum"
    $payloads | ForEach-Object { Write-Host ('- ' + $_.Target) }
    return
}

if ($ReviewedFile.Count -or !$ArchivePath -or $ExpectedSha256 -notmatch '\A[0-9a-fA-F]{64}\z') {
    throw 'Publish an inspected package with -ArchivePath and -ExpectedSha256; use -PackageOnly to create it first.'
}

$archiveFile = (Resolve-Path -LiteralPath $ArchivePath).Path
$archive = [IO.File]::Open($archiveFile, 'Open', 'Read', 'Read')
$sftpSession = $null
$sshSession = $null
$uploaded = $false

try {
    $checksum = (Get-FileHash -InputStream $archive).Hash
    if ($checksum -ine $ExpectedSha256) {
        throw 'Archive SHA-256 does not match the inspected package.'
    }
    $archive.Position = 0
    $zip = [IO.Compression.ZipArchive]::new($archive, 'Read', $true)
    try {
        $seen = [Collections.Generic.HashSet[string]]::new([StringComparer]::OrdinalIgnoreCase)
        $targets = @(foreach ($entry in $zip.Entries) {
            $target = $entry.FullName
            $unixType = ($entry.ExternalAttributes -shr 16) -band 0xF000
            if ($target -cnotmatch $entryPattern -or ($entry.ExternalAttributes -band 0x10) -or
                $unixType -notin (0, 0x8000) -or !$seen.Add($target)) {
                throw "Unexpected deployment archive entry: $target"
            }
            $target
        })
        if (!$targets.Count) { throw 'The deployment archive is empty.' }
    } finally { $zip.Dispose() }

    Import-Module Posh-SSH -ErrorAction Stop
    $credential = New-LiveCredential -UserName $userName -HostName $hostName -CredentialPath $CredentialPath -SaveCredential:$SaveCredential
    $sftpSession = New-SFTPSession -ComputerName $hostName -Credential $credential -ErrorOnUntrusted
    $archive.Position = 0
    $sftpSession.Session.UploadFile($archive, $remoteArchivePath, $false)
    $uploaded = $true
    $uploadedArchive = $sftpSession.Session.OpenRead($remoteArchivePath)
    try {
        if ((Get-FileHash -InputStream $uploadedArchive).Hash -ne $checksum) {
            throw 'Uploaded archive SHA-256 does not match the inspected package.'
        }
    } finally { $uploadedArchive.Dispose() }
    Write-Host "Uploaded archive to $remoteArchivePath"

    $sshSession = New-SSHSession -ComputerName $hostName -Credential $credential -ErrorOnUntrusted
    $deployCommand = @'
set -eu
test "$(id -un)" = fb123
test -f /httpdocs/index.php
test -f /includes/config.php
umask 077
release=/tmp/francisburnet-release-__ID__
archive=__ARCHIVE__
lock=/tmp/francisburnet-reviewed-release.lock
mkdir "$lock"
trap 'rm -f "$archive"; rmdir "$lock"' EXIT
mkdir "$release" "$release/incoming" "$release/original"
unzip -oq "$archive" -d "$release/incoming"
set -- __TARGETS__
for file do
    parent=${file%/*}
    test "$(cd -P "/$parent" && pwd -P)" = "/$parent"
    test -f "$release/incoming/$file"
    test ! -L "$release/incoming/$file"
    test ! -L "/$file"
    mkdir -p "$release/original/$parent"
    if test -f "/$file"; then
        cp -p "/$file" "$release/original/$file"
    else
        test ! -e "/$file"
    fi
done

applied=
stage=
rollback() {
    result=$?
    trap - EXIT
    test -z "$stage" || rm -f "$stage"
    for file in $applied; do
        if test -f "$release/original/$file"; then
            restore="/$file.francisburnet-__ID__.restore"
            cp -p "$release/original/$file" "$restore" && mv -f "$restore" "/$file" || result=1
        else
            rm -f "/$file" || result=1
        fi
    done
    rm -f "$archive"
    rmdir "$lock"
    printf 'Release failed; rollback source: %s/original\n' "$release" >&2
    exit "$result"
}
trap rollback EXIT
umask 022
for file do
    stage="/$file.francisburnet-__ID__"
    if test -f "$release/original/$file"; then
        cp -p "$release/original/$file" "$stage"
    fi
    cp "$release/incoming/$file" "$stage"
    if ! test -f "$release/original/$file"; then
        case "$file" in
            httpdocs/*|error_docs/not_found.html) chmod 0644 "$stage" ;;
        esac
    fi
    mv -f "$stage" "/$file"
    applied="$file $applied"
    stage=
done
trap - EXIT
rm -f "$archive"
rmdir "$lock"
printf 'Backup: %s/original\n' "$release"
'@
    $deployCommand = ($deployCommand -replace "\r\n", "`n").Replace('__ID__', $releaseId).Replace('__ARCHIVE__', $remoteArchivePath).Replace('__TARGETS__', ($targets -join ' '))
    $deployResult = Invoke-SSHCommand -SessionId $sshSession.SessionId -Command $deployCommand

    if ($deployResult.ExitStatus -ne 0) {
        $remoteError = ($deployResult.Error | Out-String).Trim()
        if (!$remoteError) {
            $remoteError = ($deployResult.Output | Out-String).Trim()
        }
        throw "Remote deploy failed with exit status $($deployResult.ExitStatus): $remoteError"
    }

    $deployResult.Output | Write-Host
    Write-Host 'Live deployment completed successfully.'
}
finally {
    $archive.Dispose()
    if ($sshSession) {
        Remove-SSHSession -SessionId $sshSession.SessionId | Out-Null
    }
    if ($sftpSession) {
        try {
            if ($uploaded -and $sftpSession.Session.Exists($remoteArchivePath)) {
                $sftpSession.Session.DeleteFile($remoteArchivePath)
            }
        } catch {
            Write-Warning "Could not remove this release's uploaded archive: $remoteArchivePath"
        } finally {
            Remove-SFTPSession -SessionId $sftpSession.SessionId | Out-Null
        }
    }
}

