#Requires -Version 7.0

param(
    [ValidateRange(1, 65535)]
    [int]$Port,
    [ValidateSet('127.0.0.1', 'localhost')]
    [string]$HostName = '127.0.0.1'
)

$ErrorActionPreference = 'Stop'
Set-StrictMode -Version Latest

$projectHost = 'francisburnet.test'
if ($Port) {
    $origin = "http://${HostName}:$Port"
} else {
    $origin = "https://$projectHost"
    $expectedRoot = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..\web\public')).Path
    $herdLink = Join-Path $env:USERPROFILE '.config\herd\config\valet\Sites\francisburnet'
    $link = Get-Item -LiteralPath $herdLink -Force -ErrorAction SilentlyContinue
    if (!$link -or !$link.LinkType) {
        throw "Herd site link missing: $herdLink. Run 'herd link francisburnet --secure' from $expectedRoot with Windows elevation."
    }
    $target = $link.ResolveLinkTarget($true)
    if (!$target -or !$target.Exists -or $target.FullName -ine $expectedRoot) {
        throw "Herd site link does not resolve to this checkout: $expectedRoot"
    }
    try {
        $addresses = [Net.Dns]::GetHostAddresses($projectHost)
    } catch {
        throw "$projectHost does not resolve. Check the Herd-managed Windows hosts entry."
    }
    if (!$addresses.Count -or ($addresses | Where-Object { ![Net.IPAddress]::IsLoopback($_) })) {
        throw "$projectHost must resolve only to loopback addresses."
    }
}

$handler = [Net.Http.HttpClientHandler]::new()
$handler.AllowAutoRedirect = $false
$handler.UseProxy = $false
$client = [Net.Http.HttpClient]::new($handler)
$client.Timeout = [TimeSpan]::FromSeconds(8)
function Get-PreviewBody([string]$Path, [int]$Status) {
    $url = $origin + $Path
    try {
        $response = $client.GetAsync($url).GetAwaiter().GetResult()
    } catch {
        throw "Could not connect to $url with normal network and TLS validation: $($_.Exception.GetBaseException().Message)"
    }
    try {
        if ([int]$response.StatusCode -ne $Status) {
            throw "$url returned $([int]$response.StatusCode); expected $Status."
        }
        if (!$response.Headers.Contains('X-Robots-Tag') -or
            ($response.Headers.GetValues('X-Robots-Tag') -join ',') -notmatch '(?i)(?:^|,)\s*noindex\s*(?:,|$)') {
            throw "$url is missing its preview noindex directive."
        }
        return $response.Content.ReadAsStringAsync().GetAwaiter().GetResult()
    } finally {
        $response.Dispose()
    }
}

try {
    $homepage = Get-PreviewBody '/' 200
    if (!$homepage.Contains('<link rel="canonical" href="' + $origin + '/">')) {
        throw 'The homepage canonical does not use the preview origin.'
    }
    [xml]$sitemap = Get-PreviewBody '/sitemap.php' 200
    $urls = @($sitemap.urlset.url | ForEach-Object { [string]$_.loc })
    if ($urls.Count -eq 0 -or $urls -cnotcontains ($origin + '/') -or
        ($urls | Where-Object { !$_.StartsWith("$origin/", [StringComparison]::Ordinal) })) {
        throw 'The sitemap does not use the preview origin for every URL.'
    }
    if ($Port) {
        Get-PreviewBody ('/preview-check-' + [guid]::NewGuid().ToString('N')) 404 | Out-Null
        Write-Host "PASS $origin homepage, all $($urls.Count) sitemap URLs, noindex, and loopback 404."
    } else {
        Write-Host "PASS $origin link target, loopback DNS, TLS, homepage, all $($urls.Count) sitemap URLs, and noindex."
    }
} finally {
    $client.Dispose()
}
