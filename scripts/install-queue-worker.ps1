#Requires -Version 5.1
<#
.SYNOPSIS
    Membuat queue worker Laravel otomatis jalan setiap kali log on (tanpa admin).

.DESCRIPTION
    Menaruh sebuah shortcut di folder Startup milik user. Shortcut itu
    menjalankan scripts\queue-worker.vbs secara tersembunyi, dan VBS tersebut
    memanggil scripts\queue-worker.bat yang menjaga `php artisan queue:work`
    tetap hidup (otomatis restart bila berhenti / crash).

    Cara ini TIDAK membutuhkan hak Administrator.

    Jalankan sekali:

        powershell -ExecutionPolicy Bypass -File scripts\install-queue-worker.ps1

.PARAMETER ShortcutName
    Nama file shortcut di folder Startup. Default: LaravelQueueWorker
#>
[CmdletBinding()]
param(
    [string]$ShortcutName = 'LaravelQueueWorker'
)

$ErrorActionPreference = 'Stop'

$scriptsDir  = $PSScriptRoot
$projectRoot = (Resolve-Path (Join-Path $scriptsDir '..')).Path
$workerBat   = Join-Path $scriptsDir 'queue-worker.bat'
$launcherVbs = Join-Path $scriptsDir 'queue-worker.vbs'

foreach ($f in @($workerBat, $launcherVbs)) {
    if (-not (Test-Path -LiteralPath $f)) { throw "Tidak menemukan file: $f" }
}

# Hentikan worker yang mungkin sedang jalan supaya tidak dobel.
Get-CimInstance Win32_Process -Filter "Name='cmd.exe'" -ErrorAction SilentlyContinue |
    Where-Object { $_.CommandLine -like '*queue-worker.bat*' } |
    ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }
Get-CimInstance Win32_Process -ErrorAction SilentlyContinue |
    Where-Object { $_.Name -eq 'php.exe' -and $_.CommandLine -like '*artisan queue:work*' } |
    ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }

# Pasang shortcut di folder Startup.
$startupDir = [Environment]::GetFolderPath('Startup')
$shortcut   = Join-Path $startupDir ($ShortcutName + '.lnk')
$wscript    = Join-Path $env:SystemRoot 'System32\wscript.exe'

$shell = New-Object -ComObject WScript.Shell
$lnk = $shell.CreateShortcut($shortcut)
$lnk.TargetPath       = $wscript
$lnk.Arguments        = '"' + $launcherVbs + '"'
$lnk.WorkingDirectory = $projectRoot
$lnk.WindowStyle      = 7
$lnk.Description      = 'Menjaga queue worker Laravel (penilaian AI) tetap berjalan.'
$lnk.Save()

# Jalankan sekarang juga (tersembunyi).
Start-Process -FilePath $wscript -ArgumentList ('"' + $launcherVbs + '"') -WindowStyle Hidden

Write-Host ''
Write-Host 'BERHASIL.' -ForegroundColor Green
Write-Host "Shortcut '$ShortcutName.lnk' dipasang di folder Startup:"
Write-Host "  $startupDir"
Write-Host 'Worker otomatis hidup setiap kali Anda log on, dan sudah dijalankan sekarang.'
Write-Host ''
Write-Host 'Lihat log  : Get-Content storage\logs\queue-worker.log -Wait'
Write-Host 'Hentikan   : powershell -ExecutionPolicy Bypass -File scripts\uninstall-queue-worker.ps1'
