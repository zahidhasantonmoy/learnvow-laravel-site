param(
    [ValidateSet('play', 'direct')]
    [string]$Flavor = 'direct',
    [ValidateSet('debug', 'release', 'appbundle')]
    [string]$Mode = 'debug',
    [switch]$SplitPerAbi
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

$defineFile = "config/$Flavor.json"
if (-not (Test-Path $defineFile)) {
    throw "Missing define file $defineFile"
}

$common = @('--flavor', $Flavor, '--dart-define-from-file', $defineFile)
if ($Mode -eq 'appbundle') {
    if ($Flavor -ne 'play') {
        throw 'App bundles are intended for the play flavor. Use -Mode release for direct APK builds.'
    }
    & flutter build appbundle --release @common
} elseif ($Mode -eq 'release') {
    $buildArgs = @('build', 'apk', '--release') + $common
    if ($SplitPerAbi) { $buildArgs += '--split-per-abi' }
    & flutter @buildArgs
} else {
    & flutter build apk --debug @common
}
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
