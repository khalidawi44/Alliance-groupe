using System.Text.Json.Serialization;

namespace AgDepannage.Models;

public enum LogLevel { Ok, Error, Warn, Info }

public sealed class LogEntry
{
    public DateTime At { get; init; } = DateTime.Now;
    public LogLevel Level { get; init; } = LogLevel.Info;
    public string Message { get; init; } = "";

    public string Line => $"[{At:HH:mm:ss}] {Message}";
    public override string ToString() => Line;
}

/// <summary>
/// Un poste client enregistré (carnet). Le mot de passe est stocké CHIFFRÉ (DPAPI,
/// lié à la session Windows du prestataire) : jamais en clair sur le disque.
/// </summary>
public sealed class ConnexionProfil
{
    public string Nom { get; set; } = "";
    public string Host { get; set; } = "";
    public string User { get; set; } = "";

    /// <summary>Mot de passe chiffré DPAPI (base64). Jamais en clair.</summary>
    public string PwdChiffre { get; set; } = "";

    [JsonIgnore]
    public string Libelle =>
        string.IsNullOrWhiteSpace(Nom) || Nom == Host
            ? $"{Host} ({User})"
            : $"{Nom} / {Host} ({User})";
}
