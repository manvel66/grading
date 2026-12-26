#Requires -Version 5.1
<#
.SYNOPSIS
    Menghentikan dan menghapus autostart queue worker Laravel.

.DESCRIPTION
    Menghapus shortcut di folder Startup yang dibuat oleh
    install-queue-worker.ps1, lalu menghentikan proses worker yang sedang
    berjalan. Setelah ini worker tidak lagi jalan otomatis.

        powershell -ExecutionPolicy Bypass -File scripts\uninstall-queue-worker.ps1

.PARAMETER ShortcutName
    Nama file shortcut di folder Startup. Default: LaravelQueueWorker
#>
[CmdletBinding()]
param(
    [string]$ShortcutName = 'LaravelQueueWorker'
)

$ErrorActionPreference = 'Stop'

# 1. Hentikan proses worker (loop bat + php artisan queue:work).
Get-CimInstance Win32_Process -Filter "Name='cmd.exe'" -ErrorAction SilentlyContinue |
    Where-Object { $_.CommandLine -like '*queue-worker.bat*' } |
    ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }
Get-CimInstance Win32_Process -ErrorAction SilentlyContinue |
    Where-Object { $_.Name -eq 'php.exe' -and $_.CommandLine -like '*artisan queue:work*' } |
    ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }

# 2. Hapus shortcut autostart.
$startupDir = [Environment]::GetFolderPath('Startup')
$shortcut   = Join-Path $startupDir ($ShortcutName + '.lnk')

if (Test-Path -LiteralPath $shortcut) {
    Remove-Item -LiteralPath $shortcut -Force
    Write-Host "Autostart dihapus: $shortcut" -ForegroundColor Green
} else {
    Write-Host "Shortcut '$ShortcutName.lnk' tidak ada (mungkin sudah dihapus)." -ForegroundColor Yellow
}

Write-Host 'Worker sudah dihentikan dan tidak akan jalan otomatis lagi.'
