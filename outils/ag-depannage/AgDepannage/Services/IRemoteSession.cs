namespace AgDepannage.Services;

/// <summary>
/// Abstraction d'une session distante WinRM. Permet de mocker pour les tests :
/// on vérifie que chaque bouton envoie exactement la bonne commande.
/// </summary>
public interface IRemoteSession : IDisposable
{
    bool IsConnected { get; }

    Task ConnectAsync(string host, string user, string password, CancellationToken ct = default);
    Task DisconnectAsync();
    Task<string> InvokeAsync(string script, CancellationToken ct = default);
}
