param(
    [string]$HostName = 'plesk.bententerprise.com',
    [string]$UserName = 'fb123',
    [string]$RemoteUploadDir = '/tmp',
    [string]$RemoteExtractRoot = '/',
    [string]$ArchivePath = (Join-Path $env:TEMP ('francisburnet-live-{0}.zip' -f [guid]::NewGuid().ToString('N'))),
    [string]$CredentialPath = (Join-Path $env:USERPROFILE '.francisburnet-live.credential.clixml'),
    [string[]]$ReviewedFile = @(),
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

function Copy-DeployPayload {
    param(
        [Parameter(Mandatory = $true)]
        [string]$Source,

        [Parameter(Mandatory = $true)]
        [string]$Destination
    )

    if (!(Test-Path -LiteralPath $Source)) {
        throw "Deploy source does not exist: $Source"
    }

    $parentDir = Split-Path -Parent $Destination
    if ($parentDir -and !(Test-Path -LiteralPath $parentDir)) {
        New-Item -ItemType Directory -Path $parentDir -Force | Out-Null
    }

    Copy-Item -LiteralPath $Source -Destination $Destination -Recurse -Force
}

$repoRoot = Split-Path -Parent $PSScriptRoot
$releaseId = [guid]::NewGuid().ToString('N')
$stagingRoot = Join-Path $env:TEMP "francisburnet-live-staging-$releaseId"
$archiveFileName = Split-Path -Leaf $ArchivePath
$remoteArchivePath = ($RemoteUploadDir.TrimEnd('/') + '/' + $archiveFileName)

$payloads = @(
    @{ Source = (Join-Path $repoRoot 'web\public'); Target = 'httpdocs' },
    @{ Source = (Join-Path $repoRoot 'web\includes'); Target = 'includes' },
    @{ Source = (Join-Path $repoRoot 'Incremental Capstones'); Target = 'Incremental Capstones' },
    @{ Source = (Join-Path $repoRoot 'Projects'); Target = 'Projects' }
)

if ($ReviewedFile.Count) {
    if ($HostName -ne 'plesk.bententerprise.com' -or $UserName -ne 'fb123' -or $RemoteExtractRoot -ne '/' -or $RemoteUploadDir -ne '/tmp') {
        throw 'Reviewed releases must use the verified francisburnet.com deployment account and paths.'
    }
    if ($archiveFileName -cnotmatch '^francisburnet-live-[a-zA-Z0-9_-]+\.zip$') {
        throw 'Reviewed archive must be named francisburnet-live-<id>.zip.'
    }
    $payloads = @(foreach ($file in ($ReviewedFile | Select-Object -Unique)) {
        if ($file -cnotmatch '^web/(public|includes)/(([a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+\.[a-zA-Z0-9_-]+)$') {
            throw "Invalid reviewed release path: $file"
        }
        $targetRoot = if ($Matches[1] -eq 'public') { 'httpdocs' } else { 'includes' }
        $target = "$targetRoot/$($Matches[2])"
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
}

New-Item -ItemType Directory -Path $stagingRoot -Force | Out-Null

try {
    foreach ($payload in $payloads) {
        $destinationPath = Join-Path $stagingRoot $payload.Target
        Copy-DeployPayload -Source $payload.Source -Destination $destinationPath
    }

    if (Test-Path -LiteralPath $ArchivePath) {
        throw "Deployment archive already exists: $ArchivePath"
    }

    if (!(Get-Command tar.exe -ErrorAction SilentlyContinue)) {
        throw 'tar.exe is required to build the live deployment archive.'
    }

    $targets = @($payloads | ForEach-Object { $_.Target })
    & tar.exe -a -c -f $ArchivePath -C $stagingRoot @targets
    if ($LASTEXITCODE -ne 0 -or !(Test-Path -LiteralPath $ArchivePath)) {
        throw "Deployment archive was not created: $ArchivePath"
    }
} finally {
    $resolvedStage = (Resolve-Path -LiteralPath $stagingRoot).Path
    $resolvedTemp = (Resolve-Path -LiteralPath $env:TEMP).Path
    if ((Split-Path -Parent $resolvedStage) -eq $resolvedTemp -and (Split-Path -Leaf $resolvedStage) -eq "francisburnet-live-staging-$releaseId") {
        Remove-Item -LiteralPath $resolvedStage -Recurse -Force
    }
}

Write-Host "Created deployment archive: $ArchivePath"
Write-Host 'Archive includes:'
$payloads | ForEach-Object { Write-Host ('- ' + $_.Target) }

if ($PackageOnly) {
    return
}

Import-Module Posh-SSH -ErrorAction Stop
$credential = New-LiveCredential -UserName $UserName -HostName $HostName -CredentialPath $CredentialPath -SaveCredential:$SaveCredential

$sftpSession = $null
$sshSession = $null

try {
    $sftpSession = New-SFTPSession -ComputerName $HostName -Credential $credential -ErrorOnUntrusted
    Set-SFTPItem -SessionId $sftpSession.SessionId -Path $ArchivePath -Destination $RemoteUploadDir
    Write-Host "Uploaded archive to $remoteArchivePath"

    $sshSession = New-SSHSession -ComputerName $HostName -Credential $credential -ErrorOnUntrusted
    if ($ReviewedFile.Count) {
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
    } else {
        $deployCommand = "unzip -oq '$remoteArchivePath' -d '$RemoteExtractRoot' && rm -f '$remoteArchivePath'"
    }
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
    if ($sftpSession) {
        Remove-SFTPSession -SessionId $sftpSession.SessionId | Out-Null
    }

    if ($sshSession) {
        Remove-SSHSession -SessionId $sshSession.SessionId | Out-Null
    }
}

