<?php

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CauseRejetController;
use App\Http\Controllers\Api\DashboardAlertsController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\DemandeEnvoiDocumentsController;
use App\Http\Controllers\Api\DemandeLockController;
use App\Http\Controllers\Api\PublicDocumentController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\AdminChronoReferenceController;
use App\Http\Controllers\Api\AppTerrainSettingController;
use App\Http\Controllers\Api\AdminInterventionReportCacheController;
use App\Http\Controllers\Api\ChronoReferenceController;
use App\Http\Controllers\Api\BroadcastMessageController;
use App\Http\Controllers\Api\BackupAdminController;
use App\Http\Controllers\Api\CentreAssetController;
use App\Http\Controllers\Api\CentreConfigurationController;
use App\Http\Controllers\Api\ChronotachygrapheController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\DemandeController;
use App\Http\Controllers\Api\DemandeHistoriqueController;
use App\Http\Controllers\Api\DemandeMessageController;
use App\Http\Controllers\Api\DemandeMessengerController;
use App\Http\Controllers\Api\DemandeTypeController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\InterventionController;
use App\Http\Controllers\Api\AuthorizedDeviceController;
use App\Http\Controllers\Api\IpWhitelistController;
use App\Http\Controllers\Api\LicenseAdminController;
use App\Http\Controllers\Api\MaterielControleController;
use App\Http\Controllers\Api\MarquePneuController;
use App\Http\Controllers\Api\NotificationSoundController;
use App\Http\Controllers\Api\PhotoDocumentController;
use App\Http\Controllers\Api\PhotoVehiculeController;
use App\Http\Controllers\Api\PublicSignatureController;
use App\Http\Controllers\Api\SignatureMediaController;
use App\Http\Controllers\Api\SharedFileController;
use App\Http\Controllers\Api\QuestionControleController;
use App\Http\Controllers\Api\StatistiquesController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\UserNotificationController;
use App\Http\Controllers\Api\ValidationController;
use App\Http\Controllers\Api\VehiculeController;
use App\Http\Controllers\Api\WorkflowConfigController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);
Route::post('/login', [AuthController::class, 'login'])->middleware('device.guard');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::get('/user', [AuthController::class, 'user'])->middleware(['auth:sanctum', 'active.user', 'session.fresh', 'system.guard', 'super.scope']);
Route::get('centre-assets/{assetKey}/file', [CentreAssetController::class, 'file']);
Route::get('public/demande-types', [DemandeTypeController::class, 'publicList']);
Route::get('public/demandes/{demande}/documents/{type}', [PublicDocumentController::class, 'show'])
    ->middleware('signed')
    ->name('public.documents.show');
Route::get('photos-vehicule/{photoVehicule}/fichier', [PhotoVehiculeController::class, 'show']);

Route::middleware(['auth:sanctum', 'active.user', 'device.guard', 'session.fresh', 'system.guard', 'super.scope', 'signature.scope', 'presence', 'token.activity'])->group(function () {
    Route::patch('/user', [AuthController::class, 'updateProfile']);
    Route::put('/user/password', [AuthController::class, 'updatePassword']);
    Route::post('/user/signature', [AuthController::class, 'updateSignature']);
    Route::delete('/user/signature', [AuthController::class, 'clearSignature']);
    Route::get('signatures/fichier', [SignatureMediaController::class, 'show']);

    Route::get('clients/{client}/photos-documents', [ClientController::class, 'photosDocuments']);
    Route::post('clients/{client}/photos-documents', [PhotoDocumentController::class, 'storeForClient']);
    Route::apiResource('clients', ClientController::class);
    Route::get('vehicules/proprietaires', [VehiculeController::class, 'proprietaires']);
    Route::get('vehicules/wizard-pool', [VehiculeController::class, 'wizardPool']);
    Route::apiResource('vehicules', VehiculeController::class);
    Route::get('search', [SearchController::class, 'index']);
    Route::get('dashboard/alerts', [DashboardAlertsController::class, 'index']);
    Route::post('contact', [ContactController::class, 'send']);
    Route::get('audit-logs', [AuditLogController::class, 'index']);
    Route::apiResource('chronotachygraphes', ChronotachygrapheController::class);
    Route::post('demandes/creation-transactionnelle', [DemandeController::class, 'storeTransactionnel']);
    Route::get('demandes/{demande}/verrou', [DemandeLockController::class, 'show']);
    Route::post('demandes/{demande}/verrou', [DemandeLockController::class, 'acquire']);
    Route::delete('demandes/{demande}/verrou', [DemandeLockController::class, 'release']);
    Route::post('demandes/{demande}/envoyer-documents', [DemandeEnvoiDocumentsController::class, 'send']);
    Route::get('demandes-historique', [DemandeHistoriqueController::class, 'show']);
    Route::post('demandes-historique/{id}/restore', [DemandeHistoriqueController::class, 'restore']);
    Route::get('demandes/export/excel', [DemandeController::class, 'exportExcel']);
    Route::get('demandes/{demande}/ordre-service', [DemandeController::class, 'ordreService']);
    Route::get('demandes/{demande}/ordre-service/pdf', [DemandeController::class, 'ordreServicePdf']);
    Route::get('demandes/{demande}/rapport-verification', [DemandeController::class, 'rapportVerification']);
    Route::get('demandes/{demande}/rapport-verification/pdf', [DemandeController::class, 'rapportVerificationPdf']);
    Route::get('demandes/{demande}/fiche-installation', [DemandeController::class, 'ficheInstallation']);
    Route::get('demandes/{demande}/fiche-installation/pdf', [DemandeController::class, 'ficheInstallationPdf']);
    Route::get('demandes/{demande}/fiche-intervention-vp', [DemandeController::class, 'ficheInterventionVp']);
    Route::get('demandes/{demande}/fiche-intervention-vp/pdf', [DemandeController::class, 'ficheInterventionVpPdf']);
    Route::get('demandes/{demande}/fiche-intervention-vai', [DemandeController::class, 'ficheInterventionVai']);
    Route::get('demandes/{demande}/fiche-intervention-vai/pdf', [DemandeController::class, 'ficheInterventionVaiPdf']);
    Route::get('demandes/{demande}/certificat-installation-provisoire', [DemandeController::class, 'certificatInstallationProvisoire']);
    Route::get('demandes/{demande}/certificat-installation-provisoire/pdf', [DemandeController::class, 'certificatInstallationProvisoirePdf']);
    Route::get('demandes/{demande}/certificat-installation', [DemandeController::class, 'certificatInstallation']);
    Route::get('demandes/{demande}/certificat-installation/pdf', [DemandeController::class, 'certificatInstallationPdf']);
    Route::get('demandes/{demande}/certificat-verification-periodique', [DemandeController::class, 'certificatVerificationPeriodique']);
    Route::get('demandes/{demande}/certificat-verification-periodique/pdf', [DemandeController::class, 'certificatVerificationPeriodiquePdf']);
    Route::get('demandes/{demande}/plaquette-controle-vp', [DemandeController::class, 'plaquetteControleVp']);
    Route::get('demandes/{demande}/plaquette-controle-vp/html', [DemandeController::class, 'plaquetteControleVpHtml']);
    Route::get('demandes/{demande}/plaquette-installation', [DemandeController::class, 'plaquetteInstallation']);
    Route::get('demandes/{demande}/plaquette-installation/html', [DemandeController::class, 'plaquetteInstallationHtml']);
    Route::get('demandes/{demande}/rapport-demande-rejetee', [DemandeController::class, 'rapportDemandeRejetee']);
    Route::get('demandes/{demande}/rapport-demande-rejetee/pdf', [DemandeController::class, 'rapportDemandeRejeteePdf']);
    Route::get('demandes/{demande}/messagables', [MessageController::class, 'messagables']);
    Route::get('demandes/{demande}/messenger/auto-participants', [DemandeMessengerController::class, 'autoParticipants']);
    Route::post('demandes/{demande}/messenger/default-conversation', [DemandeMessengerController::class, 'ensureDefaultConversation']);
    Route::get('demandes/{demande}/demande-messages', [DemandeMessageController::class, 'index']);
    Route::post('demandes/{demande}/demande-messages', [DemandeMessageController::class, 'store']);
    Route::post('demandes/{demande}/demande-messages/lu', [DemandeMessageController::class, 'markRead']);
    Route::apiResource('demandes', DemandeController::class);

    Route::get('messages/unread-count', [MessageController::class, 'unreadCount']);
    Route::get('messages', [MessageController::class, 'index']);
    Route::post('messages', [MessageController::class, 'store']);
    Route::get('notifications/type-changes', [DemandeController::class, 'typeChangeNotifications']);
    Route::post('notifications/type-changes/{demande}/traitee', [DemandeController::class, 'markTypeChangeNotificationTreated']);
    Route::get('notifications/pending', [UserNotificationController::class, 'pending']);
    Route::get('notifications/unread-count', [UserNotificationController::class, 'unreadCount']);
    Route::post('notifications/{notification}/read', [UserNotificationController::class, 'markRead']);
    Route::post('notifications/read-all', [UserNotificationController::class, 'markAllRead']);
    Route::patch('messages/{message}/lu', [MessageController::class, 'markRead']);

    Route::get('conversations', [ConversationController::class, 'index']);
    Route::post('conversations', [ConversationController::class, 'store']);
    Route::post('conversations/prune', [ConversationController::class, 'prune']);
    Route::post('conversations/bulk-delete', [ConversationController::class, 'destroyMany']);
    Route::delete('conversations', [ConversationController::class, 'destroyAll']);
    Route::get('conversations/{conversation}', [ConversationController::class, 'show']);
    Route::post('conversations/{conversation}/delete', [ConversationController::class, 'destroy']);
    Route::delete('conversations/{conversation}', [ConversationController::class, 'destroy']);
    Route::post('conversations/{conversation}/messages', [ConversationController::class, 'storeMessage']);
    Route::post('conversations/{conversation}/read', [ConversationController::class, 'markRead']);
    Route::post('conversations/{conversation}/participants', [ConversationController::class, 'addParticipants']);

    Route::get('broadcast-messages', [BroadcastMessageController::class, 'index']);
    Route::post('broadcast-messages', [BroadcastMessageController::class, 'store']);
    Route::post('broadcast-messages/bulk-delete', [BroadcastMessageController::class, 'destroyMany']);
    Route::post('broadcast-messages/{broadcastMessage}/delete', [BroadcastMessageController::class, 'destroy']);
    Route::delete('broadcast-messages/{broadcastMessage}', [BroadcastMessageController::class, 'destroy']);
    Route::post('broadcast-messages/{broadcastMessage}/read', [BroadcastMessageController::class, 'markRead']);

    Route::post('demandes/{demande}/assigner', [DemandeController::class, 'assigner']);
    Route::post('demandes/{demande}/prendre', [DemandeController::class, 'prendre']);
    Route::post('demandes/{demande}/soumettre-rts', [DemandeController::class, 'soumettreRts']);
    Route::post('demandes/{demande}/valider', [DemandeController::class, 'valider']);
    Route::post('demandes/{demande}/rejeter', [DemandeController::class, 'rejeter']);
    Route::post('demandes/{demande}/signature-client/reset', [DemandeController::class, 'resetClientSignature']);
    Route::post('demandes/{demande}/signature-client/reset-signature-only', [DemandeController::class, 'resetClientSignatureOnly']);
    Route::post('demandes/{demande}/signature-client', [DemandeController::class, 'storeClientSignature']);
    Route::post('demandes/{demande}/reaffecter', [DemandeController::class, 'reaffecter']);
    Route::post('demandes/{demande}/decliner-affectation', [DemandeController::class, 'declinerAffectationTechnicien']);
    Route::post('demandes/{demande}/marquer-non-conforme', [DemandeController::class, 'marquerNonConformeTerrain']);
    Route::post('demandes/{demande}/annuler-affectation', [DemandeController::class, 'annulerAffectationManager']);
    Route::post('demandes/{demande}/annuler-affectation-rtc', [DemandeController::class, 'annulerAffectationRtc']);
    Route::patch('demandes/{demande}/change-type', [DemandeController::class, 'changeType']);

    Route::post('demandes/{demande}/documents', [PhotoDocumentController::class, 'store']);
    Route::get('photos-documents/{photoDocument}/fichier', [PhotoDocumentController::class, 'showFile']);
    Route::delete('photos-documents/{photoDocument}', [PhotoDocumentController::class, 'destroy']);

    Route::post('demandes/{demande}/validations', [ValidationController::class, 'store']);
    Route::prefix('public-signature')->middleware('role:signature_client')->group(function () {
        Route::get('me', [PublicSignatureController::class, 'me']);
        Route::get('demandes/{demande}', [PublicSignatureController::class, 'show']);
        Route::post('demandes/{demande}', [PublicSignatureController::class, 'store']);
    });

    Route::get('interventions/{intervention}', [InterventionController::class, 'show']);
    Route::put('interventions/{intervention}', [InterventionController::class, 'update']);
    Route::post('interventions/{intervention}/terminer', [InterventionController::class, 'terminer']);
    Route::post('interventions/{intervention}/rejeter-demande', [InterventionController::class, 'rejeterDemande']);
    Route::post('interventions/{intervention}/renvoyer-test-1000m', [InterventionController::class, 'renvoyerTest1000m']);
    Route::post('interventions/{intervention}/photos', [PhotoVehiculeController::class, 'store']);
    Route::delete('photos-vehicule/{photoVehicule}', [PhotoVehiculeController::class, 'destroy']);

    Route::get('chrono-references', [ChronoReferenceController::class, 'index']);
    Route::get('app-settings/terrain', [AppTerrainSettingController::class, 'show']);
    Route::get('shared-files', [SharedFileController::class, 'index']);

    Route::get('questions', [QuestionControleController::class, 'index']);
    Route::get('materiels', [MaterielControleController::class, 'index']);
    Route::get('marques-pneu', [MarquePneuController::class, 'index']);

    Route::get('statistiques/dv', [StatistiquesController::class, 'dv']);
    Route::get('statistiques/admin', [StatistiquesController::class, 'admin']);
    Route::get('statistiques/technicien', [StatistiquesController::class, 'technicien']);
    Route::get('statistiques/rts', [StatistiquesController::class, 'rts']);
    Route::get('statistiques/delais', [StatistiquesController::class, 'delais']);

    Route::apiResource('utilisateurs', UserController::class);
    Route::post('utilisateurs/{utilisateur}/reinitialiser-mot-de-passe', [UserController::class, 'resetPassword']);

    Route::middleware('super.admin')->prefix('super-admin')->group(function () {
        Route::get('license', [LicenseAdminController::class, 'show']);
        Route::put('license', [LicenseAdminController::class, 'upsert']);
        Route::post('license/generate-serial', [LicenseAdminController::class, 'generateSerial']);
        Route::get('detected-ip', [LicenseAdminController::class, 'detectedIp']);
        Route::get('questions', [QuestionControleController::class, 'index']);
        Route::put('questions/{question}', [QuestionControleController::class, 'update']);

        Route::get('app-settings/terrain', [AppTerrainSettingController::class, 'show']);
        Route::put('app-settings/terrain', [AppTerrainSettingController::class, 'update']);
        Route::get('centre-configuration', [CentreConfigurationController::class, 'show']);
        Route::put('centre-configuration', [CentreConfigurationController::class, 'update']);
        Route::get('centre-assets', [CentreAssetController::class, 'index']);
        Route::post('centre-assets/{assetKey}', [CentreAssetController::class, 'update']);
        Route::get('centre-assets/{assetKey}/download', [CentreAssetController::class, 'download']);
        Route::get('backup-settings', [BackupAdminController::class, 'show']);
        Route::post('backup-settings', [BackupAdminController::class, 'update']);
        Route::post('backup-settings/test-drive', [BackupAdminController::class, 'testDrive']);
        Route::post('backup-settings/test-db-path', [BackupAdminController::class, 'testAutoDbPath']);
Route::post('backup-settings/test-mail', [BackupAdminController::class, 'testMail']);
        Route::post('backup-settings/clear-key', [BackupAdminController::class, 'clearKey']);
        Route::get('backup-runs', [BackupAdminController::class, 'runs']);
        Route::post('backup-runs/manual', [BackupAdminController::class, 'runManual']);
        Route::post('backup-runs/manual-local', [BackupAdminController::class, 'runManualLocal']);
        Route::post('backup-runs/manual-db', [BackupAdminController::class, 'runManualDb']);
        Route::get('backup-runs/{backupRun}/download', [BackupAdminController::class, 'downloadRun']);
        Route::post('backup-runs/{backupRun}/test-restore', [BackupAdminController::class, 'testRestore']);
        Route::delete('backup-runs/{backupRun}', [BackupAdminController::class, 'destroyRun']);

        Route::get('ip-whitelist', [IpWhitelistController::class, 'index']);
        Route::get('ip-whitelist/discover', [IpWhitelistController::class, 'discover']);
        Route::post('ip-whitelist', [IpWhitelistController::class, 'store']);
        Route::post('ip-whitelist/bulk-store', [IpWhitelistController::class, 'storeMany']);
        Route::put('ip-whitelist/{ipWhitelistEntry}', [IpWhitelistController::class, 'update']);
        Route::delete('ip-whitelist/{ipWhitelistEntry}', [IpWhitelistController::class, 'destroy']);

        Route::get('authorized-devices', [AuthorizedDeviceController::class, 'index']);
                 Route::post('authorized-devices/toggle', [AuthorizedDeviceController::class, 'toggleFiltering']);
         Route::post('authorized-devices/latest-version', [AuthorizedDeviceController::class, 'updateLatestVersion']);
        Route::post('authorized-devices/authorize-uuid', [AuthorizedDeviceController::class, 'authorizeByUuid']);
        Route::post('authorized-devices/{device}/authorize', [AuthorizedDeviceController::class, 'authorizeDevice']);
        Route::post('authorized-devices/{device}/block', [AuthorizedDeviceController::class, 'blockDevice']);
        Route::delete('authorized-devices/{device}', [AuthorizedDeviceController::class, 'destroy']);

        Route::get('notification-sound', [NotificationSoundController::class, 'show']);
        Route::post('notification-sound', [NotificationSoundController::class, 'upload']);
    });

    Route::prefix('monitoring')->group(function () {
        Route::get('users', [\App\Http\Controllers\Api\UserMonitoringController::class, 'index']);
        Route::get('detected-ip', [\App\Http\Controllers\Api\UserMonitoringController::class, 'detectedIp']);
        Route::post('force-disconnect/{userId}', [\App\Http\Controllers\Api\UserMonitoringController::class, 'forceDisconnect']);
    });

    Route::prefix('admin')->group(function () {
        Route::post('questions/reorder', [QuestionControleController::class, 'reorder']);
        Route::apiResource('questions', QuestionControleController::class);

        Route::apiResource('materiels-controle', MaterielControleController::class)->parameters([
            'materiels-controle' => 'materielControle',
        ]);

        Route::apiResource('marques-pneu', MarquePneuController::class)->parameters([
            'marques-pneu' => 'marquePneu',
        ]);
        Route::post('marques-pneu/reorder', [MarquePneuController::class, 'reorder']);

        Route::apiResource('causes-rejet', CauseRejetController::class)->parameters([
            'causes-rejet' => 'causeRejet',
        ]);

        Route::post('workflow-configs/reorder', [WorkflowConfigController::class, 'reorder']);
        Route::apiResource('workflow-configs', WorkflowConfigController::class)->parameters([
            'workflow-configs' => 'workflowConfig',
        ]);

        Route::get('demande-types', [DemandeTypeController::class, 'index']);
        Route::patch('demande-types/{demandeType}', [DemandeTypeController::class, 'update']);

        Route::put('app-settings/terrain', [AppTerrainSettingController::class, 'update']);

        Route::get('chrono-references/manage', [AdminChronoReferenceController::class, 'manage']);
        Route::post('chrono-marques', [AdminChronoReferenceController::class, 'storeMarque']);
        Route::put('chrono-marques/{chrono_marque}', [AdminChronoReferenceController::class, 'updateMarque']);
        Route::delete('chrono-marques/{chrono_marque}', [AdminChronoReferenceController::class, 'destroyMarque']);
        Route::post('chrono-marques/reorder', [AdminChronoReferenceController::class, 'reorderMarques']);
        Route::post('chrono-marque-options', [AdminChronoReferenceController::class, 'storeOption']);
        Route::put('chrono-marque-options/{chrono_marque_option}', [AdminChronoReferenceController::class, 'updateOption']);
        Route::delete('chrono-marque-options/{chrono_marque_option}', [AdminChronoReferenceController::class, 'destroyOption']);
        Route::post('chrono-marque-options/reorder', [AdminChronoReferenceController::class, 'reorderOptions']);
        Route::post('chrono-v-max-options', [AdminChronoReferenceController::class, 'storeVmax']);
        Route::put('chrono-v-max-options/{chrono_v_max_option}', [AdminChronoReferenceController::class, 'updateVmax']);
        Route::delete('chrono-v-max-options/{chrono_v_max_option}', [AdminChronoReferenceController::class, 'destroyVmax']);
        Route::post('chrono-v-max-options/reorder', [AdminChronoReferenceController::class, 'reorderVmax']);

        Route::post('intervention-reports/clear-cache', [AdminInterventionReportCacheController::class, 'clear']);
    });
});

// Polling natif Android : même charge utile que /notifications/pending, mais sans
// le middleware `presence` (ne pas marquer l'utilisateur en ligne quand le téléphone
// interroge l'API en arrière-plan).
Route::middleware([
    'auth:sanctum',
    'active.user',
    'device.guard',
    'session.fresh',
    'system.guard',
    'super.scope',
    'signature.scope',
    'token.activity',
])->get('notifications/background', [UserNotificationController::class, 'background']);
