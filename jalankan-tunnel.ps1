$ErrorActionPreference = 'Stop'
$projectDir = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $projectDir

$cloudflared = Get-Command cloudflared -ErrorAction SilentlyContinue | Select-Object -ExpandProperty Source -First 1
if (-not $cloudflared) {
    $candidates = @(
        (Join-Path $env:USERPROFILE 'cloudflared.exe'),
        'C:\Program Files (x86)\cloudflared\cloudflared.exe',
        'C:\Program Files\cloudflared\cloudflared.exe'
    )
    $cloudflared = $candidates | Where-Object { Test-Path $_ } | Select-Object -First 1
}

if (-not $cloudflared) {
    Write-Error 'cloudflared.exe tidak ditemukan.'
    exit 1
}

$serverProc = $null
$listening = Get-NetTCPConnection -LocalAddress '127.0.0.1' -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue
if (-not $listening) {
    Write-Host 'Menjalankan Laravel di http://127.0.0.1:8000 ...'
    $serverProc = Start-Process -FilePath 'php' -ArgumentList 'artisan', 'serve', '--host=127.0.0.1', '--port=8000' -WorkingDirectory $projectDir -PassThru -WindowStyle Minimized
    Start-Sleep -Seconds 2
} else {
    Write-Host 'Laravel sudah aktif di http://127.0.0.1:8000.'
}

try {
    Write-Host "Menjalankan tunnel dengan: $cloudflared"
    Write-Host 'Tekan Ctrl+C untuk berhenti.'
    & $cloudflared tunnel --url http://127.0.0.1:8000
} finally {
    if ($serverProc -and -not $serverProc.HasExited) {
        Stop-Process -Id $serverProc.Id -Force -ErrorAction SilentlyContinue
    }
}
