using System.Text;
using AgDepannage.Models;
using AgDepannage.Services;
using AgDepannage.ViewModels;
using Xunit;

namespace AgDepannage.Tests;

/// <summary>Session enregistreuse : mémorise chaque script envoyé, ne touche aucun réseau.</summary>
public sealed class RecordingSession : IRemoteSession
{
    public List<string> Scripts { get; } = new();
    public string? Last => Scripts.Count > 0 ? Scripts[^1] : null;
    public string NextResult { get; set; } = "";
    public bool IsConnected { get; set; }

    public Task ConnectAsync(string host, string user, string password, CancellationToken ct = default)
    { IsConnected = true; return Task.CompletedTask; }
    public Task DisconnectAsync() { IsConnected = false; return Task.CompletedTask; }
    public Task<string> InvokeAsync(string script, CancellationToken ct = default)
    { Scripts.Add(script); return Task.FromResult(NextResult); }
    public void Dispose() { }
}

public class MainViewModelTests
{
    private static (MainViewModel vm, RecordingSession s) Make(bool connected = true)
    {
        var s = new RecordingSession { IsConnected = connected };
        var vm = new MainViewModel(s) { Host = "PC-TEST", User = "marie", Password = "x", ClientNom = "PC-TEST" };
        return (vm, s);
    }

    [Fact]
    public async Task Connexion_ouvre_la_session_et_demande_les_infos_hote()
    {
        var (vm, s) = Make(connected: false);
        await vm.ConnectCommand.ExecuteAsync(null);
        Assert.True(vm.IsConnected);
        Assert.Equal("🟢 Connecté", vm.ConnectionLabel);
        Assert.Contains(RepairCommands.HostInfo, s.Scripts);
    }

    [Theory]
    [InlineData("sysfiles", RepairCommands.RepairSystemFiles)]
    [InlineData("chkdsk", RepairCommands.CheckDisk)]
    [InlineData("network", RepairCommands.RepairNetwork)]
    [InlineData("clean", RepairCommands.CleanDisk)]
    [InlineData("failed", RepairCommands.FailedServices)]
    [InlineData("wu", RepairCommands.WindowsUpdate)]
    [InlineData("notresp", RepairCommands.NotRespondingList)]
    [InlineData("startup", RepairCommands.ListStartup)]
    [InlineData("top", RepairCommands.TopConsumers)]
    [InlineData("disk", RepairCommands.DiskSpace)]
    public async Task Chaque_bouton_envoie_exactement_sa_commande(string key, string attendu)
    {
        var (vm, s) = Make();
        await Dispatch(vm, key);
        Assert.Equal(attendu, s.Last);
    }

    private static Task Dispatch(MainViewModel vm, string key) => key switch
    {
        "sysfiles" => vm.RepairSystemFilesCommand.ExecuteAsync(null),
        "chkdsk" => vm.CheckDiskCommand.ExecuteAsync(null),
        "network" => vm.RepairNetworkCommand.ExecuteAsync(null),
        "clean" => vm.CleanDiskCommand.ExecuteAsync(null),
        "failed" => vm.FailedServicesCommand.ExecuteAsync(null),
        "wu" => vm.WindowsUpdateCommand.ExecuteAsync(null),
        "notresp" => vm.NotRespondingListCommand.ExecuteAsync(null),
        "startup" => vm.ListStartupCommand.ExecuteAsync(null),
        "top" => vm.TopConsumersCommand.ExecuteAsync(null),
        "disk" => vm.DiskSpaceCommand.ExecuteAsync(null),
        _ => throw new ArgumentOutOfRangeException(nameof(key), key, "clé inconnue"),
    };

    [Fact]
    public async Task Fermer_programmes_bloques_sans_confirmation_n_envoie_rien()
    {
        var (vm, s) = Make();
        vm.ConfirmHandler = _ => false;
        await vm.KillNotRespondingCommand.ExecuteAsync(null);
        Assert.DoesNotContain(RepairCommands.KillNotResponding, s.Scripts);
    }

    [Fact]
    public async Task Fermer_programmes_bloques_avec_confirmation_envoie_la_commande()
    {
        var (vm, s) = Make();
        vm.ConfirmHandler = _ => true;
        await vm.KillNotRespondingCommand.ExecuteAsync(null);
        Assert.Contains(RepairCommands.KillNotResponding, s.Scripts);
    }

    [Fact]
    public async Task Relancer_bureau_sans_confirmation_n_envoie_rien()
    {
        var (vm, s) = Make();
        vm.ConfirmHandler = _ => false;
        await vm.RestartExplorerCommand.ExecuteAsync(null);
        Assert.DoesNotContain(RepairCommands.RestartExplorer, s.Scripts);
    }

    [Fact]
    public async Task Relancer_service_vide_n_envoie_rien()
    {
        var (vm, s) = Make();
        vm.ServiceName = "";
        await vm.RestartServiceCommand.ExecuteAsync(null);
        Assert.Empty(s.Scripts);
    }

    [Fact]
    public async Task Relancer_service_envoie_le_nom_encode()
    {
        var (vm, s) = Make();
        vm.ServiceName = "Spooler";
        await vm.RestartServiceCommand.ExecuteAsync(null);
        var b64 = Convert.ToBase64String(Encoding.UTF8.GetBytes("Spooler"));
        Assert.Contains(b64, s.Last);
    }

    [Fact]
    public async Task Fermer_par_nom_demande_confirmation_puis_envoie_le_nom_encode()
    {
        var (vm, s) = Make();
        vm.ConfirmHandler = _ => true;
        vm.ProcessName = "chrome";
        await vm.KillByNameCommand.ExecuteAsync(null);
        var b64 = Convert.ToBase64String(Encoding.UTF8.GetBytes("chrome"));
        Assert.Contains(b64, s.Last);
    }

    [Fact]
    public async Task Action_hors_connexion_ne_lance_rien()
    {
        var (vm, s) = Make(connected: false);
        await vm.DiskSpaceCommand.ExecuteAsync(null);
        Assert.Empty(s.Scripts);
        Assert.Contains(vm.Log, l => l.Level == LogLevel.Warn);
    }

    [Fact]
    public void Reseau_ne_coupe_jamais_la_connexion()
    {
        // Sûreté : la réparation réseau ne doit JAMAIS faire release/renew (couperait WinRM).
        Assert.DoesNotContain("release", RepairCommands.RepairNetwork);
        Assert.DoesNotContain("renew", RepairCommands.RepairNetwork);
        Assert.Contains("flushdns", RepairCommands.RepairNetwork);
    }
}
