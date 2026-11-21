# `scripts/` — utilitaires hors application

Ces scripts se lancent **depuis `backend/`**, avec le PHP du serveur :

```bash
cd backend
php scripts/<script>.php [options]
```

| Script | Rôle | Touche la base ? |
|---|---|---|
| `adapter-dump-nouveau-systeme.php` | Installe une sauvegarde `.sql` d'ancienne version dans une base neuve **à jour** | Oui, mais **dans une base neuve** (la base actuelle n'est jamais modifiée) |
| `clone-demandes-demo.php` | Crée les 2 demandes de démonstration (984/26, 819/26) — voir `README-clone-demandes-demo.md` | Oui (INSERT des clones + renumérotation des clones) |
| `set-date-demandes.php` | Déplace la date d'une plage de demandes **et toutes les dates liées** (interventions, validations, historique) pour que les documents restent cohérents | Oui (mise à jour) |
| `start-server.bat` / `start-workers.bat` | Lancement du serveur LAN et des workers (fenêtres CMD séparées) | Non |

---

## `adapter-dump-nouveau-systeme.php` — reprendre une sauvegarde d'ancienne version

**Problème résolu** : un `dump.sql` produit par une version antérieure de l'application
(export « AMH backup », repli PDO ou `mysqldump`) ne contient ni les tables ni les
colonnes ajoutées depuis. Importé tel quel, le code actuel tombe en erreur
(`Unknown column …`, table manquante pour les notifications, les essais L/W/K, etc.).

**Ce que fait le script** :

| Étape | Détail |
|---|---|
| 1. Analyse | lit le dump (tables, migrations déjà enregistrées, nombre de demandes) — sans rien modifier |
| 2. Comparaison | liste les migrations présentes dans `database/migrations` mais absentes du dump |
| 3. Import | recrée une base neuve et y injecte le dump **fidèlement** (aucune valeur réécrite ni corrigée) |
| 4. Migrations | joue les migrations manquantes → le schéma devient identique à celui du code actuel |
| 5. Adaptations | purge le cache applicatif (clés PDF de l'ancienne version) et les files d'attente ; réaligne les compteurs de numéros **à la hausse uniquement** ; calcule le hash d'intégrité des IP importées dans la whitelist |
| 6. Contrôle | volumétrie des tables principales, prochains numéros, anomalies détectées |

### Utilisation

Le **fichier de sauvegarde de l'ancien système est le paramètre du script** : un
dump `.sql` (export « AMH backup », repli PDO ou `mysqldump`) **ou directement
l'archive `.zip`** de sauvegarde (le script en extrait `database/dump.sql`).

```bash
cd backend

# 1) Simulation : diagnostic seul, rien n'est écrit (utilise database/dump.sql)
php scripts/adapter-dump-nouveau-systeme.php database/dump.sql --dry-run

# 2) Adaptation réelle — le fichier de sauvegarde en paramètre
php scripts/adapter-dump-nouveau-systeme.php /chemin/vers/dump.sql
php scripts/adapter-dump-nouveau-systeme.php /chemin/vers/amh-backup-2026-10-22_201714.zip

# 3) Nom de base imposé
php scripts/adapter-dump-nouveau-systeme.php /chemin/vers/dump.sql --base=amh_controle_v3

# 4) Basculer l'application sur cette base (met à jour backend/.env + vide les caches)
php scripts/adapter-dump-nouveau-systeme.php /chemin/vers/amh-backup.zip --base=amh_controle_v3 --ecrire-env
```

Sans paramètre, le script utilise `backend/database/dump.sql` (puis `dump.sql`
à la racine du projet en repli). Les chemins absolus, relatifs et contenant des
espaces sont acceptés.

### Options

| Option | Effet |
|---|---|
| `<fichier.sql>` / `<archive.zip>` | **fichier de sauvegarde de l'ancien système** (sans quoi : `backend/database/dump.sql`) |
| `--base=nom` | base cible (défaut **`amh_controle_v2.0`**) — doit être vide, sauf `--force` |
| `--host=` `--port=` `--user=` `--password=` | connexion MySQL (défaut : celle de l'application) |
| `--force` | recrée la base cible si elle existe déjà (**destructif pour cette base**) |
| `--sans-migration` | import seulement, schéma non mis à niveau |
| `--sans-adaptation` | import + migrations, sans purge ni resynchronisation |
| `--ecrire-env` | met à jour `backend/.env` et vide les caches (sauvegarde `.env.avant-adaptation-<date>`) |
| `--ecrire-secrets` | met à jour le **fichier de secrets hors projet** (sauvegarde préalable) |
| `--dry-run` | diagnostic uniquement |
| `--aide` | affiche l'aide |

> Sauvegarde **SQLite** : une archive ne contenant qu'un `database.sqlite` est
> refusée avec la marche à suivre (copier le fichier puis `php artisan migrate`) —
> il n'y a rien à convertir, SQLite n'a pas besoin de l'adaptation de schéma.

### ⚠️ Deux sources de configuration, pas une

`config/database.php` lit d'abord un **fichier de secrets situé hors du projet**
(`DB_SECRETS_PATH`, par défaut `C:\vlc\data\.database-secrets.php` sous Windows,
`/etc/amh-secrets/.database-secrets.php` sous Linux). **Il est prioritaire sur
`backend/.env`** : modifier le `.env` seul ne suffit donc pas à basculer
l'application.

Le script détecte ce cas :

- `--dry-run` affiche un avertissement si le fichier de secrets désigne une autre base ;
- une exécution réelle **refuse de continuer** et propose `--ecrire-secrets`
  (ou `--base=<nom réellement configuré>`) — pour ne pas laisser une base adaptée
  que l'application n'utiliserait jamais.

```bash
# Bascule complète (fichier de secrets + .env + caches vidés)
php scripts/adapter-dump-nouveau-systeme.php sauvegarde.zip --ecrire-secrets --ecrire-env
```

> Sur un dossier verrouillé (ex. `C:\vlc\data`), l'écriture du fichier de secrets
> peut être refusée : le script le signale, termine proprement, et indique la ligne
> à corriger à la main. Il ne plante jamais en cours d'adaptation.

### Garanties

- **La base courante n'est jamais touchée** : l'import se fait dans une base neuve.
  Le script refuse d'écraser une base existante sans `--force`, et avertit si le nom
  choisi est celui que l'application utilise déjà.
- **Aucune donnée n'est réécrite** à l'import (les valeurs du dump sont conservées
  telles quelles), sauf les 3 adaptations explicites de l'étape 5.
- **Aucun numéro de production n'est consommé** : les compteurs ne sont jamais
  abaissés ; ils sont seulement remontés jusqu'au maximum réellement présent en base.
  L'application calcule de toute façon `max(compteur, maximum réel) + 1`.

### Après l'import — points à contrôler

Le rapport final signale automatiquement :

- **Documents photo** : le `.sql` ne contient pas les fichiers. Copier le dossier
  `backend/storage/app/public/` (photos, signatures, centres) si l'application doit
  les afficher.
- **Demandes de démonstration** : si le dump a été produit **après** l'exécution de
  l'ancien script de démo, il contient ses artefacts (renumérotation en millésime
  antérieur, drapeau `demo_legacy_render`, vues « legacy » dans le code). Enchaîner :

  ```bash
  php scripts/clone-demandes-demo.php
  ```

  Ce script renumérote les clones et supprime l'ancienne installation.
- **Jobs en échec** conservés depuis l'ancienne installation : visibles dans
  l'administration.
- Le code des **gabarits PDF** et du contrôleur n'est pas dans la base : copier les
  fichiers `backend/resources/views/pdf/…` et `backend/app/…` dans la même livraison
  que le script, sinon les documents gardent l'ancien design.
