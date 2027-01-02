using System.IO;
using System.Security.Cryptography;
using System.Text;
using System.Text.Json;
using AgDepannage.Models;

namespace AgDepannage.Services;

/// <summary>
/// Carnet des postes clients. Sauvegarde dans
/// %APPDATA%\AllianceGroupe\AG-Depannage\connexions.json (séparé d'agPC).
/// Le mot de passe est chiffré DPAPI (portée utilisateur) : jamais en clair.
/// </summary>
public static class ConnexionStore
{
    private static string Dir =>
        Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.ApplicationData),
                     "AllianceGroupe", "AG-Depannage");

    private static string FilePath => Path.Combine(Dir, "connexions.json");

    /// <summary>Racine des dossiers client de CET outil (séparée d'agPC).</summary>
    public static string ClientsRoot => @"C:\AG-Depannage-Clients";

    public static List<ConnexionProfil> Load()
    {
        try
        {
            if (!File.Exists(FilePath)) return new();
            var json = File.ReadAllText(FilePath);
            return JsonSerializer.Deserialize<List<ConnexionProfil>>(json) ?? new();
        }
        catch { return new(); }
    }

    public static void Save(IEnumerable<ConnexionProfil> list)
    {
        try
        {
            Directory.CreateDirectory(Dir);
            var json = JsonSerializer.Serialize(list, new JsonSerializerOptions { WriteIndented = true });
            File.WriteAllText(FilePath, json);
        }
        catch { /* best effort */ }
    }

    public static string Protect(string plain)
    {
        if (string.IsNullOrEmpty(plain)) return "";
        try
        {
            var enc = ProtectedData.Protect(Encoding.UTF8.GetBytes(plain), null, DataProtectionScope.CurrentUser);
            return Convert.ToBase64String(enc);
        }
        catch { return ""; }
    }

    public static string Unprotect(string b64)
    {
        if (string.IsNullOrEmpty(b64)) return "";
        try
        {
            var dec = ProtectedData.Unprotect(Convert.FromBase64String(b64), null, DataProtectionScope.CurrentUser);
            return Encoding.UTF8.GetString(dec);
        }
        catch { return ""; }
    }
}
