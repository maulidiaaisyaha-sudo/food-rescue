$gitBash = Join-Path $env:ProgramFiles 'Git\bin\bash.exe'
if (-not (Test-Path $gitBash)) {
    Write-Error "Git Bash tidak ditemukan di $gitBash. Pasang Git for Windows atau jalankan sql/ekspor-supabase.sh dari Git Bash."
    exit 1
}
& $gitBash (Join-Path $PSScriptRoot 'ekspor-supabase.sh')
exit $LASTEXITCODE
