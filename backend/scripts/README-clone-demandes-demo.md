# Demandes de démonstration — 984/26 et 819/26

Script : `backend/scripts/clone-demandes-demo.php` (un seul fichier, à copier sur le serveur)

Il crée **deux demandes installation + VAI réalistes**, clonées d'une demande
existante. Ce sont des demandes **normales** : mêmes documents, mêmes règles,
mêmes numérotations que n'importe quelle demande créée depuis l'application.
Le script ne touche à aucun document ni gabarit.

| Clone | Certificat | Date | Validation client | Usage |
|---|---|---|---|---|
| A | `CERT- 0984 /2026` (affiché **984/26**) | **18/07/2026** | conservée (signature recopiée) | demande complète, documents au rendu actuel |
| B | `CERT- 0819 /2026` (affiché **819/26**) | **16/06/2026** | **supprimée** | demande **non validée par le client** |

## Utilisation

Depuis `backend/` :

```bash
# 1) Simulation : affiche ce qui serait fait, n'écrit rien
php scripts/clone-demandes-demo.php --dry-run

# 2) Création réelle
php scripts/clone-demandes-demo.php

# 3) Suppression des clones créés par ce script (si besoin)
php scripts/clone-demandes-demo.php --rollback
```

Options :

| Option | Effet |
|---|---|
| `--source="CERT- 0994 /2026"` | autre demande source |
| `--dry-run` | simulation (aucune écriture, transaction annulée) |
| `--rollback` | supprime uniquement les clones créés par ce script |

## Annulation de l'ancienne version du script

Une version précédente de ce script installait sur le serveur un « dispatcheur »
de vue, des vues « legacy », des copies `*-modern.blade.php`, un patch de la clé
de cache PDF et un drapeau `demo_legacy_render` sur les clones.

**Le script annule tout cela automatiquement** (étape `[1/2]`) :

| Artefact de l'ancienne version | Traitement |
|---|---|
| `views/pdf/ordre-service.blade.php` = dispatcheur | dispatcheur retiré, **gabarit d'origine restauré** depuis `*.bak-legacy-demo` |
| `views/pdf/certificat-installation.blade.php` = dispatcheur | idem |
| `views/pdf/*-modern.blade.php` | supprimés |
| `views/pdf/legacy/` | supprimé |
| clé de cache PDF patchée dans le contrôleur | patch annulé |
| `demo_legacy_render` sur les clones | drapeau retiré |
| vues Blade compilées | purgées |

Sans effet si l'ancienne version n'a jamais été exécutée (le script est
idempotent). Les sauvegardes `*.bak-legacy-demo` sont **conservées** (filet de
sécurité).

## Source

La demande source est repérée par son **n° de certificat** `CERT- 0994 /2026`
(la demande `0001/2026` en local). Elle est sélectionnée par le certificat, pas par
l'identifiant : le même script fonctionne sur le serveur distant.

## Numéros : les clones n'occupent aucun numéro de production

L'application attribue les numéros avec `max(compteur, maximum en base) + 1` : un
clone « à la suite » ferait perdre 2 numéros de production (le 0679/26 et le
0678/26, par exemple).

Le script procède donc ainsi :

| Séquence | Ce qui est stocké | Ce qui est **affiché** (« N° ODS ») |
|---|---|---|
| **N° de demande** | `0984/2025` et `0819/2025` (n° de la cible, sur l'**année de démonstration** = 2025) | `0679/2026` et `0678/2026` — le numéro **que le clone aurait pris** s'il avait été une vraie demande |
| **N° d'ordre de service** | un n° **libre sous le maximum** (ex. `1812/2026`), ou `1306/2026` imposé pour le clone B | idem (champ de la demande) |
| **N° de rapport de vérification** | un n° libre sous le maximum (ex. `RV- 1042 /2026`) | idem |
| **N° de fiche d'intervention** | un n° libre sous le maximum (ex. `RV- 1707 /2026`) | idem |

### Conséquence sur la numérotation de production

Le maximum de la séquence **ne bouge pas** :

```
max N° de demande 2026 = 0633/2026   (inchangé)
→ la prochaine demande réelle prend 0634/2026
```

Le clone 984/26 affiche justement `0634/26` : c'est **voulu** (le doublon est
toléré, c'est le principe : les demandes de démonstration ne doivent rien
décaler). Sur le serveur distant, la même logique donne `0678/2026` et
`0679/2026` pour l'affichage, et `0678/2026` pour la prochaine demande réelle.

Le numéro affiché est tracé dans les métadonnées (`demo_numero_ods`) et
restitué par l'application (colonne « N° ODS » de la liste, en-tête du modal
d'aperçu). La cible de la démo (`984/26`, `819/26`) reste également tracée
(`demo_cible`).

> Les clones déjà créés (par une exécution antérieure) sont **renumérotés
> automatiquement** par le script (étape `[1/2]`) : les numéros de production
> occupés sont libérés.

Option : `--annee-demo=2025` pour changer l'année utilisée pour le numéro de
demande stocké des clones.

## Garanties

- **Aucun impact sur l'existant** : uniquement des `INSERT`, jamais d'`UPDATE` sur une
  demande existante. Les lignes copiées (interventions, validations, historique,
  affectations, photos, mesures, réponses) sont de nouvelles lignes.
- **Idempotent** : si une demande porte déjà le n° de certificat ciblé, elle est
  ignorée (pas de doublon en cas de relance).
- **Numérotation conforme à l'application** : les n° de demande, d'ordre de service,
  de rapport de vérification et de fiche d'intervention sont calculés avec les
  **mêmes règles de parsing** que `DocumentNumeroSequenceService` (formats
  `NNNN/AAAA` et `RV- NNNN /AAAA`, contrôle de l'année) et en tenant compte du
  compteur persistant des tables de séquences → **aucun risque de doublon** avec
  les attributions suivantes de l'application.
- **Adapté à une base plus ancienne** : SQL direct (PDO) + introspection des
  colonnes (`information_schema`) ; aucune classe métier de l'application n'est
  utilisée. Une colonne ou une table absente est simplement ignorée (avertissement
  dans la sortie), le script continue.
- **Transaction unique** : en cas d'erreur, tout est annulé.
- **Le fichier de signature** du client est recopié dans
  `storage/app/public/signatures/validations/{id_demande}/` (convention de
  l'application) : le clone est autonome.

## Dates

Toutes les dates de la demande clone sont décalées sur la date cible
(`date_demande`, `date_acceptation_client`, `date_debut/fin_traitement`, dates des
validations, interventions, historique, photos) et les dates ISO des métadonnées
wizard sont également décalées.

À noter : le **rapport de vérification** affiche la date d'émission du jour
(comportement de l'application, non modifié). L'ordre de service, le certificat
d'installation et la fiche d'intervention portent la date de la demande.

---

# Documents PDF — points applicables aux 2 demandes

## Ordre de service : design simple, sans couleurs

Le gabarit `resources/views/pdf/ordre-service.blade.php` est paramétré par une
configuration unique (`$cfg`, en tête du fichier) : la palette a été ramenée à
des **gris neutres / noir / blanc** (aucune teinte) :

| Zone | Valeur |
|---|---|
| Bandeau d'entête | fond `#ffffff`, texte `#000000` |
| Titres de section | fond `#e9e9e9`, texte `#000000` (14 pt) |
| Libellés / valeurs | fond `#f2f2f2` / `#ffffff`, texte `#000000` |
| Bordures | `#808080` (tableaux), `#b0b0b0` (filets) |

Le document tient sur **une seule page A4** (marges 4 / 4,5 / 3 / 4,5 mm,
corps 9,75 pt, signature zoomée 72 px).

## Certificat d'installation : valeurs toujours affichées

Les valeurs décimales sont affichées au **format français** (virgule, 2 décimales,
sans séparateur de milliers) : `13201,00`, `3089,00`, `13203,00`.

Si le contrôleur d'un serveur plus ancien ne fournit pas ces clés
(`coefficient_w`, `circonference_l_mm`, `pneus_dimensions`, `numero_serie`,
`constante_k`), le gabarit les relit dans la demande via
`resources/views/pdf/partials/metrologie.blade.php` → **aucune cellule vide**.
Les champs dont la donnée n'existe réellement pas en base affichent `—`.
