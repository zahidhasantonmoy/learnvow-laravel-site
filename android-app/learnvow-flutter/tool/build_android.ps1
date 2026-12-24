<#
.SYNOPSIS
    Builds the LearnVow Android app for a given flavor and mode.

.DESCRIPTION
    Release output is split per ABI by default, because a fat APK carries the native
    libraries for every architecture at once. On this app that is 55 MB of a 59 MB APK:
    arm64-v8a, armeabi-v7a and x86_64 each ship their own libflutter.so and libapp.so,
    and a phone can only ever run one of them. A per-ABI APK is about 20 MB, which
    matters when the audience is on cheap Android phones and metered data.

    Release APKs are built for the two ABIs real phones use. x86_64 is for emulators and
    a few Chromebooks, so it is left out of sideload APKs (use -Mode debug on an
    emulator) and kept in the app bundle, where Play ships each device only its own
    slice and the extra ABI costs no reader anything.

    Release and appbundle builds are obfuscated with their symbols written to
    build/symbols/<flavor>. KEEP THOSE SYMBOL FILES for every build you ship: without
    them a crash report from that build cannot be read back to source lines.
#>
param(
    [ValidateSet('play', 'direct')]
    [string]$Flavor = 'direct',
    [ValidateSet('debug', 'release', 'appbundle')]
    [string]$Mode = 'debug',

    # Build one APK holding every ABI. Slower to download and ~3x the size; use only when
    # a single file has to run on any device, such as a manual hardware-test handout.
    [switch]$FatApk,

    # Keep Dart symbol names in the binary. Only for diagnosing a release-only crash.
    [switch]$NoObfuscate
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

$defineFile = "config/$Flavor.json"
if (-not (Test-Path $defineFile)) {
    throw "Missing define file $defineFile"
}

$common = @('--flavor', $Flavor, '--dart-define-from-file', $defineFile)

$symbolDir = "build/symbols/$Flavor"
$hardening = @()
if (-not $NoObfuscate) {
    New-Item -ItemType Directory -Force -Path $symbolDir | Out-Null
    $hardening = @('--obfuscate', "--split-debug-info=$symbolDir")
}

if ($Mode -eq 'appbundle') {
    if ($Flavor -ne 'play') {
        throw 'App bundles are intended for the play flavor. Use -Mode release for direct APK builds.'
    }
    & flutter build appbundle --release @common @hardening
} elseif ($Mode -eq 'release') {
    $buildArgs = @('build', 'apk', '--release') + $common + $hardening
    $buildArgs += @('--target-platform', 'android-arm,android-arm64')
    if (-not $FatApk) { $buildArgs += '--split-per-abi' }
    & flutter @buildArgs
} else {
    & flutter build apk --debug @common
}
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

# Report what shipped, so an unexpectedly large artifact is caught here and not by a reader
# staring at a download bar.
$outDir = if ($Mode -eq 'appbundle') { 'build/app/outputs/bundle' } else { 'build/app/outputs/flutter-apk' }
if (Test-Path $outDir) {
    Write-Output ''
    Write-Output 'Artifacts:'
    Get-ChildItem -Path $outDir -Recurse -Include *.apk, *.aab |
        Where-Object { $_.LastWriteTime -gt (Get-Date).AddMinutes(-30) } |
        Sort-Object Length -Descending |
        ForEach-Object { '{0,8:N1} MB  {1}' -f ($_.Length / 1MB), $_.Name }
}
if (-not $NoObfuscate -and (Test-Path $symbolDir)) {
    Write-Output ''
    Write-Output "Debug symbols: $symbolDir (keep these to decode crash reports from this build)"
}

# Verify the artifact actually carries the assets now on disk.
#
# A Gradle asset-merge task can report UP-TO-DATE against a stale snapshot and quietly
# package the previous flutter_assets. That happened here while the broken Inter files were
# being replaced: the build reported success and the APK still held the old bytes. Source
# tests cannot catch it, because the mistake happens after they run.
#
# Returns the entries that are not fonts; an empty result means the artifact is good. The
# caller does the printing: anything this wrote to the output stream would be captured into
# the return value instead of reaching the terminal.
function Get-NonFontEntries {
    param([string]$ArtifactPath)

    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $zip = [System.IO.Compression.ZipFile]::OpenRead($ArtifactPath)
    try {
        $bad = @()
        $fonts = @($zip.Entries | Where-Object { $_.FullName -like '*/assets/fonts/*.ttf' })
        foreach ($entry in $fonts) {
            $stream = $entry.Open()
            try {
                $head = New-Object byte[] 4
                $null = $stream.Read($head, 0, 4)
            } finally { $stream.Dispose() }
            # Every TrueType/OpenType file opens with one of these sfnt versions.
            $hex = ($head | ForEach-Object { $_.ToString('x2') }) -join ''
            if (@('00010000', '4f54544f', '74746366', '74727565') -notcontains $hex) {
                $bad += "$($entry.Name) starts 0x$hex"
            }
        }
        return [pscustomobject]@{ Checked = $fonts.Count; Bad = $bad }
    } finally { $zip.Dispose() }
}

if ($Mode -ne 'appbundle' -and (Test-Path $outDir)) {
    $failed = $false
    $recent = Get-ChildItem -Path $outDir -Filter *.apk |
        Where-Object { $_.LastWriteTime -gt (Get-Date).AddMinutes(-30) }
    foreach ($apk in $recent) {
        $result = Get-NonFontEntries -ArtifactPath $apk.FullName
        if ($result.Bad.Count -gt 0) {
            $failed = $true
            Write-Output ''
            Write-Output "FAILED: $($apk.Name) packaged files that are not fonts:"
            $result.Bad | ForEach-Object { Write-Output "  $_" }
            Write-Output 'Run `flutter clean` and build again; see tool/fonts/README.md.'
        } else {
            Write-Output "Verified $($result.Checked) packaged fonts in $($apk.Name)."
        }
    }
    if ($failed) { exit 1 }
}
