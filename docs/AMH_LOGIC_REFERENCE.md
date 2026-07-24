# Référence logique AMH (ne pas modifier sans demande explicite)

Ce document enregistre les décisions métier et techniques validées pour **éviter les régressions** : ne pas « corriger » ou refactoriser ce qui est décrit ici tant qu’une **demande de modification ciblée** n’a pas été faite.

## Règle de travail (agents / contributeurs)

1. **Modifier uniquement** ce qui est demandé dans la demande en cours (fichiers, comportements ou endpoints concernés).
2. **Ne pas** refactoriser, « nettoyer », harmoniser ou étendre le périmètre au-delà du point exact demandé.
3. **Si** une évolution touche une zone décrite ci-dessous, mettre à jour **ce fichier** dans la même livraison pour garder la référence à jour.

---

## Rapport de vérification (payload PDF / API)

**Fichier principal :** `backend/app/Http/Controllers/Api/DemandeController.php` — méthode `loadRapportVerificationPayload`.

### Constantes L / W / K (`constante_k`, circonférence, coefficient_w)

- **Installation + VAI :** `ins` provient de l’intervention **installation** (essais) ; `cor` provient de l’intervention **VAI**.
- **VAI seul ou VP :** pas de doublon « ins = cor ». `l_ins` / `w_ins` / `k_ins` uniquement si saisis explicitement ; les valeurs « cor » / moyenne vont sur `cor`. Pour **K** sans installation : **`k_ins` est forcé à `null`** sur le rapport ; la valeur vérificateur est portée par **`k_cor`** (avec repli `k_ins` seulement si `k_cor` absent).

### Kilométrage (bloc véhicule du rapport)

- Affichage : `kilometrage_actuel` du véhicule si présent ; sinon **kilométrage après** puis **kilométrage avant** du contrôle disque.

---

## Documents photos (carte grise, carnet métrologique)

### Stockage backend

- Types « par client » : `carte_grise_vehicule`, `carnet_metrologique` → disque `public`, sous-dossier **`photos/documents/clients/{client_id}/`** (`PhotoDocumentController`, modèle `PhotoDocument::CLIENT_SCOPED_TYPES`).
- Au plus **2** fichiers par type et par client ; au-delà, suppression des plus anciennes avant création (`enforceMaxClientScopedSlots`).

### API liste documents client

- **`GET /api/clients/{client}/photos-documents`** — `ClientController::photosDocuments` — pour l’assistant nouvelle demande (aperçu).

### Accès fichier (`GET …/photos-documents/{id}/fichier`)

- Documents à périmètre client : un utilisateur qui peut **`update` le client** (ex. DV / admin) peut aussi servir le fichier sans passer par une demande existante (`PhotoDocumentController::authorizePhotoDocumentAccess`).

---

## Wizard nouvelle demande (`DemandeWizard.vue`)

### Envoi après création transactionnelle

- **Carte grise** et **carnet** : si des `File` sont présents dans `wizard_files`, ils sont **toujours envoyés** en POST `/demandes/{id}/documents` (pas de blocage du type « déjà 2 photos client » pour ignorer les nouveaux fichiers). Le backend fait la place si besoin.

### Carnet métrologique (collecte fichiers)

- La liste des fichiers carnet pour upload **ne doit pas** être filtrée par une condition « prestation installation » qui pourrait désynchroniser avec le formulaire : si des fichiers sont dans le formulaire, ils doivent être postés (l’UI ne propose le carnet que lorsque la prestation inclut l’installation).

### Étape chronotachygraphe (`Step4Chronotachygraphe.vue`)

- **Un seul** `<Field name="wizard_files.carnet_metrologique">` pour éviter la perte des `File` entre « nouveau chrono » et « chrono existant ».
- Aperçu des photos carnet existantes si **client** sélectionné.

### Étape prestation (`Step3Prestation.vue`)

- Si la prestation **installation** est retirée des codes, **`wizard_files.carnet_metrologique`** est réinitialisé à `[null, null]`.

### Validation Yup (`demandeWizardSchemas.js`)

- **Chrono existant** : carnet **0 ou 2** photos (pas une seule).
- **Carte grise** avec véhicule existant : même logique **0 ou 2** pour un remplacement optionnel.

---

## Dialogue « Modifier la demande » (`DemandeCorrectionsDialog.vue`)

### Carnet métrologique

- **Ne pas** lier l’ajout de photos au flag « champs chrono obligatoires / installation ». Le bloc carnet utilise **`DemandeCorrDocumentsBlock`** **sans** `disable-add` lié à la prestation : ajout / remplacement / suppression possible pour **toutes** les prestations (comme la carte grise), sous limite 2 photos et dossier client.

---

## Seed / comptes de test

**Fichier :** `backend/database/seeders/DatabaseSeeder.php` — comptes exemples : `installateur1@amh.ma`, `verificateur1@amh.ma`, `rtc1@amh.ma` (mot de passe aligné sur les autres seed : `password`).

---

## Historique des fichiers souvent touchés

| Zone | Fichiers |
|------|-----------|
| Rapport verification | `backend/app/Http/Controllers/Api/DemandeController.php` |
| Documents API | `backend/app/Http/Controllers/Api/PhotoDocumentController.php`, `ClientController.php`, `routes/api.php` |
| Wizard | `vue-login/src/components/demande/DemandeWizard.vue`, `Step2Vehicule.vue`, `Step3Prestation.vue`, `Step4Chronotachygraphe.vue`, `vue-login/src/schemas/demandeWizardSchemas.js` |
| Corrections demande | `vue-login/src/components/demande/DemandeCorrectionsDialog.vue`, `DemandeCorrDocumentsBlock.vue` |

---

*Dernière mise à jour : référence figée sur demande utilisateur — toute évolution ultérieure doit être explicite et reflétée ici.*
