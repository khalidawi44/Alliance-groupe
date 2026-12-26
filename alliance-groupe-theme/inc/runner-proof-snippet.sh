#!/usr/bin/env bash
# ============================================================================
# PREUVE D'ACCES DEONTOLOGIQUE — bloc a coller dans ~/pentest-local/ag-runner.sh
#
# Construit le champ "proof" (JSON) envoye a /pentest-report A PARTIR des
# constats du scan, SANS jamais telecharger ni extraire de donnee reelle :
#   - marqueur serveur/CMS lu dans les en-tetes HTTP (non intrusif) ;
#   - fichiers sensibles ATTEIGNABLES verifies en HEAD (code + taille, contenu
#     jamais telecharge).
# Le site re-masque de toute facon toute PII par securite (ag_pt_mask_pii).
#
# Dependances : curl, jq (sudo apt install -y jq).
# ============================================================================

# ---------------------------------------------------------------------------
# 1) A RELIER aux variables DEJA presentes dans ton ag-runner.sh.
#    (Si un nom differe chez toi, remplace la valeur de droite par ta variable.)
# ---------------------------------------------------------------------------
AG_API='https://alliancegroupe-inc.com/wp-json/ag/v1'   # endpoint du site
AG_TOKEN="${AG_TOKEN:?jeton manquant}"                   # jeton secret du runner
AG_JOB_ID="${job_id:?id de job manquant}"                # id recu via /pentest-next
AG_TARGET="${target:?cible manquante}"                   # URL cible du job
AG_SYNTHESE_FILE="${SYNTHESE_FILE:-SYNTHESE.md}"         # fichier synthese

# ---------------------------------------------------------------------------
# 2) Fonction : fabrique le JSON de preuve (aucune donnee lue ni telechargee).
# ---------------------------------------------------------------------------
ag_build_proof() {
	local target="$1"
	local base="${target%/}"
	local host; host="$(printf '%s' "$target" | sed -E 's#^https?://##; s#/.*$##')"
	local items='[]'

	_ag_add() { # $1 finding  $2 kind  $3 evidence  $4 count(optionnel)
		local obj
		if [ -n "$4" ]; then
			obj="$(jq -n --arg f "$1" --arg k "$2" --arg e "$3" --argjson c "$4" \
				'{finding:$f,kind:$k,evidence:$e,count:$c}')"
		else
			obj="$(jq -n --arg f "$1" --arg k "$2" --arg e "$3" \
				'{finding:$f,kind:$k,evidence:$e}')"
		fi
		items="$(printf '%s' "$items" | jq --argjson o "$obj" '. + [$o]')"
	}

	# a) Marqueur serveur/CMS : en-tetes seulement (non intrusif).
	local hdr srv pby marker
	hdr="$(curl -sS -I -m 15 "$base/" 2>/dev/null)"
	srv="$(printf '%s' "$hdr" | awk -F': ' 'tolower($1)=="server"{print $2}' | tr -d '\r')"
	pby="$(printf '%s' "$hdr" | awk -F': ' 'tolower($1)=="x-powered-by"{print $2}' | tr -d '\r')"
	marker="hote $host"
	[ -n "$srv" ] && marker="$marker | Server: $srv"
	[ -n "$pby" ] && marker="$marker | X-Powered-By: $pby"
	_ag_add "" "marker" "$marker" ""

	# b) Fichiers sensibles ATTEIGNABLES : on teste la joignabilite (HEAD).
	#    On NE telecharge PAS le corps : code HTTP + Content-Length suffisent.
	local p code len
	for p in "wp-config.php.bak" "wp-config.php~" ".env" ".git/config" \
			 "backup.sql" "backup.zip" "dump.sql" "database.sql" "db.sql"; do
		code="$(curl -sS -I -m 15 -o /dev/null -w '%{http_code}' "$base/$p" 2>/dev/null)"
		if [ "$code" = "200" ]; then
			len="$(curl -sS -I -m 15 "$base/$p" 2>/dev/null \
				| awk -F': ' 'tolower($1)=="content-length"{print $2}' | tr -d '\r')"
			_ag_add "Sauvegarde / fichier confidentiel exposé" "file" \
				"$base/$p accessible (HTTP 200${len:+, $len octets}) — contenu NON téléchargé" ""
		fi
	done

	# c) (OPTIONNEL, A LA MAIN) Comptage neutre sur faille confirmee, SOUS MANDAT.
	#    Regle : UNIQUEMENT un COUNT(*) ou un SELECT @@version. JAMAIS un dump,
	#    jamais la lecture d'une ligne client. Remplir la valeur toi-meme a partir
	#    d'une requete benigne que TU lances, puis decommenter :
	# _ag_add "Injection SQL" "count" "SELECT COUNT(*) FROM wp_users" "4812"
	# _ag_add "Injection SQL" "marker" "SELECT @@version -> MySQL 8.0.36" ""

	printf '%s' "$items"
}

# ---------------------------------------------------------------------------
# 3) Envoi du rapport AVEC la preuve. Si ton runner POSTe deja vers
#    /pentest-report, il te suffit d'AJOUTER la ligne --data-urlencode "proof=...".
# ---------------------------------------------------------------------------
AG_PROOF_JSON="$(ag_build_proof "$AG_TARGET")"

curl -sS -X POST "$AG_API/pentest-report" \
	-H "X-AG-Token: $AG_TOKEN" \
	--data-urlencode "id=$AG_JOB_ID" \
	--data-urlencode "status=done" \
	--data-urlencode "summary=$(cat "$AG_SYNTHESE_FILE")" \
	--data-urlencode "proof=$AG_PROOF_JSON"
