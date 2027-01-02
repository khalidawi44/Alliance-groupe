# AG-Dépannage

Outil de **dépannage technique à distance** des PC clients (Windows), séparé d'agPC.
Se connecte au poste client par **WinRM** (même principe qu'agPC : une IP + un compte
Windows admin + mot de passe), puis lance des réparations guidées.

- **Indépendant** : build et données à part, ne touche pas agPC.
- **Données client** : `C:\AG-Depannage-Clients\<client>\` (rapports d'intervention).
- **Carnet** : postes mémorisés dans `%APPDATA%\AllianceGroupe\AG-Depannage\connexions.json`
  (mot de passe chiffré DPAPI, jamais en clair).

## Contenu (par lots)
- **Lot 1 — Réparations Windows** : fichiers système (sfc + DISM), vérif disque (chkdsk),
  réseau (flushdns/renew/winsock), nettoyage (temp/corbeille/cache MAJ), services en échec,
  Windows Update.
- **Lot 2 — PC qui rame / figé** : programmes qui ne répondent pas (liste + fermer),
  fermer un programme par nom, relancer le bureau (explorer), démarrage, top consommateurs,
  espace disque.
- Lots 3 (rançongiciel, défensif), 4 (carte à puce / RFID / Bluetooth), 5 (prévention) : à venir.

## Build
```
dotnet build outils/ag-depannage/AgDepannage/AgDepannage.csproj -c Release -o C:\AG-Outils\ag-depannage
```

## Limite honnête
Si le PC **ne démarre plus** ou a **perdu le réseau / WinRM**, l'outil ne peut pas
l'atteindre : il faut une clé USB de secours (WinPE) ou une intervention sur place.
Les opérations longues (sfc, DISM, chkdsk) peuvent durer 10 à 30 min : l'outil attend
jusqu'à 40 min et affiche l'avancement dans le journal.
