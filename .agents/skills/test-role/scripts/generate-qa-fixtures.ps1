param(
    [string]$OutDir = "e:\My_Projects\LearnVow\Learnvow november 2026\qa-reports\$(Get-Date -Format 'yyyy-MM-dd')\fixtures"
)

$phpGenerator = Join-Path $PSScriptRoot "generate-qa-fixtures.php"
if (-not (Test-Path $phpGenerator)) {
    Write-Error "Missing cross-platform generator: $phpGenerator"
    exit 1
}

php $phpGenerator $OutDir
exit $LASTEXITCODE
