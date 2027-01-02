using System.Collections.ObjectModel;
using System.IO;
using CommunityToolkit.Mvvm.ComponentModel;
using CommunityToolkit.Mvvm.Input;
using AgDepannage.Models;
using AgDepannage.Services;

namespace AgDepannage.ViewModels;

public partial class MainViewModel : ObservableObject
{
    public const string AppVersion = "1.0.0";

    private readonly IRemoteSession _session;

    public MainViewModel(IRemoteSession? session = null)
    {
        _session = session ?? new WinRmSession();
        IsConnected = _session.IsConnected;
        foreach (var c in ConnexionStore.Load()) SavedConnexions.Add(c);
    }

    // ── Confirmation (branchée par la fenêtre ; vrai = oui) ─────
    public Func<string, bool>? ConfirmHandler { get; set; }

    // ── Journal ────────────────────────────────────────────────
    public ObservableCollection<LogEntry> Log { get; } = new();
    public void AddLog(LogLevel level, string message) => Log.Add(new LogEntry { Level = level, Message = message });
    [RelayCommand] private void ClearLog() => Log.Clear();
    public string DumpLog() => string.Join(Environment.NewLine, Log.Select(l => l.Line));

    // ── Connexion ──────────────────────────────────────────────
    [ObservableProperty] private string _host = "";
    [ObservableProperty] private string _user = "";
    [ObservableProperty] private string _password = "";
    [ObservableProperty] private string _clientNom = "";

    [ObservableProperty] private bool _isConnected;
    partial void OnIsConnectedChanged(bool value) => OnPropertyChanged(nameof(ConnectionLabel));
    public string ConnectionLabel => IsConnected ? "🟢 Connecté" : "🔴 Déconnecté";

    public string AppVersionLabel => $"v{AppVersion}";

    public ObservableCollection<ConnexionProfil> SavedConnexions { get; } = new();

    [ObservableProperty] private ConnexionProfil? _selectedConnexion;
    partial void OnSelectedConnexionChanged(ConnexionProfil? value)
    {
        if (value is null) return;
        Host = value.Host;
        User = value.User;
        Password = ConnexionStore.Unprotect(value.PwdChiffre);
        if (!string.IsNullOrWhiteSpace(value.Nom)) ClientNom = value.Nom;
    }

    [RelayCommand]
    private async Task ConnectAsync()
    {
        if (string.IsNullOrWhiteSpace(Host) || string.IsNullOrWhiteSpace(User))
        {
            AddLog(LogLevel.Warn, "Renseigne l'adresse du poste et l'utilisateur.");
            return;
        }
        try
        {
            AddLog(LogLevel.Info, $"Connexion à {Host} (WinRM)…");
            await _session.ConnectAsync(Host, User, Password);
            IsConnected = _session.IsConnected;
            AddLog(IsConnected ? LogLevel.Ok : LogLevel.Error,
                   IsConnected ? $"Connecté à {Host}." : "Connexion non établie.");
            if (IsConnected)
            {
                SaveCurrentProfile();
                var info = await _session.InvokeAsync(RepairCommands.HostInfo);
                if (!string.IsNullOrWhiteSpace(info)) AddLog(LogLevel.Info, info.Trim());
            }
        }
        catch (Exception ex)
        {
            IsConnected = false;
            AddLog(LogLevel.Error, "Échec connexion : " + ex.Message);
        }
    }

    [RelayCommand]
    private async Task DisconnectAsync()
    {
        await _session.DisconnectAsync();
        IsConnected = false;
        AddLog(LogLevel.Info, "Session fermée.");
    }

    [RelayCommand]
    private void SaveConnexion() { SaveCurrentProfile(); AddLog(LogLevel.Ok, "Poste enregistré dans le carnet."); }

    private void SaveCurrentProfile()
    {
        if (string.IsNullOrWhiteSpace(Host)) return;
        var nom = string.IsNullOrWhiteSpace(ClientNom) ? Host : ClientNom;
        var existing = SavedConnexions.FirstOrDefault(c => c.Host == Host && c.User == User);
        if (existing is null)
        {
            existing = new ConnexionProfil { Host = Host, User = User, Nom = nom };
            SavedConnexions.Add(existing);
        }
        existing.Nom = nom;
        existing.User = User;
        existing.PwdChiffre = ConnexionStore.Protect(Password);
        ConnexionStore.Save(SavedConnexions);
    }

    [RelayCommand]
    private void DeleteConnexion()
    {
        if (SelectedConnexion is null) return;
        SavedConnexions.Remove(SelectedConnexion);
        ConnexionStore.Save(SavedConnexions);
        SelectedConnexion = null;
        AddLog(LogLevel.Info, "Poste retiré du carnet.");
    }

    // ── Exécution ──────────────────────────────────────────────
    private async Task Run(string label, string script, bool longOp = false)
    {
        if (!_session.IsConnected) { AddLog(LogLevel.Warn, $"{label} : connecte-toi d'abord à un poste."); return; }
        AddLog(LogLevel.Info, longOp ? $"{label} en cours… (opération longue, patiente)" : $"{label} en cours…");
        string res;
        try
        {
            if (longOp)
            {
                using var cts = new System.Threading.CancellationTokenSource(TimeSpan.FromMinutes(40));
                res = await _session.InvokeAsync(script, cts.Token);
            }
            else
            {
                res = await _session.InvokeAsync(script);
            }
        }
        catch (Exception ex) { AddLog(LogLevel.Error, $"{label} : {ex.Message}"); return; }

        var txt = (res ?? "").Trim();
        var isErr = txt.StartsWith("ERR", StringComparison.OrdinalIgnoreCase);
        AddLog(isErr ? LogLevel.Error : LogLevel.Ok, txt.Length > 0 ? $"{label} :\n{txt}" : $"{label} : terminé.");
        if (!isErr) SaveReport(label, txt);
    }

    private void SaveReport(string label, string txt)
    {
        try
        {
            var client = string.IsNullOrWhiteSpace(ClientNom) ? (string.IsNullOrWhiteSpace(Host) ? "divers" : Host) : ClientNom;
            var safe = string.Join("-", client.Split(Path.GetInvalidFileNameChars()));
            var dir = Path.Combine(ConnexionStore.ClientsRoot, safe);
            Directory.CreateDirectory(dir);
            var file = Path.Combine(dir, $"intervention-{DateTime.Now:yyyyMMdd}.txt");
            var block = $"[{DateTime.Now:HH:mm:ss}] {label}{Environment.NewLine}{txt}{Environment.NewLine}{new string('-', 60)}{Environment.NewLine}";
            File.AppendAllText(file, block);
        }
        catch { /* best effort */ }
    }

    // ── LOT 1 : réparations Windows ────────────────────────────
    [RelayCommand] private Task RepairSystemFiles() => Run("Réparer Windows (DISM + SFC)", RepairCommands.RepairSystemFiles, longOp: true);
    [RelayCommand] private Task CheckDisk() => Run("Vérifier le disque (chkdsk)", RepairCommands.CheckDisk, longOp: true);
    [RelayCommand] private Task RepairNetwork() => Run("Réparer le réseau", RepairCommands.RepairNetwork);
    [RelayCommand] private Task CleanDisk() => Run("Nettoyer (temp + corbeille + cache MAJ)", RepairCommands.CleanDisk);
    [RelayCommand] private Task FailedServices() => Run("Services en échec", RepairCommands.FailedServices);
    [RelayCommand] private Task WindowsUpdate() => Run("Windows Update", RepairCommands.WindowsUpdate);

    [ObservableProperty] private string _serviceName = "";
    [RelayCommand]
    private Task RestartService()
    {
        if (string.IsNullOrWhiteSpace(ServiceName)) { AddLog(LogLevel.Warn, "Tape le nom du service à relancer."); return Task.CompletedTask; }
        return Run($"Relancer le service {ServiceName}", RepairCommands.RestartService(ServiceName));
    }

    // ── LOT 2 : PC qui rame / figé ─────────────────────────────
    [RelayCommand] private Task NotRespondingList() => Run("Programmes qui ne répondent pas", RepairCommands.NotRespondingList);

    [RelayCommand]
    private Task KillNotResponding()
    {
        if (ConfirmHandler?.Invoke("Fermer de force TOUS les programmes qui ne répondent pas ? Le client peut perdre ce qui n'est pas enregistré.") != true) return Task.CompletedTask;
        return Run("Fermer les programmes bloqués", RepairCommands.KillNotResponding);
    }

    [ObservableProperty] private string _processName = "";
    [RelayCommand]
    private Task KillByName()
    {
        if (string.IsNullOrWhiteSpace(ProcessName)) { AddLog(LogLevel.Warn, "Tape le nom du programme à fermer (ex : chrome)."); return Task.CompletedTask; }
        if (ConfirmHandler?.Invoke($"Fermer de force « {ProcessName} » chez le client ?") != true) return Task.CompletedTask;
        return Run($"Fermer {ProcessName}", RepairCommands.KillByName(ProcessName));
    }

    [RelayCommand]
    private Task RestartExplorer()
    {
        if (ConfirmHandler?.Invoke("Relancer le bureau du client (explorer) ? Son écran va clignoter un instant.") != true) return Task.CompletedTask;
        return Run("Relancer le bureau (explorer)", RepairCommands.RestartExplorer);
    }

    [RelayCommand] private Task ListStartup() => Run("Programmes au démarrage", RepairCommands.ListStartup);
    [RelayCommand] private Task TopConsumers() => Run("Top consommateurs (CPU/RAM)", RepairCommands.TopConsumers);
    [RelayCommand] private Task DiskSpace() => Run("Espace disque", RepairCommands.DiskSpace);

    [RelayCommand]
    private void OpenClientFolder()
    {
        try
        {
            var client = string.IsNullOrWhiteSpace(ClientNom) ? (string.IsNullOrWhiteSpace(Host) ? "divers" : Host) : ClientNom;
            var safe = string.Join("-", client.Split(Path.GetInvalidFileNameChars()));
            var dir = Path.Combine(ConnexionStore.ClientsRoot, safe);
            Directory.CreateDirectory(dir);
            System.Diagnostics.Process.Start(new System.Diagnostics.ProcessStartInfo("explorer.exe", $"\"{dir}\"") { UseShellExecute = true });
        }
        catch (Exception ex) { AddLog(LogLevel.Error, "Ouverture du dossier échouée : " + ex.Message); }
    }
}
