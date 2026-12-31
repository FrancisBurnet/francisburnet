param(
    [ValidateSet('127.0.0.1', 'localhost')]
    [string]$HostName = '127.0.0.1',
    [ValidateRange(1, 65535)]
    [int]$Port = 8080,
    [ValidatePattern('^8[0-9]$')]
    [string]$PhpVersion = '84'
)

$projectRoot = Split-Path -Parent $PSScriptRoot
$publicRoot = Join-Path $projectRoot 'web\public'
$router = Join-Path $PSScriptRoot 'preview-router.php'
$herdBinRoot = Join-Path $env:USERPROFILE '.config\herd\bin'

if (-not (Test-Path $publicRoot)) {
    Write-Error "Public root not found: $publicRoot"
    exit 1
}

if (-not (Test-Path $herdBinRoot)) {
    Write-Host 'No Herd PHP runtime is installed yet.'
    Write-Host 'Open Herd and complete setup, then install a PHP version in Preferences > PHP.'
    exit 1
}

$phpExecutable = Join-Path $herdBinRoot "php$PhpVersion\php.exe"

if (-not (Test-Path -LiteralPath $phpExecutable -PathType Leaf)) {
    Write-Error "Herd PHP $PhpVersion not found at $phpExecutable. Install that runtime or select an installed version with -PhpVersion."
    exit 1
}

$serverAddress = "${HostName}:$Port"
$previewUrl = "http://$serverAddress"
Write-Host "Using Herd PHP: $phpExecutable"
Write-Host "Serving: $publicRoot"
Write-Host "URL: $previewUrl"

$originalSiteBase = $env:SITE_BASE_URL
try {
    $env:SITE_BASE_URL = $previewUrl
    & $phpExecutable -d memory_limit=256M -S $serverAddress -t $publicRoot $router
    if ($LASTEXITCODE -ne 0) {
        throw "Local PHP server exited with status $LASTEXITCODE."
    }
} finally {
    $env:SITE_BASE_URL = $originalSiteBase
}
