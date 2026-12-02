#requires -Version 7
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
if (-not (Test-Path -LiteralPath .env.docker.local)) {
    $bytes = [byte[]]::new(32)
    [Security.Cryptography.RandomNumberGenerator]::Fill($bytes)
    $appSecret = [Convert]::ToHexString($bytes).ToLowerInvariant()
    [Security.Cryptography.RandomNumberGenerator]::Fill($bytes)
    $dbPassword = [Convert]::ToHexString($bytes).ToLowerInvariant()
    [Security.Cryptography.RandomNumberGenerator]::Fill($bytes)
    $demoPassword = [Convert]::ToHexString($bytes).ToLowerInvariant()
    Set-Content .env.docker.local -Encoding utf8NoBOM -Value @("APP_SECRET=$appSecret","DB_PASSWORD=$dbPassword","DEMO_PASSWORD=$demoPassword",'APP_PORT=8080')
}
docker compose --env-file .env.docker.local -f compose.delivery.yaml up -d --build --wait --wait-timeout 300
if ($LASTEXITCODE -ne 0) { throw 'Docker startup failed; inspect docker compose logs web.' }
$settings = @{}
foreach ($line in Get-Content .env.docker.local) { $parts=$line -split '=',2; $settings[$parts[0]]=$parts[1] }
Write-Host ("Open http://127.0.0.1:" + $settings['APP_PORT'])
Write-Host 'Accounts: admin / librarian / member'
Write-Host ("Local demo password: " + $settings['DEMO_PASSWORD'])
