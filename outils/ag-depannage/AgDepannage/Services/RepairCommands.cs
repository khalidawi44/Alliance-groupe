using System.Text;

namespace AgDepannage.Services;

/// <summary>
/// Scripts PowerShell de dépannage envoyés au PC client (via WinRM), un par bouton.
/// Centralisé ici pour être testé unitairement.
///
/// RÈGLE DE SÛRETÉ : aucune commande ne doit COUPER le réseau du client (ex.
/// ipconfig /release), sinon la session WinRM se coupe elle-même. Les remises à
/// zéro réseau (winsock, pile IP) ne prennent effet qu'au redémarrage : sans danger.
///
/// Opérations LONGUES (sfc, DISM, chkdsk) : marquées, l'appelant leur donne un
/// délai plus grand (40 min) que les 6 min par défaut.
/// </summary>
public static class RepairCommands
{
    // ── Connexion ──────────────────────────────────────────────
    public const string HostInfo = @"
$os = Get-CimInstance Win32_OperatingSystem
[PSCustomObject]@{
  Poste = $env:COMPUTERNAME
  Utilisateur = $env:USERNAME
  OS = $os.Caption
  Demarrage = $os.LastBootUpTime
} | Format-List | Out-String";

    // ── LOT 1 : réparations Windows ────────────────────────────

    /// <summary>LONG. Répare le magasin de composants (DISM) puis les fichiers système (sfc).</summary>
    public const string RepairSystemFiles = @"
$o=@()
$o += '== DISM /RestoreHealth (reparation de Windows) =='
$o += (DISM /Online /Cleanup-Image /RestoreHealth 2>&1 | Select-Object -Last 12)
$o += ''
$o += '== SFC /scannow (verification des fichiers systeme) =='
$o += (sfc /scannow 2>&1 | Where-Object { $_ -and ($_ -replace '\0','').Trim() -ne '' } | Select-Object -Last 12)
($o | ForEach-Object { ($_ -replace '\0','') }) -join [Environment]::NewLine";

    /// <summary>LONG. Vérifie le disque système en lecture seule (sans redémarrage).</summary>
    public const string CheckDisk = @"
$o=@()
$o += '== CHKDSK C: /scan (verification du disque, sans redemarrage) =='
$o += (chkdsk C: /scan 2>&1 | Where-Object { $_ -and ($_ -replace '\0','').Trim() -ne '' } | Select-Object -Last 20)
($o | ForEach-Object { ($_ -replace '\0','') }) -join [Environment]::NewLine";

    /// <summary>Répare le réseau SANS couper la connexion (flushdns + resets au reboot).</summary>
    public const string RepairNetwork = @"
$o=@()
$o += 'Vidage du cache DNS :'
$o += (ipconfig /flushdns)
$o += ''
$o += 'Reinitialisation Winsock (effet au redemarrage) :'
$o += (netsh winsock reset)
$o += ''
$o += 'Reinitialisation de la pile IP (effet au redemarrage) :'
$o += (netsh int ip reset)
$o += ''
$o += 'Termine. Un REDEMARRAGE du poste finalise la remise a zero reseau.'
($o -join [Environment]::NewLine)";

    /// <summary>Nettoie temp + corbeille + cache Windows Update, et affiche l'espace libéré.</summary>
    public const string CleanDisk = @"
$ErrorActionPreference='SilentlyContinue'
$free0 = (Get-PSDrive C).Free
Get-ChildItem 'C:\Windows\Temp','C:\Windows\Prefetch' -Recurse -Force -ErrorAction SilentlyContinue | Remove-Item -Recurse -Force -ErrorAction SilentlyContinue
Get-ChildItem $env:TEMP -Recurse -Force -ErrorAction SilentlyContinue | Remove-Item -Recurse -Force -ErrorAction SilentlyContinue
try { Clear-RecycleBin -Force -ErrorAction SilentlyContinue } catch {}
try {
  Stop-Service wuauserv -Force -ErrorAction SilentlyContinue
  Remove-Item 'C:\Windows\SoftwareDistribution\Download\*' -Recurse -Force -ErrorAction SilentlyContinue
  Start-Service wuauserv -ErrorAction SilentlyContinue
} catch {}
$free1 = (Get-PSDrive C).Free
('Nettoyage termine. Espace libere : {0:N0} Mo. Espace libre restant : {1:N1} Go.' -f (($free1-$free0)/1MB), ($free1/1GB))";

    /// <summary>Liste les services en démarrage Automatique qui ne tournent pas.</summary>
    public const string FailedServices = @"
$s = Get-CimInstance Win32_Service | Where-Object { $_.StartMode -eq 'Auto' -and $_.State -ne 'Running' } | Select-Object Name, DisplayName, State
if($s){ 'Services automatiques a l arret :' + [Environment]::NewLine + (($s | ForEach-Object { ' - ' + $_.Name + '  (' + $_.DisplayName + ')  etat: ' + $_.State }) -join [Environment]::NewLine) + [Environment]::NewLine + 'Pour en relancer un : tape son nom ci-dessus puis Relancer le service.' }
else { 'Aucun service automatique a l arret : OK.' }";

    /// <summary>Relance un service par son nom.</summary>
    public static string RestartService(string name)
        => RestartServiceTemplate.Replace("__B64__", B64(name));

    private const string RestartServiceTemplate = @"
$n=[Text.Encoding]::UTF8.GetString([Convert]::FromBase64String('__B64__')).Trim()
if([string]::IsNullOrWhiteSpace($n)){ 'ERR: indique le nom du service'; return }
try { Restart-Service -Name $n -Force -ErrorAction Stop; 'Service ' + $n + ' relance avec succes.' }
catch { 'ERR: ' + $_.Exception.Message }";

    /// <summary>Déclenche une recherche Windows Update (best-effort).</summary>
    public const string WindowsUpdate = @"
$ErrorActionPreference='SilentlyContinue'
$done=$false
try { Start-Process -FilePath 'UsoClient.exe' -ArgumentList 'StartInteractiveScan' -WindowStyle Hidden; $done=$true } catch {}
if(-not $done){ try { (New-Object -ComObject Microsoft.Update.AutoUpdate).DetectNow(); $done=$true } catch {} }
if($done){ 'Recherche de mises a jour Windows lancee. L installation se poursuit cote client (Parametres > Windows Update).' }
else { 'ERR: impossible de declencher Windows Update a distance sur ce poste (a faire sur place).' }";

    // ── LOT 2 : PC qui rame / figé ─────────────────────────────

    /// <summary>Liste les programmes qui ne répondent pas (fenêtre figée).</summary>
    public const string NotRespondingList = @"
$p = Get-Process | Where-Object { $_.MainWindowHandle -ne 0 -and -not $_.Responding } | Select-Object Name, Id
if($p){ 'Programmes qui NE REPONDENT PAS :' + [Environment]::NewLine + (($p | ForEach-Object { ' - ' + $_.Name + '  (PID ' + $_.Id + ')' }) -join [Environment]::NewLine) }
else { 'Aucun programme bloque : tout repond normalement.' }";

    /// <summary>Ferme tous les programmes qui ne répondent pas.</summary>
    public const string KillNotResponding = @"
$p = Get-Process | Where-Object { $_.MainWindowHandle -ne 0 -and -not $_.Responding }
$n=0; foreach($x in $p){ try { Stop-Process -Id $x.Id -Force -ErrorAction SilentlyContinue; $n++ } catch {} }
'Programmes bloques fermes : ' + $n";

    /// <summary>Ferme un programme par son nom (ex: chrome).</summary>
    public static string KillByName(string name)
        => KillByNameTemplate.Replace("__B64__", B64(name));

    private const string KillByNameTemplate = @"
$n=[Text.Encoding]::UTF8.GetString([Convert]::FromBase64String('__B64__')).Trim()
$n=$n -replace '\.exe$',''
if([string]::IsNullOrWhiteSpace($n)){ 'ERR: indique le nom du programme'; return }
$p = Get-Process -Name $n -ErrorAction SilentlyContinue
if(-not $p){ 'Aucun programme nomme ' + $n + ' en cours.'; return }
$c=0; foreach($x in $p){ try { Stop-Process -Id $x.Id -Force -ErrorAction SilentlyContinue; $c++ } catch {} }
'Ferme : ' + $c + ' instance(s) de ' + $n";

    /// <summary>Relance le bureau (explorer) quand l'écran est figé.</summary>
    public const string RestartExplorer = @"
Stop-Process -Name explorer -Force -ErrorAction SilentlyContinue
Start-Sleep -Seconds 1
if(-not (Get-Process -Name explorer -ErrorAction SilentlyContinue)){ try { Start-Process explorer.exe } catch {} }
'Bureau (explorer) relance. Si l ecran reste noir, demander au client de patienter ou de se reconnecter.'";

    /// <summary>Liste les programmes lancés au démarrage.</summary>
    public const string ListStartup = @"
$s = Get-CimInstance Win32_StartupCommand | Select-Object Name, Location
if($s){ 'Programmes au demarrage :' + [Environment]::NewLine + (($s | ForEach-Object { ' - ' + $_.Name + '   [' + $_.Location + ']' }) -join [Environment]::NewLine) }
else { 'Aucun programme au demarrage detecte.' }";

    /// <summary>Top consommateurs CPU et RAM.</summary>
    public const string TopConsumers = @"
$o=@()
$o += '== Top CPU =='
$o += (Get-Process | Sort-Object CPU -Descending | Select-Object -First 6 | ForEach-Object { (' {0,-26} {1,8:N0} s CPU' -f $_.ProcessName, $_.CPU) })
$o += ''
$o += '== Top RAM =='
$o += (Get-Process | Sort-Object WorkingSet64 -Descending | Select-Object -First 6 | ForEach-Object { (' {0,-26} {1,8:N0} Mo' -f $_.ProcessName, ($_.WorkingSet64/1MB)) })
($o -join [Environment]::NewLine)";

    /// <summary>Espace disque libre par lecteur.</summary>
    public const string DiskSpace = @"
'Espace disque :' + [Environment]::NewLine + ((Get-CimInstance Win32_LogicalDisk -Filter 'DriveType=3' | ForEach-Object { (' {0} : {1:N0} Go libres / {2:N0} Go' -f $_.DeviceID, ($_.FreeSpace/1GB), ($_.Size/1GB)) }) -join [Environment]::NewLine)";

    private static string B64(string s) => Convert.ToBase64String(Encoding.UTF8.GetBytes(s ?? ""));
}
