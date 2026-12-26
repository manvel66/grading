' ============================================================
'  Peluncur tersembunyi queue worker Laravel (Windows).
'  Menjalankan scripts\queue-worker.bat tanpa jendela konsol.
'  Dipasang otomatis oleh install-queue-worker.ps1.
' ============================================================
Option Explicit

Dim fso, scriptDir, projectRoot, bat, sh
Set fso = CreateObject("Scripting.FileSystemObject")

scriptDir   = fso.GetParentFolderName(WScript.ScriptFullName)
projectRoot = fso.GetParentFolderName(scriptDir)
bat         = fso.BuildPath(scriptDir, "queue-worker.bat")

Set sh = CreateObject("WScript.Shell")
sh.CurrentDirectory = projectRoot
' 0 = jendela tersembunyi, False = tidak menunggu proses selesai.
sh.Run "cmd /c """ & bat & """", 0, False
