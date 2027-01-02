using System.Diagnostics;
using System.Text;

namespace AgDepannage.Services;

/// <summary>
/// Session distante WinRM. On délègue au powershell.exe du système (Windows
/// PowerShell 5.1), dont "Invoke-Command -ComputerName" est validé sur le terrain
/// pour un compte LOCAL admin vers un poste en groupe de travail.
///
/// Chaque commande est un script complet et indépendant : un powershell.exe par
/// appel. Les identifiants passent par variables d'environnement du processus
/// enfant (jamais sur la ligne de commande, donc invisibles).
///
/// Windows uniquement à l'exécution. Copié d'agPC pour rester indépendant.
/// </summary>
public sealed class WinRmSession : IRemoteSession
{
    private string? _host;
    private string? _user;
    private string? _password;
    private bool _connected;

    public bool IsConnected => _connected;

    private const string Launcher = @"
[Console]::OutputEncoding=[System.Text.Encoding]::UTF8
$ErrorActionPreference='Stop'
try {
  $sec=ConvertTo-SecureString $env:AG_WINRM_PW -AsPlainText -Force
  $cred=New-Object System.Management.Automation.PSCredential($env:AG_WINRM_USER,$sec)
  $rs=[System.Text.Encoding]::UTF8.GetString([Convert]::FromBase64String($env:AG_WINRM_SCRIPT))
  $sb=[ScriptBlock]::Create($rs)
  $res=Invoke-Command -ComputerName $env:AG_WINRM_HOST -Credential $cred -ScriptBlock $sb -ErrorAction Stop
  [Console]::Out.Write(($res -join [Environment]::NewLine))
} catch {
  [Console]::Error.Write($_.Exception.Message)
  exit 1
}";

    public async Task ConnectAsync(string host, string user, string password, CancellationToken ct = default)
    {
        await DisconnectAsync();
        _host = host;
        _user = user;
        _password = password;

        var probe = await RunPowerShellAsync("$env:COMPUTERNAME", ct).ConfigureAwait(false);
        _connected = !string.IsNullOrWhiteSpace(probe);
        if (!_connected)
            throw new InvalidOperationException("Connexion établie mais réponse vide du poste distant.");
    }

    public Task DisconnectAsync()
    {
        _connected = false;
        _host = _user = _password = null;
        return Task.CompletedTask;
    }

    public async Task<string> InvokeAsync(string script, CancellationToken ct = default)
    {
        if (!_connected)
            throw new InvalidOperationException("Aucune session active. Connecte-toi d'abord.");
        return await RunPowerShellAsync(script, ct).ConfigureAwait(false);
    }

    private async Task<string> RunPowerShellAsync(string remoteScript, CancellationToken ct)
    {
        if (_host is null || _user is null || _password is null)
            throw new InvalidOperationException("Identifiants de connexion manquants.");

        var encodedLauncher = Convert.ToBase64String(Encoding.Unicode.GetBytes(Launcher));
        var encodedScript = Convert.ToBase64String(Encoding.UTF8.GetBytes(remoteScript ?? string.Empty));

        var psi = new ProcessStartInfo
        {
            FileName = "powershell.exe",
            UseShellExecute = false,
            CreateNoWindow = true,
            RedirectStandardOutput = true,
            RedirectStandardError = true,
            StandardOutputEncoding = Encoding.UTF8,
            StandardErrorEncoding = Encoding.UTF8,
        };
        psi.ArgumentList.Add("-NoProfile");
        psi.ArgumentList.Add("-NonInteractive");
        psi.ArgumentList.Add("-ExecutionPolicy");
        psi.ArgumentList.Add("Bypass");
        psi.ArgumentList.Add("-EncodedCommand");
        psi.ArgumentList.Add(encodedLauncher);

        psi.Environment["AG_WINRM_HOST"] = _host;
        psi.Environment["AG_WINRM_USER"] = _user;
        psi.Environment["AG_WINRM_PW"] = _password;
        psi.Environment["AG_WINRM_SCRIPT"] = encodedScript;

        using var proc = new Process { StartInfo = psi };

        // Anti-blocage : 6 min par défaut. Pour une opération longue (sfc, DISM,
        // chkdsk), l'appelant fournit un token avec un délai plus grand.
        using var timeoutCts = CancellationTokenSource.CreateLinkedTokenSource(ct);
        if (ct == default) timeoutCts.CancelAfter(TimeSpan.FromMinutes(6));
        var token = timeoutCts.Token;

        proc.Start();
        var stdoutTask = proc.StandardOutput.ReadToEndAsync();
        var stderrTask = proc.StandardError.ReadToEndAsync();

        try
        {
            await proc.WaitForExitAsync(token).ConfigureAwait(false);
        }
        catch (OperationCanceledException)
        {
            try { if (!proc.HasExited) proc.Kill(entireProcessTree: true); } catch { /* ignore */ }
            throw new InvalidOperationException("Délai dépassé pour la commande distante.");
        }

        var stdout = await stdoutTask.ConfigureAwait(false);
        var stderr = await stderrTask.ConfigureAwait(false);

        if (proc.ExitCode != 0)
        {
            var msg = !string.IsNullOrWhiteSpace(stderr) ? stderr.Trim()
                    : !string.IsNullOrWhiteSpace(stdout) ? stdout.Trim()
                    : "Erreur de connexion WinRM.";
            throw new InvalidOperationException(msg);
        }

        return stdout;
    }

    public void Dispose() => DisconnectAsync().GetAwaiter().GetResult();
}
