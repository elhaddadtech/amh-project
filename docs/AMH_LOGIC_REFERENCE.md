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

### Étape véhicule / Propriétaire (`Step2Vehicule.vue`)

- **Depuis déc. 2026, le pool complet des clients n'est plus chargé** : l'étape 1 utilise la recherche serveur `GET /clients?wizard=1&search=...&limit=30` (store `client.searchWizardClients`). Le champ **Propriétaire du véhicule** propose les noms issus de `GET /vehicules/proprietaires` (propriétaires des véhicules + noms des clients) et du client sélectionné, avec saisie libre `add-unique`.
- Les véhicules sont préchargés une fois dans le store (`GET /vehicules/wizard-pool`, `client.loadVehiculesPool`, appelé à l'ouverture du modal / du wizard). À la sélection d'un propriétaire, les immatriculations sont lues dans le store (`client.vehiculesPool` + `client.wizardPool`) sans appel réseau ; `GET /vehicules?proprietaire=...` ne sert qu'en repli si le pool n'a pas pu être chargé. Tri avec priorité au client sélectionné puis par immatriculation.
- Saisie libre propriétaire : si le texte tapé ne correspond à aucun client existant, `new-value-mode="add-unique"` + `@new-value` enregistre la nouvelle valeur (via `onNewProprietaireValue`, valeur normalisée par `sentenceCase`).
- Propriétaire existant sélectionné : les infos du véhicule et la carte grise ne sont **pas** chargées directement. Le champ `vehicule.immatriculation` devient un sélecteur intelligent qui liste les **immatriculations existantes de ce propriétaire** (priorité au client sélectionné à l'étape 1, puis tri alphabétique), avec saisie libre toujours possible (`new-value-mode="add-unique"`).
- Immatriculation existante choisie (ou saisie puis blur correspondant à une immatriculation existante) : chargement automatique de `marque`, `numero_chassis`, `date_mec`, puis affichage de la carte grise depuis le dossier client propriétaire du véhicule retrouvé (`client_id` du véhicule). Si ce véhicule appartient au client sélectionné à l'étape 1, `vehicule_id` est lié. Si aucun client n'était sélectionné à l'étape 1, le client propriétaire du véhicule est rattaché automatiquement (identité client reprise du pool) puis `vehicule_id` est lié. Si un autre client est sélectionné, les champs sont remplis sans lier `vehicule_id`.
- Immatriculation saisie libre (aucune correspondance) : les champs restent saisissables manuellement et le téléversement de la carte grise (2 photos) est proposé ; `vehicule_id` est détaché.
- Si le propriétaire est vidé ou si une nouvelle saisie ne correspond à aucun véhicule du pool, les champs véhicule (`immatriculation`, `marque`, `numero_chassis`, `date_mec`) sont réinitialisés et `vehicule_id` est détaché. Quand de nouvelles photos carte grise sont ajoutées dans le wizard, l'aperçu du dossier client existant est masqué (pas de mélange anciennes/nouvelles photos) ; à l'enregistrement, l'API conserve toutes les versions (aucune suppression, `date_scan` horodaté) et les lectures ne retournent que les 2 photos les plus récentes par type et par client (`PhotoDocument::latestClientScopedPair`). L'historique superadmin reçoit toutes les versions via `photos_documents_historique`.

---

## Dialogue « Modifier la demande » (`DemandeCorrectionsDialog.vue`)

### Re-vérification terrain (installateur / vérificateur)

- Champ « Date de MEC » (`AppDateField` avec `manual`) : saisie clavier rapide JJ/MM/AAAA — les chiffres seuls s’insèrent automatiquement (ex. `12122010` → `12/12/2010`) — et calendrier toujours accessible par l’icône.

- Quand `reverification_fiche_terrain` est actif, l’installateur/vérificateur doit **re-saisir et confirmer l’ensemble des données** véhicule (marque, propriétaire, immatriculation, N° de châssis, date de MEC, type) et chronotachygraphe (marque, type, N° de série, année, V max, N° d’homologation) dans l’onglet « Modifier la demande » ; les valeurs saisies sont comparées à celles de la création (contradiction signalée) et doivent correspondre pour pouvoir enregistrer.
- En mode allégé (option désactivée), seul le kilométrage parcouru est modifiable.
- Lors de l’enregistrement par un installateur/vérificateur en mode re-vérification, si une donnée ressaisie diffère de la création, une boîte de dialogue liste les écarts et propose « Corriger » (enregistre les nouvelles valeurs) ou « Marqué NOK » (la demande est immédiatement rejetée et classée non conforme).

### Carnet métrologique

- **Ne pas** lier l’ajout de photos au flag « champs chrono obligatoires / installation ». Le bloc carnet utilise **`DemandeCorrDocumentsBlock`** **sans** `disable-add` lié à la prestation : ajout / remplacement / suppression possible pour **toutes** les prestations (comme la carte grise), sous limite 2 photos et dossier client.
- **Admin (`isAdminRole`)** : le bloc carnet utilise **`DemandeCarnetMetrologiqueCorrBlock`**. Il affiche les photos `type_photo = carnet_metrologique` de l’intervention vérificateur (`vai` / `vp`, `photos_vehicule`) puis les `PhotoDocument` `carnet_metrologique` de la fiche demande. Sans photo : message « Le vérificateur n’a pas encore uploadé de photos. ». L’admin peut ajouter / remplacer / supprimer (2 photos max) : l’ajout va sur l’intervention vérificateur (`POST /interventions/{id}/photos`) si elle existe, sinon sur la demande (`POST /demandes/{id}/documents`).

---

## Évolutions décembre 2026 (sécurité, qualité, fonctionnalités)

- **Sécurité** : limitation des tentatives `/login` (5 essais/min par e-mail + IP, `RateLimiter` dans `AuthController`), fichiers racine déplacés dans `_archives/` (ignoré) et `.gitignore` complété (`*.sql`, `*.log`, `.tmp_*`).
- **Pages mortes supprimées** : `AnalyticsPage`, `DashboardPage`, `ProjectsPage`, `SettingsPage`, `UsersPage`, `RtsDemandesPage`.
- **Découpage** : les méthodes documents/PDF de `DemandeController` sont dans le trait `Api\Concerns\DemandeDocumentsTrait` ; le dialogue d'envoi de documents est extrait dans `DemandeEnvoiDocumentsDialog.vue`.
- **Recherche globale (Ctrl+K)** : `GET /api/search?q=` (demandes, clients, véhicules) + `GlobalSearchDialog.vue`.
- **Alertes tableau de bord** : `GET /api/dashboard/alerts` (demandes bloquées > 3 j, ODS en attente, signatures client manquantes, dernière sauvegarde échouée/ancienne).
- **Relances automatiques** : `notifications:send-reminders` ajoute les rappels de signature client vers le rôle `signature_client`.
- **Envoi des documents au client** : `POST /api/demandes/{demande}/envoyer-documents` (email avec liens signés 7 jours, ou lien WhatsApp Web `web.whatsapp.com/send` (ouvre le navigateur, avec les liens signés des documents sélectionnés dans le message)), téléchargement public via `GET /api/public/demandes/{demande}/documents/{type}` (route `signed`).
- **Impression en lot** : `DemandesPage.vue` (sélection multiple + téléchargement séquentiel ODS / rapport / certificat).
- **Statistiques de délais** : `GET /api/statistiques/delais` (temps moyens, rejets par cause, classement techniciens).
- **Verrouillage d'édition** : `POST/GET/DELETE /api/demandes/{demande}/verrou` (`DemandeEditLockService`, cache 10 min, 423 si un autre utilisateur modifie la demande) ; le dialogue de corrections acquiert/libère le verrou.
- **Mode hors-ligne terrain** : file locale `amh_offline_queue` (store `offlineQueue`) qui rejoue les brouillons d'intervention (`PUT /interventions/{id}`) au retour du réseau ; bannière dans `MainLayout`. Les erreurs 5xx/réseau gardent le brouillon, les rejets 4xx vont dans `amh_offline_queue_rejected`.
- **Indicateur serveur** : icône `wifi` (vert) / `wifi_off` (rouge) dans le header de `MainLayout`, vérifiée toutes les 15 s via `GET /api/health` (route publique, `HealthController`).
- **Test de restauration guidé** : `POST /api/super-admin/backup-runs/{run}/test-restore` + bouton dans `BackupAdminPage`.
- **Journal d'audit** : table `audit_logs`, `AuditObserver` sur Demande/Client/Vehicule/User/Intervention/BackupSetting, connexions/déconnexions, `GET /api/audit-logs`, page `/journal-audit` (accès réservé au super admin).
- **Erreurs réseau** : notification centralisée 500/timeout/réseau avec bouton « Réessayer » dans `front/src/api/http.js`.
- **Polling** : notifications et rafraîchissement suspendus quand l'onglet est caché, reprise immédiate au retour.
- **Bouton notifications** : réactivé dans l'en-tête (plus de classe `hidden`).
- **Lint front** : `npm run lint` (`front/scripts/lint.mjs`, vérification syntaxique `.js` + compilation SFC `.vue`).
- **PDF plus légers / rapides** : sous-ensembles de polices activés globalement (`dompdf.options.enable_font_subsetting` dans `AppServiceProvider`) — ODS ≈ 3,2 Mo → ≈ 100 Ko ; cache serveur PDF porté à 1 h par défaut (`RAPPORT_PDF_CACHE_TTL`, clé `subset-v1`). Import `Storage` manquant corrigé dans `DemandeDocumentsTrait` (l’endpoint `/ordre-service` renvoyait 500).
- **Onglets de la liste des demandes** : dans `DemandesPage.vue`, les listes par onglet (Toutes, Inst+VAI, VP, Non conforme, Refus, Refus client) sont gardées dans le store Pinia `demande` (`listSnapshots`, actions `setListSnapshot`, `getListSnapshot`, `clearListSnapshots`, `prefetchListSnapshot`). Au clic sur un onglet, la liste en cache s’affiche immédiatement sans appel serveur. Les onglets Refus / Non conforme / Refus client font ensuite un rechargement en arrière-plan, sans écraser la vue si l’utilisateur change d’onglet entre-temps. Seuls Inst+VAI puis VP sont préchargés en arrière-plan après le premier chargement, une liste à la fois, et seulement si l’auto-refresh n’est pas en cours. Un préchargement n’écrase jamais un snapshot déjà rempli par refresh / auto-refresh. Toute mutation (création, mise à jour, suppression, filtre, recherche) vide ce cache (`invalidateTabViewCache`).
- **Pages documents** : dans `DemandeApercuModal`, chaque document s’ouvre toujours comme une page dans une modale plein écran (`DemandeDocumentPages.vue`), au même format que les modales de documents (barre bleue, imprimante, PDF, fermer), avec navigation précédent / suivant et compteur. L’ancien interrupteur « Pages (test) » a été retiré ; la vue pages est le seul mode. L’en-tête garde une position fixe pour tous les documents : boutons précédent / suivant à gauche à largeur fixe, titre tronqué, sélecteur d’imprimante à largeur fixe (actif aussi pour les plaquettes ; choix mémorisé par type de document dans `printerPreferences.js` — les plaquettes s’impriment via la boîte d’impression du navigateur ; comme les autres documents, si aucune imprimante n’est choisie, la boîte « Choisir une imprimante » s’ouvre avant l’impression), boutons Télécharger PDF (désactivé pour les plaquettes) et Imprimer toujours visibles, puis Fermer. Les données d’affichage des documents (JSON des rapports/fiches/certificats + HTML des plaquettes) sont renvoyées dans le détail `GET /api/demandes/{id}` (clé `documents`, `buildDemandeDocumentsBundle`) et gardées dans le store Pinia `demande` (`documentPayloadsByDemande`) ; les composants documents lisent d’abord le store et n’appellent l’API qu’en repli si la donnée est absente. `invalidateDocumentsForDemande` vide aussi ces données du store. Impression : dans l’application Tauri (impression silencieuse), si aucune imprimante n’est sélectionnée pour le document, `ensurePrinterSelected` ouvre une petite boîte « Choisir une imprimante » (`PrinterPickerDialog.vue`) ; le choix est mémorisé pour le document et l’impression démarre. Si aucune imprimante n’est détectée, un message d’erreur s’affiche. `printPdfBlobInHiddenFrame` refuse aussi l’impression sans imprimante (sécurité).
- **Préchauffage des documents** : `DemandeObserver` lance `WarmDemandeInterventionReportsJob` (file d’attente) à la création d’une demande et à chaque changement de statut. Le job prégénère l’ordre de service (données JSON + PDF) dans le cache serveur via `warmOrdreServiceCache` ; les rapports terrain restent préchauffés après validation (`validee`). Le JSON de l’ODS est mis en cache 1 h (URLs de signature stockées relatives puis rendues absolues selon l’hôte de la requête). Côté front, `DemandesPage` précharge JSON + PDF au survol de « Ordre de service » et la modale lance les deux en parallèle. **Nécessite un worker de file d’attente actif** (`php artisan queue:listen` ou `backend/scripts/start-workers.bat`).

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
| Sauvegardes (rotation mensuelle) | `backend/app/Models/BackupRun.php`, `backend/app/Services/SystemBackupService.php`, `backend/app/Services/ConfiguredBackupService.php`, `backend/app/Support/BackupNoCleanupStrategy.php`, `backend/config/backup.php`, `front/src/pages/BackupAdminPage.vue` |
| Notification email backup | `backend/app/Services/ConfiguredBackupService.php` (`notifyFailure`), `backend/app/Mail/BackupComplete.php`, `backend/app/Http/Controllers/Api/BackupAdminController.php` |

---

## Sauvegardes — rotation mensuelle (backup automatique & manuel)

> Règle validée : **conservation par mois-année**, jamais un écrasement inter-mois.

### La règle
- **Bucket = mois-année de `started_at`** (ex. `2026-10`). Le mois courant garde ses **2 dernières sauvegardes réussies** (constante `BackupRun::RETENTION_PAR_MOIS = 2`) : chaque nouvelle archive écrase la plus vieille **du même mois**.
- Les **mois clôturés ne sont jamais touchés** (ni lignes `backup_runs`, ni fichiers ZIP) et sont conservés **pour toujours** (choix utilisateur : conservation illimitée, ~2 fichiers/mois). Ex. : au 01-11-2026, les 2 dernières d'octobre (10-2026) restent intactes et novembre démarre sa propre rotation.
- Un run `running` n'est jamais supprimé ; les échecs sont épurés **du mois courant uniquement** (dès qu'un mois est clôturé, même un run `failed` y reste).

### Mécanismes (tous alignés sur la même règle)
| Moteur | Fichier | Rôle |
|--------|---------|------|
| Configuré (Spatie) | `BackupRun::pruneToLatestSuccessful(2)` — `app/Models/BackupRun.php` | purge SQL par bornes Carbon (`>=` début du mois courant, `<` mois suivant) + `deleteStoredFile()` sur le mois courant uniquement ; appelé après chaque run réussi (`ConfiguredBackupService`) et après le backup local manuel (`BackupAdminController`) |
| Système / fallback | `SystemBackupService::pruneOldBackups()` — `app/Services/SystemBackupService.php` | purge fichiers (`glob prefix-*.zip`) par mois du `mtime` : garde les 2 plus récents du mois courant, ne touche aucun autre mois (l'ancienne purge par `retention_days` jours a été retirée) |
| Cleanup Spatie | `App\Support\BackupNoCleanupStrategy` (config `backup.cleanup.strategy`) | stratégie **no-op** : `php artisan backup:clean` ne supprime plus rien (sinon `keep_all=7 j` aurait supprimé les mois antérieurs dès une semaine) |

- `backup:run` ne déclenche jamais le cleanup Spatie (v10) ; la conservation est pilotée exclusivement par les 2 premières lignes du tableau. Le champ `retention_days` reste stocké et sert d'informatif/alertes de santé (monitor `MaximumAgeInDays`), il ne supprime plus rien.
- Le bucket est décidé par `started_at` (un run démarré au 23:59 du 31/10 appartient à octobre, même s'il finit en novembre).

### Chiffrement des archives (AES-256)
- **Règle** : toutes les sauvegardes produites par AMH sont chiffrées avec **AES-256** et protégées par un mot de passe personnalisé. Une archive sans le bon mot de passe ne peut pas être ouverte ni restaurée.
- **Mot de passe** : champ super admin « Mot de passe des archives » (`backup_settings.archive_password`, colonne ajoutée par la migration `2026_12_22_000001_add_archive_password_to_backup_settings.php`, chiffré en base via `EncryptedOrNull`), saisi dans Backup Admin (onglet Planification, carte « Sécurité & Chiffrement des Archives »). Si le champ est vide, repli sur `BACKUP_ARCHIVE_PASSWORD` dans `.env` (`config('backup.archive_password')`). Le mot de passe ne peut pas être effacé depuis l'UI (laisser vide conserve la valeur existante).
- **Moteur AMH / fallback** (`SystemBackupService`) : ZIP créé par **7-Zip** (`7z.exe` détecté dans `C:\Program Files\7-Zip\`, sinon PATH) avec `-tzip -mem=AES256 -p<mot de passe>` (`createEncryptedZip()` / `createEncryptedZipFile()`). Si 7-Zip est absent, repli sur `ZipArchive::setEncryptionName(..., EM_AES_256, ...)` (même chiffrement AES-256).
- **Moteur Spatie** (`ConfiguredBackupService::applySettings()`) : force `backup.backup.password` et `backup.backup.encryption = 'aes256'` avec le même mot de passe résolu ; Spatie chiffre nativement chaque entrée en AES-256. Sans mot de passe, la sauvegarde échoue avec un message explicite (pas d'archive en clair).
- **Sauvegarde auto de la base seule** : le dump (`.sql`, ou `.sql.gz` si `auto_db_backup_compress`) est placé dans un ZIP chiffré AES-256 : `amh-db-<YYYY-MM-DD_His>[-<N° ODS>].sql[.gz].zip`. La rotation `amh-db-*` reste inchangée.
- **Téléchargement / test de restauration** : `GET /super-admin/backup-runs/{run}/download` sert le `.zip` chiffré. `testRestore()` utilise 7-Zip (`testArchiveWith7Zip()`, `extractFileWith7Zip()` avec le mot de passe configuré) et vérifie l'archive, le manifeste, le dump et les fichiers ; le bouton de test est masqué pour les sauvegardes `db_only`.
- **Test de référence** : `backend/tests/Feature/BackupEncryptionTest.php`.

### Email de notification (échecs uniquement)
- **Un succès n'envoie AUCUN email** (y compris un succès obtenu via le moteur AMH/fallback) : silence volontaire.
- **Un échec** (run `status = 'failed'`) déclenche un email best-effort vers `backup_settings.notification_email` (`ConfiguredBackupService::notifyFailure()`, mailable `App\Mail\BackupComplete`) avec le sujet explicite « Sauvegarde AMH ECHOUEE le jj/mm/aaaa hh:mm - intervention manuelle requise » pour permettre une reprise manuelle. **Aucune adresse réelle n'est stockée en base** : le champ contient l'alias `SUPER_ADMIN_LOCAL_EMAIL`, traduit vers `SUPER_ADMIN_EMAIL` (config locale) par `SuperAdminIdentity::notificationEmail()` au moment de l'envoi. Si le champ est vide, aucun email n'est envoyé par `notifyFailure()` / `testMail()` ; seule la config Spatie (`backup.notifications.mail.to`) retombe sur `SUPER_ADMIN_EMAIL` puis l'alias.
- Le chemin « backup local manuel » (`BackupAdminController::runManualLocal`) journalise aussi son échec (ligne `backup_runs` en `failed`) puis notifie avec la même règle.
- Spatie n'envoie rien lui-même : `backup:run` est lancé avec `--disable-notifications`.
- **Test** : bouton « Tester l'email » (onglet Cloud Google Drive, à côté de « Tester la connexion ») → `POST /super-admin/backup-settings/test-mail` → `BackupAdminController::testMail()` : envoie un vrai email de test vers `notification_email` (aucun run/archiver en base) et remonte l'erreur SMTP ; si `MAIL_MAILER=log`, il l'indique explicitement (422, « écrit dans le log local et non envoyé »).
- Test de référence : `backend/tests/Feature/BackupFailureNotificationTest.php`.

### Interface (page backup-admin)
- Onglet Planification, section « Automatisation & Fréquence d'Exécution » : encart sous le toggle « Backup automatique actif » expliquant la rotation + badge (nb de mois conservés / nb total d'archives gardées).
- Onglet Historique : bande de `q-chip` par mois-année au-dessus du tableau (compteur par mois, badge « mois clôturé » / « rotation active ») — `runsParMois` / `resumeRotation` dans `BackupAdminPage.vue`.
- Test de référence : `backend/tests/Feature/BackupMonthlyRetentionTest.php` (rotation intra-mois, intangibilité d'octobre en novembre, frontières années, échecs/running).

### Sauvegarde automatique de la base seule (.sql)
- **Déclencheur** : `DemandeObserver` dispatche `App\Jobs\BackupDatabaseJob` (file d'attente, `afterCommit()`) à la création d'une demande et lors d'un changement de statut vers `terminee_technicien`, `validee` ou `rejetee`.
- **Contenu** : dump de la base uniquement (`SystemBackupService::runDatabaseOnly()`), sans médias ni ZIP. Nom : `amh-db-<YYYY-MM-DD_His>-<N° ODS>.sql` (le N° ODS, `numero_ordre_service`, est assaini pour le nom de fichier ; repli sans ODS si absent).
- **Chemin personnalisable** : `backup_settings.auto_db_backup_path` (super admin), défaut `storage/app/backups/db-auto`. Bouton « Tester le chemin » → `POST /super-admin/backup-settings/test-db-path`.
- **Rotation** : `auto_db_backup_retention_days` (défaut 30 jours) supprime les fichiers `amh-db-*` plus anciens.
- **Compression optionnelle** : `auto_db_backup_compress` produit `amh-db-…sql.gz` (défaut désactivé).
- **Journal** : chaque sauvegarde auto crée une ligne `backup_runs` (`trigger = auto_db`, `metadata.engine = db_only`), visible dans l'historique ; un échec déclenche l'email de notification (`ConfiguredBackupService::notifyFailure()`).
- **Manuel** : bouton « Lancer la sauvegarde DB uniquement » → `POST /super-admin/backup-runs/manual-db` (`trigger = manual_db`).
- **Dernière sauvegarde** : `last_auto_db_backup` exposé par `GET /super-admin/backup-settings` et affiché sur la carte.

---

## Identité du super administrateur (email réel hors base)

- **Base** : `users.email` du compte `super_admin` contient une **adresse technique** (`SUPER_ADMIN_LOCAL_EMAIL`, défaut `superadmin@amh.local`), jamais la vraie adresse.
- **Config locale** : la vraie adresse est uniquement dans `backend/.env` (`SUPER_ADMIN_EMAIL`, fichier non versionné), exposée via `config('super_admin.email')`.
- **Connexion** : `SuperAdminIdentity::loginEmail()` traduit la vraie adresse vers l'adresse technique avant `Auth::attempt()`. **L'adresse technique est refusée** (422 « Identifiants invalides. »), même avec le bon mot de passe : seule la vraie adresse configurée permet de se connecter, sans réécrire cette dernière en base.
- **Contrôles d'accès** : `SuperAdminIdentity::is()` teste le **rôle `super_admin`** ; plus aucune comparaison d'email en dur dans les middlewares/contrôleurs, ni dans l'UI (routeurs, menus, listes utilisateurs).
- **Intégrité** : `AuthController::updateProfile()` et `UserController::update()` refusent de modifier l'email du super admin.
- **Migration** : `2026_11_21_170000_replace_super_admin_email_with_local_alias.php` applique le remplacement sur une base existante ; `down()` ne restaure la vraie adresse que si `SUPER_ADMIN_EMAIL` est configuré.
- **Notifications backup** : `2026_11_21_180000_replace_backup_notification_email_with_alias.php` remplace l'ancienne adresse dans `backup_settings.notification_email` par l'alias technique ; `SuperAdminIdentity::notificationEmail()` traduit l'alias vers la vraie adresse uniquement à l'envoi. Les valeurs par défaut (`BackupSetting::defaults()` et migration de création) utilisent aussi l'alias.

---

## Notifications mobiles (APK Android, arrière-plan)

- **Transport retenu** : polling natif Android (pas de Firebase/FCM). Le réseau de build étant indisponible, aucun nouveau package npm/Composer n'a été ajouté ; le plugin Capacitor `AmhNotification` est un plugin local écrit dans le projet (`front/android/app/src/main/java/com/amh/project/AmhNotificationPlugin.java`).
- **Déclencheur** : `AlarmManager` (`AmhNotificationReceiver.java`) toutes les 60 s, reprogrammé au boot (`AmhNotificationBootReceiver.java`). Il interroge `GET /notifications/background` avec le token Sanctum et les en-têtes `X-Device-*`.
- **Endpoint dédié** : `backend/routes/api.php` (hors du groupe principal) → `UserNotificationController::background()`. Même charge utile que `/notifications/pending`, **sans middleware `presence`** : le polling téléphone ne marque pas l'utilisateur en ligne et ne modifie donc pas l'auto-affectation.
- **Son** : `backend/public/notification/notification.mp3` est embarqué dans l'APK sous `front/android/app/src/main/res/raw/notification.mp3` et branché sur le canal `amh_notifications` (importance haute). Le réglage global `notification_sounds_enabled` est respecté (sinon son système par défaut). Les futurs uploads admin du mp3 nécessiteront une nouvelle APK.
- **Rôles** : seules les lignes `user_notifications` existantes sont notifiées ; `signature_client` reste exclu (cohérent avec le polling JS dans `MainLayout.vue`).
- **Doublons** : le receiver ne poste pas de notification système quand le WebView est au premier plan (le toast JS existing gère ce cas) et mémorise les IDs déjà postés (max 200) dans les préférences privées.
- **Tap** : ouvre `/demandes?demande_id=...` via l'événement JS `amhNotificationTap` (`front/src/api/nativeNotifications.js`).
- **Web/Windows** : le polling 10 s + son HTML existant reste inchangé ; `nativeNotificationsAvailable()` limite le plugin à Android.

---

## Validation RTC par N° ODS (commande d'exploitation)

- **Commande** : `php artisan demandes:valider-ods <ods...> [--user=rtc1@amh.ma] [--execute]` (`backend/app/Console/Commands/ValiderOdsDemandesCommand.php`). Plusieurs ODS peuvent être passés séparés par un espace, une virgule ou un point-virgule, au format `0019/26` ou `0019/2026`.
- **Recherche** : accepte indifféremment `numero_demande` (libellé « N° Demande » dans la liste) et `numero_ordre_service` (libellé « N° ODS » dans la liste, « N° ODS (ordre de service) » dans l'historique/export). Chaque ODS doit correspondre à **exactement une** demande active ; sinon la commande échoue sans rien modifier.
- **Validateur** : par défaut `rtc1@amh.ma` (compte `rts` actif). Il est possible de changer avec `--user=`. La commande refuse un compte inactif ou sans rôle `admin` / `rts` / `sous_rts`.
- **Garde-fou** : seules les demandes au statut `en_attente_validation_rts` sont validables. Une demande déjà `validee` est signalée et laissée inchangée ; tout autre statut fait échouer la commande. Il n'existe pas de `--force` : le chemin reste identique à la policy `validateRts`.
- **Effets** : la commande appelle le contrôleur `DemandeController::valider()` avec le validateur impersonné. Elle reproduit donc exactement le endpoint manuel : `markAsValideeByRts()` (statut, `date_fin_traitement`, historique, numéros RV/CERT), suppression des notifications précédentes, notifications `validated`, synchronisation de la conversation d'équipe et job de réchauffage des rapports.
- **Transaction** : toutes les demandes demandées sont traitées dans une seule transaction avec `lockForUpdate()` ; une erreur sur l'une annule les autres. Sans `--execute`, la commande est une simulation qui n'écrit rien.

---

## Classement des rejets : Refus client / Refus / Non conforme (NOK)

- **Colonne de référence** : `demandes.rejet_categorie` (string(32), nullable) avec trois valeurs métier : `refus_client`, `non_conforme` (bucket « Refus »), `nok` (bucket « Non conforme »).
- **Source du classement** : `Intervention::blockingRejetCategory()` (parité avec `InterventionController::rejeterNonConforme`). Une question répondue **non conforme (NOK)** déclenche un rejet, qu'elle soit obligatoire ou non ; son `questions_controle.type` décide du bucket : `nok` → `nok`, sinon (`refus`, défaut) → `non_conforme`. En cas de mélange, `nok` gagne. Côté vérificateur (VAI et VP), après une non-conformité, le rejet exige les photos du véhicule (min. 2), les photos du motif (min. 1) et le motif texte ; le bouton « Enregistrer » termine alors la demande sans attendre les autres onglets.
- **Type de question** : `questions_controle.type` ∈ `refus` | `nok`, défaut `refus`. Modifiable uniquement par le superadmin (`/parametres/application`, onglet Questions, groupées par catégorie avec l'ordre) — endpoints `GET/PUT /api/super-admin/questions`.
- **Dashboard / liste** : cartes « Refus client » = `refus_client`, « Refus » = `non_conforme`, « Non conforme » = `nok` (`StatistiquesController` → `rejets.refus_client` / `rejets.refus` / `rejets.nok` ; `rejets.non_conforme` reste un alias de `refus`). Onglet Demandes : « Refus client » → `tab=rejetees`, « Refus » → `tab=non_conformes`, « Non conforme » → `tab=nok`.
- **Documents** : `isDemandeNonConforme()` (front) considère `non_conforme` **et** `nok` comme bloquants pour le rapport de vérification et la plaquette ; les fiches d'intervention VP/VAI restent accessibles pour toute demande rejetée (`refus_client`, `non_conforme`, `nok`) et pour toute demande validée : le gabarit s'affiche avec les informations déjà remplies, le reste reste vide. Front (`demandeFicheInterventionVpAccessible` / `demandeFicheInterventionVaiAccessible`) et backend (`assertFicheInterventionDocumentAccessible`) appliquent la même règle (`statut` ∈ `validee`, `rejetee`). Pour une demande avec VAI, la plaquette d'installation est aussi conditionnée par `test1000mEstConforme()` : `interventions[].test_1000m.conforme === true` (vitesse) **et** `ecart_distance_pct` à ±2 %. Elle s'ouvre dès que le vérificateur a enregistré l'onglet 5 puis « Suivant » ; installation seule = pas de test 1000 m exigé.
- **Liste Demandes (UI)** : `DemandeResource` expose `rejet_categorie` avec la valeur réelle (`refus_client`, `non_conforme`, `nok`). Pour une demande rejetée, les pastilles Type / Installation / Vérification / Décision RTC (ex. « VP » + « N/A ») passent en rouge (`demandes-table__pill--error`), et le survol de la ligne affiche « Demande refusée par le client », « Demande refusée » ou « Demande non conforme » après le n° de demande. La modale d'aperçu (`DemandeApercuModal`) affiche immédiatement les données déjà disponibles (cache mémoire, store Pinia ou ligne de liste) sans attendre l'API, puis rafraîchit en arrière-plan. Les composants de documents (OrdreService, certificats, fiches, rapports, plaquettes) affichent aussi immédiatement les données déjà en cache (rapport ou HTML) sans spinner lorsque disponibles.
- **Reclassement des données existantes** : `php artisan demandes:reclasser-refus [--dry-run] [--apply] [--demande=ID ...]`. Dry-run par défaut ; ne traite que `statut=rejetee` + `rejet_categorie=non_conforme` et ne se base que sur les réponses NOK déjà enregistrées (aucune écriture sur les questions). Écrit une ligne d'historisation par changement.

---

## Visibilité RTC / S-RTC (demande métier)

- **Tableau de bord** : les rôles `rts` et `sous_rts` chargent et affichent le même bloc que l'ADV (`/api/statistiques/dv`, autorisé à `admin`, `dv`, `rts`, `sous_rts`). La section « En attente de validation RTC » (`/api/statistiques/rts`) reste affichée en plus.
- **Page Demandes** : plus de restriction `assigned_to` — le RTC voit tout le parc comme l'ADV, avec **exactement les mêmes onglets** (Toutes / Inst+VAI / VP / Non conforme / Refus / Refus client), le filtre Statut, et sans les onglets ADV « Suite ADV » / « Réaffectation (ADV) ». Ordre complet des onglets dans `DemandesPage.vue` : Toutes, Inst+VAI, VP, Suite ADV, Réaffectation (ADV), Non conforme, Refus, Refus client. Comme l'ADV, l'onglet « Toutes » sans recherche, statut ni période n'affiche que **les demandes du jour** (`applyDemandeIndexFilters`).
- **Page « Demandes traitées »** (`/demandes-traitees`) : rétablie. Accessible aux rôles installateur, vérificateur, RTC et S-RTC. Réutilise `DemandesPage.vue` avec `viewMode = 'treated'`. Pour les techniciens, utilise les scopes API `technicien_traitees` / `verificateur_traitees`. Pour le RTC / S-RTC, filtre par statut `validee`.
- **Priorité RTC** : dans la liste, les demandes `en_attente_validation_rts` sont **toujours en tête** (tri `CASE` avant le tri ODS, `DemandeListExportService::applyListOrdering`), surlignées en orange avec une icône `notification_important`, et leur bouton d'action est une icône `fact_check` orange « En attente de validation RTC — ouvrir l'audit ».
- **Page « Demandes à valider » masquée** : la page `/demandes-rtc` (`RtsDemandesPage.vue`) n'est plus accessible — ni route, ni entrée de menu. Le RTC traite les demandes en attente directement dans la page Demandes. Le scope API `rtc_miennes` reste disponible.
- **Actions** : le clic sur la ligne ouvre l'audit de validation uniquement pour une demande en attente libre (préemption via `prendre`) ou déjà affectée à lui ; toute autre demande s'ouvre en consultation seule (`DemandeApercuModal`), sans réaffectation ni revalidation. Si le routage automatique est désactivé, la préemption échoue sans notification et la demande s'ouvre directement en consultation seule (`DemandeApercuModal`). La colonne Actions ajoute une icône œil qui ouvre toujours le détail de la demande (`DemandeApercuModal`, comme l'ADV) sans passer par l'audit ; l'icône `fact_check` (audit) n'apparaît que pour une demande validable. La validation se fait dans la page Demandes, à partir de la demande en tête de liste.
- **Création** : le bouton « Nouvelle demande » reste réservé à `admin` / `dv`.
- **Affectation / réaffectation RTC** (VP, VAI, Installation après étape technicien ou après annulation d'affectation RTC) : la liste charge toujours les deux rôles `rts` et `sous_rts`, pour que l'ADV / l'admin choisisse entre RTC et S-RTC. Quand la contrainte `wizard_metadata.reaffect_role_cible` vaut `rts` ou `sous_rts`, `POST /api/demandes/{id}/assigner` accepte les deux rôles RTC.
- **Libération par le RTC / S-RTC** : le RTC / S-RTC affecté à une demande `en_attente_validation_rts` peut annuler sa propre affectation (`POST /api/demandes/{id}/annuler-affectation-rtc`, bouton « Libérer la demande » dans l'audit). La demande reste `en_attente_validation_rts` avec `assigned_to = null` (sans suppression des interventions) ; ADV / admin reçoit une notification `rtc_released` et peut la réaffecter à un RTC / S-RTC. Dans l'aperçu détail ouvert par l'icône œil (`DemandeApercuModal`), le RTC / S-RTC ne voit aucune section Affectation. Tant qu'aucun RTC n'est affecté, la colonne « Décision RTC » affiche `N/A` (pas « En attente validation »).

---

## Colonnes Installation / Vérification (liste Demandes)

- **Technicien affiché sous la pastille** (`assignePourRole()` dans `demandeListExport`/`demandeListDisplay.js`) : d'abord `assigned_user` si son rôle correspond à la colonne ; sinon le technicien qui a **réellement terminé** l'étape, lu dans l'historique (`historique_demandes.nouveau_statut = terminee_technicien`, dernière entrée dont l'utilisateur a le rôle `installateur` / `verificateur`) ; en dernier recours `interventions[].technicien.nom`. L'API liste expose ces noms via `intervenant_installation_nom` et `intervenant_verification_nom` (`DemandeResource`, relation `historiqueClotureTechnicien` chargée dans `DemandeController::index()`).
- **Pourquoi** : sur les anciennes demandes, `interventions.technicien_id` peut être resté sur le premier technicien (ex. installateur) alors que la vérification a été faite par un autre. L'historique reste la source fiable pour toutes les demandes, anciennes et nouvelles.

---

## Page Contact (idées, propositions, réclamations)

- **Accès** : tous les rôles sauf `installateur` et `verificateur` (route `/contact`, entrée « Contact » dans le pied du menu latéral, juste au-dessus de « Mise à jour » ; le compte tablette `signature_client` reste limité à son espace).
- **Contenu** : numéros `+212775504195` et `+212667650809` (liens `tel:`), e-mail `elhaddadtech@gmail.com` (lien `mailto:`), et formulaire (type : Idée / Proposition / Réclamation, sujet, message, téléphone optionnel). L'expéditeur (nom, rôle, e-mail du compte connecté) est joint automatiquement.
- **API** : `POST /api/contact` (`ContactController::send`) — valide et envoie l'e-mail `ContactMessageMail` vers `elhaddadtech@gmail.com` (Reply-To = e-mail de l'utilisateur). Aucun stockage en base. En cas d'échec SMTP, l'API renvoie `500` avec un message lisible.
- **Fichiers** : `front/src/pages/ContactPage.vue`, `backend/app/Http/Controllers/Api/ContactController.php`, `backend/app/Mail/ContactMessageMail.php`, `backend/resources/views/emails/contact-message.blade.php`.

---

## Corrections décembre 2026 (bugs signalés)

- **Rôle ADV** : la clé technique en base reste `dv` ; le libellé affiché est **ADV** (`UserResource::roleLabelFr`, alias `adv` accepté pour l’affichage). Les notifications destinées à l’ADV ciblent le rôle `dv` (`new_demande`, `demande_claimed`, `demande_completed`, rappels `notifications:send-reminders`).
- **Recherche demandes** : `GET /api/demandes?q=…` fonctionne (variable `$raw` transmise à la closure de recherche).
- **Renvoi pour signature client** : `statut_avant_renvoi_signature` est enregistré avant la sauvegarde de `wizard_metadata`, donc la re-signature restaure bien `validee` / `rejetee`.
- **Validation RTC automatique** (6 étapes conformes, `ValidationController::store`) : même comportement que la validation manuelle — purge des notifications de la demande et notification `validated` au créateur et à l’utilisateur affecté.
- **Paramètres de sauvegarde** : les champs Google chiffrés utilisent le cast `App\Casts\EncryptedOrNull` (une valeur chiffrée avec une ancienne `APP_KEY` est lue `null` au lieu de provoquer `The MAC is invalid.`). `POST /api/super-admin/backup-settings/test-mail` est autorisé par `RestrictSuperAdminScope`.
- **Compte super admin** : mot de passe réel `CenterAMH@2030` (connexion via `SUPER_ADMIN_EMAIL`).

---

## Licence MAC : durée de validité, verrouillage et alertes d'expiration

- **Configuration (super admin)** : page « Licence MAC » (`/license/admin`, onglet « Licence MAC & Sérial »), carte « Durée de Validité de la Licence ». Choix : Illimitée, Période d'essai 7 jours, 6 mois (180 jours), 1 an (365 jours), ou durée personnalisée (1 à 3650 jours). Bouton « Renouveler la période » pour redémarrer la durée depuis la date du jour. Champs API `license_days` (null = illimitée) et `renew` (booléen) sur `PUT /api/super-admin/license`.
- **Base** : `license_keys.license_days` (unsigned int nullable) et `license_keys.expires_at` (timestamp nullable), migration `2026_12_21_000003_add_expiry_to_license_keys.php`. `LicenseKey::isExpired()` et `LicenseKey::daysRemaining()` ; champs `is_expired`, `days_remaining`, `expires_at`, `license_days` dans la réponse API.
- **Calcul de la date** : quand la licence est activée (ou réactivée / renouvelée, ou quand la durée change), `expires_at = now() + license_days` et `activated_at = now()`. Sans changement de durée, la date existante est conservée. Une licence illimitée garde `expires_at = null`.
- **Verrouillage** : `SystemAccessGate::isConfigured()` exige `is_activated`, un sérial valide, la MAC de la machine, et `! isExpired()`. Une licence expirée renvoie `503 Système verrouillé` à la connexion (`AuthController::login`) et à toutes les API (`EnsureSystemAccessConfigured`), sauf pour le super admin (accès à la page Licence pour réactiver).
- **Notifications admin / ADV** : `App\Support\LicenseExpiryNotifier` crée des notifications `user_notifications` (types `license_expiry` / `license_expired`, `demande_id = null`) pour les utilisateurs actifs `admin` et `dv`. À J-15 (≤ 15 jours restants) : notification unique par période, envoyée par la commande planifiée `license:notify-expiry` (tous les jours à 08:00, `routes/console.php`). À J-7 (≤ 7 jours restants, ou licence expirée) : notification à chaque connexion (`AuthController::login`, jamais bloquante).
- **Tableau de bord et page Demandes** : `GET /api/dashboard/alerts` expose `licence` (`LicenseExpiryNotifier::buildStatus()` : `expires_at`, `is_expired`, `days_remaining`, `warning`, `critical`, `message`). `TableauBordPage.vue` et `DemandesPage.vue` affichent une bannière aux rôles `admin` / `dv` quand il reste 15 jours ou moins (ou licence expirée) : « La licence sera terminée le jj/mm/aaaa (dans X jours). Veuillez contacter l'équipe d'application pour l'activer de nouveau. » (ou « La licence a expiré le … Le système est verrouillé… »). Sur la page Demandes, l'alerte est rechargée à l'ouverture de la page (`onMounted` / `onActivated`).
- **Icônes notifications** : `license_expiry` (orange) et `license_expired` (rouge) dans `MainLayout.vue` ; le clic sur une notification de licence ne redirige pas vers les demandes.

---

*Dernière mise à jour : référence figée sur demande utilisateur — toute évolution ultérieure doit être explicite et reflétée ici.*
