# Outils bureau Alliance Groupe

Chaque outil est **indépendant** : son propre dossier, son propre build, ses propres
données client. Modifier un outil ne casse pas les autres.

| Outil | Dossier | Rôle | Données client (sur le PC) |
|-------|---------|------|-----------------------------|
| **agPC** (Audit / contrôle) | `pentest-bridge/ag-pc-desktop/` | Audit sécurité, cartographie NIS2, contrôle en direct, fichiers client | `C:\AG-Clients\<client>\` |
| **AG-Dépannage** | `outils/ag-depannage/` | Dépannage technique à distance (Windows qui plante, rame, périphériques, rançongiciel) | `C:\AG-Depannage-Clients\<client>\` |

> Règle : **un outil = un dossier = ses clients**. On ne mélange pas le code ni les
> données d'un outil à l'autre. agPC n'est jamais modifié par un chantier d'un autre outil.

## Projets à venir (notés, pas encore commencés)
- **Version mobile (PWA)** d'un viewer : voir `HANDOFF.md` (racine du dépôt).
