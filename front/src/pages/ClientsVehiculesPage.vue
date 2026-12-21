<template>
  <div class="cv-page">
    <!-- En-tête de la page -->
    <div class="row items-center justify-between q-mb-md flex-wrap q-gutter-y-sm">
      <div class="row items-center q-gutter-sm">
        <q-avatar color="primary" text-color="white" icon="groups" size="42px" class="header-avatar" />
        <div>
          <div class="text-h6 text-weight-bold page-title">Clients &amp; Véhicules</div>
          <div class="text-caption text-secondary">
            Gestion du parc clients, cartes grises et véhicules associés
          </div>
        </div>
      </div>

      <div class="row items-center q-gutter-sm">
        <q-btn
          flat
          round
          dense
          color="primary"
          icon="refresh"
          :loading="loading"
          class="action-refresh-btn"
          @click="refreshData"
        >
          <q-tooltip>Actualiser la liste</q-tooltip>
        </q-btn>
        <q-btn
          color="primary"
          icon="person_add"
          label="Nouveau client"
          no-caps
          class="add-client-btn"
          @click="openClientModal(null)"
        >
          <q-tooltip>Créer une nouvelle fiche client</q-tooltip>
        </q-btn>
      </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="row q-col-gutter-sm q-mb-md">
      <div class="col-6 col-md-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-py-sm q-px-md row items-center justify-between">
            <div>
              <div class="kpi-label">Total Clients</div>
              <div class="kpi-value text-primary">{{ pagination.rowsNumber || rows.length }}</div>
            </div>
            <q-avatar color="primary" text-color="white" icon="groups" size="36px" class="kpi-icon" />
          </q-card-section>
        </q-card>
      </div>

      <div class="col-6 col-md-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-py-sm q-px-md row items-center justify-between">
            <div>
              <div class="kpi-label">Parc Véhicules</div>
              <div class="kpi-value text-info">{{ totalVehiculesCount }}</div>
            </div>
            <q-avatar color="info" text-color="white" icon="directions_car" size="36px" class="kpi-icon" />
          </q-card-section>
        </q-card>
      </div>

      <div class="col-6 col-md-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-py-sm q-px-md row items-center justify-between">
            <div>
              <div class="kpi-label">Total Demandes</div>
              <div class="kpi-value text-positive">{{ totalDemandesCount }}</div>
            </div>
            <q-avatar color="positive" text-color="white" icon="assignment" size="36px" class="kpi-icon" />
          </q-card-section>
        </q-card>
      </div>

      <div class="col-6 col-md-3">
        <q-card flat bordered class="kpi-card">
          <q-card-section class="q-py-sm q-px-md row items-center justify-between">
            <div>
              <div class="kpi-label">Avec Véhicules</div>
              <div class="kpi-value text-amber-9">{{ clientsWithVehiculesCount }}</div>
            </div>
            <q-avatar color="warning" text-color="white" icon="verified" size="36px" class="kpi-icon" />
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Filter & Search Bar -->
    <q-card flat bordered class="cv-filter-card q-mb-md">
      <q-card-section class="q-py-sm q-px-md">
        <div class="row items-center justify-between q-col-gutter-sm">
          <div class="col-12 col-md-7 col-lg-6">
            <q-input
              v-model="search"
              dense
              outlined
              clearable
              placeholder="Rechercher par nom, ICE, CIN, contact, immat., châssis…"
              debounce="300"
              class="cv-search-input"
              @update:model-value="onSearchChange"
            >
              <template #prepend>
                <q-icon name="search" color="grey-6" aria-hidden="true" />
              </template>
            </q-input>
          </div>

          <div class="col-auto row items-center q-gutter-sm">
            <q-badge color="grey-3" text-color="grey-9" class="q-pa-xs q-px-sm text-caption result-count-badge">
              {{ pagination.rowsNumber || rows.length }} client(s) au total
            </q-badge>
            <q-btn
              v-if="search"
              flat
              dense
              color="negative"
              size="sm"
              icon="clear"
              label="Effacer le filtre"
              no-caps
              @click="clearSearch"
            />
          </div>
        </div>
      </q-card-section>
    </q-card>

    <q-inner-loading :showing="loading && !rows.length" color="primary" />

    <!-- Liste des clients sous forme de cartes élégantes -->
    <div v-if="rows.length" class="column q-gutter-md">
      <q-card
        v-for="client in rows"
        :key="client.id"
        flat
        bordered
        class="cv-card"
      >
        <!-- En-tête de la fiche client -->
        <q-card-section class="cv-card__head">
          <div class="row items-start justify-between q-col-gutter-sm">
            <!-- Informations principales client -->
            <div class="col-12 col-md-8">
              <div class="row items-center q-gutter-sm flex-wrap">
                <!-- Avatar avec initiales -->
                <q-avatar size="40px" color="primary" text-color="white" class="client-avatar">
                  {{ clientInitials(client) }}
                </q-avatar>

                <div>
                  <div class="row items-center q-gutter-xs flex-wrap">
                    <span class="text-subtitle1 text-weight-bolder cv-client-name">
                      {{ (client.nom || '').trim() || 'Client sans nom' }}
                    </span>

                    <!-- Téléphone mis en valeur directement dans l'en-tête -->
                    <a
                      v-if="(client.telephone || '').trim()"
                      :href="'tel:' + client.telephone"
                      class="phone-badge-link q-ml-xs"
                    >
                      <q-badge color="positive" class="client-phone-badge q-py-xs q-px-sm">
                        <q-icon name="phone" size="13px" class="q-mr-xs" />
                        <span>{{ formatPhone(client.telephone) }}</span>
                      </q-badge>
                      <q-tooltip>Appeler : {{ client.telephone }}</q-tooltip>
                    </a>
                    <q-badge v-else color="grey-3" text-color="grey-7" class="q-ml-xs doc-badge q-py-xs q-px-sm">
                      <q-icon name="phone_disabled" size="12px" class="q-mr-xs" />
                      <span>Sans tél</span>
                    </q-badge>

                    <!-- Badges ICE / CIN -->
                    <q-badge v-if="client.ice" color="primary" outline class="q-ml-xs doc-badge">
                      ICE: {{ client.ice }}
                    </q-badge>
                    <q-badge v-if="client.cin" color="secondary" outline class="q-ml-xs doc-badge">
                      CIN: {{ client.cin }}
                    </q-badge>
                  </div>

                  <!-- Propriétaire carte grise si différent du nom client -->
                  <div v-if="proprietaireDifferFromNom(client)" class="text-caption text-grey-7 q-mt-xs">
                    <q-icon name="person_outline" size="14px" />
                    Propriétaire carte grise : <strong class="cv-up">{{ proprietaireClientCardLabel(client) }}</strong>
                  </div>
                </div>
              </div>

              <!-- Coordonnées et contacts -->
              <div class="row items-center q-gutter-x-md q-gutter-y-xs q-mt-sm text-caption text-secondary flex-wrap">
                <div v-if="(client.telephone || '').trim()" class="row items-center q-gutter-xs">
                  <q-icon name="phone" size="15px" color="positive" />
                  <a :href="'tel:' + client.telephone" class="text-weight-bold text-primary text-decoration-none">
                    {{ formatPhone(client.telephone) }}
                  </a>
                </div>
                <div v-if="emailLine(client)" class="row items-center q-gutter-xs">
                  <q-icon name="email" size="15px" color="info" />
                  <span>{{ emailLine(client) }}</span>
                </div>
                <div v-if="client.contact_personne" class="row items-center q-gutter-xs">
                  <q-icon name="badge" size="15px" color="secondary" />
                  <span>Contact : {{ client.contact_personne }}</span>
                </div>
                <div v-if="adresseLine(client)" class="row items-center q-gutter-xs">
                  <q-icon name="place" size="15px" color="negative" />
                  <span>{{ adresseLine(client) }}</span>
                </div>
              </div>
            </div>

            <!-- Stats et Boutons d'action -->
            <div class="col-12 col-md-4 row items-center justify-end q-gutter-sm">
              <div class="row items-center q-gutter-xs">
                <q-chip dense outline color="primary" icon="directions_car" size="sm" class="stat-chip">
                  {{ countLabel(getUniqueVehicules(client.vehicules).length, 'véhicule', 'véhicules') }}
                </q-chip>
                <q-chip dense outline color="positive" icon="assignment" size="sm" class="stat-chip">
                  {{ countLabel(client.demandes_count, 'demande', 'demandes') }}
                </q-chip>
              </div>

              <div class="row items-center q-gutter-xs">
                <q-btn
                  dense
                  flat
                  round
                  icon="add_circle"
                  color="positive"
                  @click="openVehiculeModal(null, client.id)"
                >
                  <q-tooltip>Ajouter un véhicule à ce client</q-tooltip>
                </q-btn>
                <q-btn
                  dense
                  flat
                  round
                  icon="edit"
                  color="primary"
                  @click="openClientModal(client)"
                >
                  <q-tooltip>Modifier la fiche client</q-tooltip>
                </q-btn>
                <q-btn
                  dense
                  flat
                  round
                  icon="delete_outline"
                  color="negative"
                  @click="confirmRemoveClient(client)"
                >
                  <q-tooltip>Supprimer ce client</q-tooltip>
                </q-btn>
              </div>
            </div>
          </div>
        </q-card-section>

        <q-separator />

        <!-- Tableau des véhicules associés -->
        <q-card-section class="q-pa-none">
          <template v-if="getUniqueVehicules(client.vehicules).length">
          <div v-if="!isMobile" class="cv-table-wrapper">
            <q-markup-table
              flat
              dense
              class="cv-veh-table"
              wrap-cells
            >
              <thead>
                <tr>
                  <th class="text-left">Immatriculation</th>
                  <th class="text-left">Marque &amp; Modèle</th>
                  <th class="text-left">Propriétaire</th>
                  <th class="text-left">N° Châssis (VIN)</th>
                  <th class="text-left">Date MEC</th>
                  <th class="text-left">Kilométrage</th>
                  <th class="text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="v in getUniqueVehicules(client.vehicules)" :key="v.id" class="cv-veh-row">
                  <td>
                    <div class="immat-badge">
                      {{ (v.immatriculation || '').trim() || '—' }}
                    </div>
                  </td>
                  <td>
                    <div class="text-weight-bold cv-up">{{ v.marque || '—' }}</div>
                    <div v-if="v.type_vehicule" class="text-caption text-grey-6">{{ v.type_vehicule }}</div>
                  </td>
                  <td class="cv-up">{{ (v.proprietaire || '').trim() || '—' }}</td>
                  <td>
                    <span class="text-caption chassis-code">{{ v.numero_chassis || '—' }}</span>
                  </td>
                  <td>
                    <span v-if="v.date_mec" class="row items-center no-wrap q-gutter-xs text-caption">
                      <q-icon name="calendar_today" size="13px" color="grey-6" />
                      <span>{{ formatMec(v.date_mec) }}</span>
                    </span>
                    <span v-else class="text-grey-5">—</span>
                  </td>
                  <td>
                    <span v-if="v.kilometrage_actuel != null" class="row items-center no-wrap q-gutter-xs text-caption">
                      <q-icon name="speed" size="13px" color="grey-6" />
                      <span>{{ formatKilometrage(v.kilometrage_actuel) }}</span>
                    </span>
                    <span v-else class="text-grey-5">—</span>
                  </td>
                  <td class="text-right">
                    <q-btn
                      dense
                      flat
                      round
                      icon="edit"
                      color="primary"
                      size="sm"
                      @click="openVehiculeModal(v, client.id)"
                    >
                      <q-tooltip>Modifier ce véhicule</q-tooltip>
                    </q-btn>
                    <q-btn
                      dense
                      flat
                      round
                      icon="delete_outline"
                      color="negative"
                      size="sm"
                      @click="confirmRemoveVehicule(v, client)"
                    >
                      <q-tooltip>Supprimer ce véhicule</q-tooltip>
                    </q-btn>
                  </td>
                </tr>
              </tbody>
            </q-markup-table>
          </div>

          <!-- Mobile / tablette : véhicules en cartes -->
          <div v-else class="cv-veh-cards">
            <div v-for="v in getUniqueVehicules(client.vehicules)" :key="v.id" class="cv-veh-card">
              <div class="row items-center justify-between q-gutter-xs q-mb-xs">
                <div class="immat-badge">{{ (v.immatriculation || '').trim() || '—' }}</div>
                <div class="row items-center no-wrap">
                  <q-btn dense flat round icon="edit" color="primary" size="sm" @click="openVehiculeModal(v, client.id)">
                    <q-tooltip>Modifier ce véhicule</q-tooltip>
                  </q-btn>
                  <q-btn dense flat round icon="delete_outline" color="negative" size="sm" @click="confirmRemoveVehicule(v, client)">
                    <q-tooltip>Supprimer ce véhicule</q-tooltip>
                  </q-btn>
                </div>
              </div>
              <div class="text-weight-bold cv-up">{{ v.marque || '—' }}</div>
              <div v-if="v.type_vehicule" class="text-caption text-grey-6 q-mb-xs">{{ v.type_vehicule }}</div>
              <div class="text-caption q-mb-xs">
                <q-icon name="person_outline" size="14px" color="grey-6" class="q-mr-xs" />
                <span class="cv-up">{{ (v.proprietaire || '').trim() || '—' }}</span>
              </div>
              <div class="text-caption q-mb-xs">
                <q-icon name="tag" size="14px" color="grey-6" class="q-mr-xs" />
                <span class="chassis-code">{{ v.numero_chassis || '—' }}</span>
              </div>
              <div class="row items-center q-gutter-md flex-wrap text-caption">
                <span v-if="v.date_mec" class="row items-center no-wrap q-gutter-xs">
                  <q-icon name="calendar_today" size="13px" color="grey-6" />
                  <span>{{ formatMec(v.date_mec) }}</span>
                </span>
                <span v-if="v.kilometrage_actuel != null" class="row items-center no-wrap q-gutter-xs">
                  <q-icon name="speed" size="13px" color="grey-6" />
                  <span>{{ formatKilometrage(v.kilometrage_actuel) }}</span>
                </span>
              </div>
            </div>
          </div>
          </template>

          <!-- État quand aucun véhicule pour ce client -->
          <div v-else class="empty-vehicules-box q-pa-md text-center">
            <q-icon name="directions_car_filled" size="30px" color="grey-5" class="q-mb-xs" />
            <div class="text-caption text-grey-6">Aucun véhicule rattaché à ce client</div>
            <q-btn
              flat
              dense
              no-caps
              color="primary"
              icon="add"
              label="Ajouter un véhicule"
              size="sm"
              class="q-mt-xs"
              @click="openVehiculeModal(null, client.id)"
            />
          </div>
        </q-card-section>
      </q-card>
    </div>

    <!-- État aucun résultat après recherche -->
    <div v-if="!rows.length && !loading" class="cv-empty-state q-pa-xl text-center">
      <q-avatar size="64px" color="grey-3" text-color="grey-7" icon="search_off" class="q-mb-md" />
      <div class="text-h6 text-weight-bold">Aucun client trouvé</div>
      <div class="text-caption text-secondary q-mb-md">
        {{ search ? `Aucun résultat pour « ${search} »` : "Aucun client n'est encore enregistré dans la base." }}
      </div>
      <q-btn
        v-if="search"
        flat
        color="primary"
        icon="clear"
        label="Réinitialiser la recherche"
        no-caps
        @click="clearSearch"
      />
      <q-btn
        v-else
        color="primary"
        icon="add"
        label="Créer le premier client"
        no-caps
        @click="openClientModal(null)"
      />
    </div>

    <!-- Pagination améliorée -->
    <div v-if="rows.length" class="row items-center justify-between q-mt-lg q-px-sm cv-pagination-wrapper">
      <div class="text-caption text-secondary">
        Affichage de <strong>{{ rows.length }}</strong> client(s) sur un total de <strong>{{ pagination.rowsNumber || rows.length }}</strong>
      </div>
      <div class="row items-center q-gutter-sm">
        <q-btn
          flat
          dense
          icon="chevron_left"
          label="Précédent"
          no-caps
          :disable="pagination.page <= 1"
          @click="goPage(pagination.page - 1)"
        />
        <q-badge color="primary" text-color="white" class="q-py-xs q-px-sm text-weight-bold">
          Page {{ pagination.page }} / {{ totalPages }}
        </q-badge>
        <q-btn
          flat
          dense
          icon-right="chevron_right"
          label="Suivant"
          no-caps
          :disable="pagination.page >= totalPages"
          @click="goPage(pagination.page + 1)"
        />
      </div>
    </div>

    <!-- Modal Formulaire Client -->
    <ModalForm
      v-model="clientModal"
      :title="clientEditId ? 'Modifier la fiche client' : 'Nouveau client'"
      @submit="saveClient"
      :loading="clientSaving"
    >
      <div class="row q-col-gutter-sm">
        <div class="col-12">
          <q-input
            v-model="clientForm.nom"
            outlined
            dense
            label="Nom ou Raison Sociale *"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="business" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12 col-sm-6">
          <q-input
            v-model="clientForm.ice"
            outlined
            dense
            label="Identifiant Commun de l'Entreprise (ICE)"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="fingerprint" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12 col-sm-6">
          <q-input
            v-model="clientForm.cin"
            outlined
            dense
            label="N° Carte Nationale (CIN)"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="badge" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12 col-sm-6">
          <q-input
            v-model="clientForm.telephone"
            outlined
            dense
            label="Téléphone"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="phone" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12 col-sm-6">
          <q-input
            v-model="clientForm.email"
            outlined
            dense
            label="Adresse Email"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="email" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12">
          <q-input
            v-model="clientForm.contact_personne"
            outlined
            dense
            label="Personne de contact"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="person" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12">
          <q-input
            v-model="clientForm.adresse"
            outlined
            dense
            type="textarea"
            autogrow
            label="Adresse complète"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="place" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>
      </div>

      <q-separator class="q-my-md" />

      <div class="row items-center q-gutter-xs q-mb-xs">
        <q-icon name="description" color="primary" size="20px" />
        <div class="text-subtitle2 text-weight-bold">Carte grise (dossier client)</div>
      </div>
      <div class="text-caption text-grey-7 q-mb-sm">
        Optionnel — jusqu’à 2 photos partagées avec les véhicules de ce client. Envoyées à l’enregistrement.
      </div>

      <template v-if="clientEditId">
        <q-linear-progress v-if="clientCarteLoading" indeterminate color="primary" size="4px" class="q-mb-sm" />
        <div v-else-if="clientCarteDocs.length" class="row q-col-gutter-sm q-mb-md">
          <div v-for="doc in clientCarteDocs" :key="doc.id" class="col-6 col-sm-4">
            <PhotoDocumentPreviewCard
              :preview-url="clientCartePreviewUrl(doc.id)"
              :loading="clientCarteLoading"
              :error-message="clientCartePreviewError(doc.id)"
            >
              <template #actions>
                <q-btn flat dense color="negative" icon="delete" label="Retirer" no-caps @click="confirmDeleteClientCarte(doc)" />
              </template>
            </PhotoDocumentPreviewCard>
          </div>
        </div>
      </template>

      <PhotoPairUploader
        v-model="clientCarteGrisePair"
        optional
        label-prefix="Ajouter carte grise"
        caption="1 ou 2 images (20 Mo max chacune), avec « Enregistrer »."
      />
    </ModalForm>

    <!-- Modal Formulaire Véhicule -->
    <ModalForm
      v-model="vehiculeModal"
      :title="vehiculeEditId ? 'Modifier le véhicule' : 'Nouveau véhicule'"
      @submit="saveVehicule"
      :loading="vehiculeSaving"
    >
      <div class="row q-col-gutter-sm">
        <div class="col-12">
          <q-select
            v-model="vehiculeForm.client_id"
            :options="clientOptionsForSelect"
            option-value="id"
            option-label="nom"
            emit-value
            map-options
            outlined
            dense
            label="Client associé *"
            class="q-mb-sm"
            :disable="!!vehiculeClientIdLocked"
          >
            <template #prepend>
              <q-icon name="business" size="18px" color="grey-6" />
            </template>
          </q-select>
        </div>

        <div class="col-12 col-sm-6">
          <q-input
            v-model="vehiculeForm.immatriculation"
            outlined
            dense
            label="Immatriculation"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="pin" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12 col-sm-6">
          <q-input
            v-model="vehiculeForm.numero_chassis"
            outlined
            dense
            label="N° châssis (VIN)"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="qr_code" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12 col-sm-6">
          <q-input
            v-model="vehiculeForm.marque"
            outlined
            dense
            label="Marque"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="directions_car" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12 col-sm-6">
          <q-input
            v-model="vehiculeForm.type_vehicule"
            outlined
            dense
            label="Type de véhicule"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="category" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12 col-sm-6">
          <AppDateField v-model="vehiculeForm.date_mec" label="Date MEC (Mise en circulation)" class="q-mb-sm" />
        </div>

        <div class="col-12 col-sm-6">
          <q-input
            v-model.number="vehiculeForm.kilometrage_actuel"
            type="number"
            outlined
            dense
            label="Kilométrage actuel (km)"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="speed" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>

        <div class="col-12">
          <q-input
            v-model="vehiculeForm.proprietaire"
            outlined
            dense
            label="Propriétaire (mention carte grise)"
            class="q-mb-sm"
          >
            <template #prepend>
              <q-icon name="person_outline" size="18px" color="grey-6" />
            </template>
          </q-input>
        </div>
      </div>

      <q-separator class="q-my-md" />

      <template v-if="vehiculeForm.client_id">
        <div class="row items-center q-gutter-xs q-mb-xs">
          <q-icon name="description" color="primary" size="20px" />
          <div class="text-subtitle2 text-weight-bold">Carte grise (dossier client)</div>
        </div>
        <div class="text-caption text-grey-7 q-mb-sm">
          Jusqu’à 2 photos enregistrées pour ce client — partagées entre ses véhicules. Téléversement à l’enregistrement.
        </div>
        <q-linear-progress v-if="carteLoading" indeterminate color="primary" size="4px" class="q-mb-sm" />
        <div v-else-if="carteDocs.length" class="row q-col-gutter-sm q-mb-md">
          <div v-for="doc in carteDocs" :key="doc.id" class="col-6 col-sm-4">
            <PhotoDocumentPreviewCard
              :preview-url="vehiculeCartePreviewUrl(doc.id)"
              :loading="carteLoading"
              :error-message="vehiculeCartePreviewError(doc.id)"
            >
              <template #actions>
                <q-btn flat dense color="negative" icon="delete" label="Retirer" no-caps @click="confirmDeleteCarte(doc)" />
              </template>
            </PhotoDocumentPreviewCard>
          </div>
        </div>
        <PhotoPairUploader
          v-model="carteGrisePair"
          optional
          label-prefix="Ajouter carte grise"
          caption="Optionnel — 1 ou 2 images (20 Mo max chacune), envoyées avec « Enregistrer »."
        />
      </template>
      <q-banner v-else dense rounded class="bg-grey-3 text-grey-8">
        Choisissez un client pour associer la carte grise.
      </q-banner>
    </ModalForm>
  </div>
</template>

<script setup>
import { ref, watchEffect, computed, defineAsyncComponent, watch, onBeforeUnmount } from 'vue'
import { useRoute } from 'vue-router'
import { useQuery, useQueryClient } from '@tanstack/vue-query'
import { useQuasar } from 'quasar'
import http from '../api/http'
import { useNotificationStore } from '../stores/notification'
import { useDataRefreshListener } from '../composables/useDataRefreshListener'
import { usePhotoDocumentPreviews } from '../composables/usePhotoDocumentPreviews'
import AppDateField from '../components/ui/AppDateField.vue'
import PhotoPairUploader from '../components/ui/PhotoPairUploader.vue'
import PhotoDocumentPreviewCard from '../components/ui/PhotoDocumentPreviewCard.vue'
import LazyModalLoader from '../components/ui/LazyModalLoader.vue'

const ModalForm = defineAsyncComponent({
  loader: () => import('../components/ui/ModalForm.vue'),
  delay: 0,
  timeout: 10000,
  loadingComponent: LazyModalLoader,
})

const notify = useNotificationStore()
const queryClient = useQueryClient()
const $q = useQuasar()
const isMobile = computed(() => $q.screen.lt.md)

const route = useRoute()
const rows = ref([])
const search = ref(typeof route.query.search === 'string' ? route.query.search.trim() : '')
watch(
  () => route.query.search,
  (val) => {
    if (typeof val !== 'string') return
    const next = val.trim()
    if (next !== search.value) {
      search.value = next
      onSearchChange()
    }
  },
)
const pagination = ref({
  page: 1,
  rowsPerPage: 15,
  rowsNumber: 0,
})

const clientModal = ref(false)
const clientSaving = ref(false)
const clientEditId = ref(null)
const clientForm = ref({})

const vehiculeModal = ref(false)
const vehiculeSaving = ref(false)
const vehiculeEditId = ref(null)
const vehiculeForm = ref({})
const vehiculeClientIdLocked = ref(null)

const carteDocs = ref([])
const carteLoading = ref(false)
const carteGrisePair = ref([null, null])

const clientCarteDocs = ref([])
const clientCarteLoading = ref(false)
const clientCarteGrisePair = ref([null, null])

const clientOptionsForSelect = ref([])

const {
  hydrate: hydrateVehiculeCartePreviews,
  previewUrl: vehiculeCartePreviewUrl,
  previewError: vehiculeCartePreviewError,
  revokeAll: revokeVehiculeCartePreviews,
  dispose: disposeVehiculeCartePreviews,
} = usePhotoDocumentPreviews()

const {
  hydrate: hydrateClientCartePreviews,
  previewUrl: clientCartePreviewUrl,
  previewError: clientCartePreviewError,
  revokeAll: revokeClientCartePreviews,
  dispose: disposeClientCartePreviews,
} = usePhotoDocumentPreviews()

// Déduplication des véhicules par immatriculation (immatriculation = véhicule unique)
function getUniqueVehicules(vehicules) {
  if (!Array.isArray(vehicules)) return []
  const map = new Map()
  for (const v of vehicules) {
    if (!v) continue
    const immat = (v.immatriculation ?? '').toString().trim()
    const norm = immat ? immat.toLowerCase().replace(/[\s\-_]/g, '') : null
    const key = norm || (v.numero_chassis ? 'ch_' + String(v.numero_chassis).trim().toLowerCase() : 'id_' + v.id)

    if (!map.has(key)) {
      map.set(key, v)
    } else {
      const existing = map.get(key)
      const existingScore = (existing.proprietaire ? 2 : 0) + (existing.numero_chassis ? 2 : 0) + (existing.date_mec ? 1 : 0)
      const newScore = (v.proprietaire ? 2 : 0) + (v.numero_chassis ? 2 : 0) + (v.date_mec ? 1 : 0)
      if (newScore > existingScore || (newScore === existingScore && Number(v.id) > Number(existing.id))) {
        map.set(key, v)
      }
    }
  }
  return Array.from(map.values())
}

// Statistiques KPI
const totalVehiculesCount = computed(() => {
  return rows.value.reduce((acc, c) => acc + getUniqueVehicules(c.vehicules).length, 0)
})

const totalDemandesCount = computed(() => {
  return rows.value.reduce((acc, c) => acc + (Number(c.demandes_count) || 0), 0)
})

const clientsWithVehiculesCount = computed(() => {
  return rows.value.filter((c) => getUniqueVehicules(c.vehicules).length > 0).length
})

async function refreshData() {
  await queryClient.invalidateQueries({ queryKey: ['clients'] })
}

function clearSearch() {
  search.value = ''
  onSearchChange()
}

function clientInitials(client) {
  const nom = (client?.nom || '').trim()
  if (!nom) return 'CL'
  const parts = nom.split(/\s+/)
  if (parts.length >= 2) {
    return (parts[0][0] + parts[1][0]).toUpperCase()
  }
  return nom.slice(0, 2).toUpperCase()
}

function proprietaireDifferFromNom(client) {
  const nom = (client?.nom || '').trim().toLowerCase()
  const prop = proprietaireClientCardLabel(client).trim().toLowerCase()
  return prop && prop !== '—' && prop !== nom
}

function formatKilometrage(km) {
  if (km == null || km === '') return '—'
  return `${Number(km).toLocaleString('fr-FR')} km`
}

function formatPhone(val) {
  if (!val) return ''
  const cleaned = String(val).replace(/\s+/g, '')
  // Numéros marocains : 10 chiffres (ex. 0616522345 -> 06 16 52 23 45)
  if (/^0\d{9}$/.test(cleaned)) {
    return cleaned.replace(/(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})/, '$1 $2 $3 $4 $5')
  }
  // 9 chiffres sans le premier 0 (ex. 616522345 -> 06 16 52 23 45)
  if (/^[5-7]\d{8}$/.test(cleaned)) {
    const withZero = '0' + cleaned
    return withZero.replace(/(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})/, '$1 $2 $3 $4 $5')
  }
}

async function loadCarteGrise(clientId) {
  carteDocs.value = []
  revokeVehiculeCartePreviews()
  if (!clientId) return
  carteLoading.value = true
  try {
    const { data } = await http.get(`/clients/${clientId}/photos-documents`, { skipLoadingBar: true })
    const list = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : []
    carteDocs.value = list.filter((d) => d && String(d.type_document) === 'carte_grise_vehicule')
    await hydrateVehiculeCartePreviews(carteDocs.value)
  } catch {
    carteDocs.value = []
    revokeVehiculeCartePreviews()
  } finally {
    carteLoading.value = false
  }
}

async function postClientCarte(clientId, file) {
  const fd = new FormData()
  fd.append('type_document', 'carte_grise_vehicule')
  fd.append('file', file)
  fd.append('description', 'Carte grise — fiche véhicule')
  return http.post(`/clients/${clientId}/photos-documents`, fd, {
    skipLoadingBar: true,
    transformRequest: [(data, headers) => {
      if (data instanceof FormData) delete headers['Content-Type']
      return data
    }],
  })
}

async function loadClientModalCartes(clientId) {
  clientCarteDocs.value = []
  revokeClientCartePreviews()
  if (!clientId) return
  clientCarteLoading.value = true
  try {
    const { data } = await http.get(`/clients/${clientId}/photos-documents`, { skipLoadingBar: true })
    const list = Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : []
    clientCarteDocs.value = list.filter((d) => d && String(d.type_document) === 'carte_grise_vehicule')
    await hydrateClientCartePreviews(clientCarteDocs.value)
  } catch {
    clientCarteDocs.value = []
    revokeClientCartePreviews()
  } finally {
    clientCarteLoading.value = false
  }
}

function confirmDeleteCarte(doc) {
  if (!doc?.id || !vehiculeForm.value?.client_id) return
  $q.dialog({
    title: 'Retirer cette photo ?',
    message: 'La carte grise sera supprimée du dossier client. Vous pourrez en téléverser d’autres ensuite.',
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    try {
      await http.delete(`/photos-documents/${doc.id}`, { skipLoadingBar: true })
      notify.success('Photo supprimée.')
      await loadCarteGrise(vehiculeForm.value.client_id)
      await queryClient.invalidateQueries({ queryKey: ['clients'] })
    } catch (e) {
      notify.error(e?.response?.data?.message || 'Suppression impossible.')
    }
  })
}

function confirmDeleteClientCarte(doc) {
  const cid = clientEditId.value
  if (!doc?.id || !cid) return
  $q.dialog({
    title: 'Retirer cette photo ?',
    message: 'La carte grise sera supprimée du dossier client. Vous pourrez en téléverser d’autres ensuite.',
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    try {
      await http.delete(`/photos-documents/${doc.id}`, { skipLoadingBar: true })
      notify.success('Photo supprimée.')
      await loadClientModalCartes(cid)
      await queryClient.invalidateQueries({ queryKey: ['clients'] })
    } catch (e) {
      notify.error(e?.response?.data?.message || 'Suppression impossible.')
    }
  })
}

function confirmRemoveClient(row) {
  const nom = (row?.nom || '').trim() || `ID ${row?.id}`
  $q.dialog({
    title: 'Supprimer le client ?',
    message: `Confirmer la suppression définitive de « ${nom} » ? Cette action est irréversible (véhicules et liaisons selon les règles serveur).`,
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    try {
      await http.delete(`/clients/${row.id}`)
      notify.success('Client supprimé avec succès.')
      await queryClient.invalidateQueries({ queryKey: ['clients'] })
    } catch (e) {
      notify.error(e?.response?.data?.message || 'Erreur lors de la suppression')
    }
  })
}

function confirmRemoveVehicule(v, client) {
  const im = (v?.immatriculation || '').trim() || `ID ${v?.id}`
  const cli = (client?.nom || '').trim() ? ` (${client.nom})` : ''
  $q.dialog({
    title: 'Supprimer le véhicule ?',
    message: `Confirmer la suppression du véhicule ${im}${cli} ?`,
    cancel: { label: 'Annuler', flat: true, color: 'primary' },
    ok: { label: 'Supprimer', color: 'negative', flat: true },
    persistent: true,
  }).onOk(async () => {
    try {
      await http.delete(`/vehicules/${v.id}`)
      notify.success('Véhicule supprimé')
      await queryClient.invalidateQueries({ queryKey: ['clients'] })
    } catch (e) {
      notify.error(e?.response?.data?.message || 'Erreur lors de la suppression')
    }
  })
}

watch(
  () => [vehiculeModal.value, vehiculeForm.value?.client_id],
  async ([open, cid]) => {
    if (!open) return
    if (cid) await loadCarteGrise(cid)
    else {
      carteDocs.value = []
    }
  },
)

watch(vehiculeModal, (open) => {
  if (!open) {
    carteDocs.value = []
    carteGrisePair.value = [null, null]
    revokeVehiculeCartePreviews()
  }
})

watch(clientModal, (open) => {
  if (!open) {
    clientCarteDocs.value = []
    clientCarteGrisePair.value = [null, null]
    revokeClientCartePreviews()
  }
})

onBeforeUnmount(() => {
  disposeVehiculeCartePreviews()
  disposeClientCartePreviews()
})

const clientsQuery = useQuery({
  queryKey: () => [
    'clients',
    'with-vehicules',
    String(search.value ?? '').trim(),
    pagination.value.page,
    pagination.value.rowsPerPage,
  ],
  queryFn: async () => {
    const { data } = await http.get('/clients', {
      params: {
        search: String(search.value ?? '').trim() || undefined,
        page: pagination.value.page,
        per_page: pagination.value.rowsPerPage,
        with_vehicules: 1,
      },
    })
    return data
  },
  staleTime: 30_000,
})

const loading = computed(() => clientsQuery.isFetching.value)

const totalPages = computed(() => {
  const n = Number(pagination.value.rowsNumber) || 0
  const per = Number(pagination.value.rowsPerPage) || 15
  return Math.max(1, Math.ceil(n / per))
})

watchEffect(() => {
  const d = clientsQuery.data.value
  if (!d) return
  const list = d.data || []
  rows.value = list.map((c) => {
    const uniqueVehs = getUniqueVehicules(c.vehicules)
    return {
      ...c,
      vehicules: uniqueVehs,
      vehicules_count: uniqueVehs.length,
    }
  })
  const meta = d.meta
  if (meta?.total != null) pagination.value.rowsNumber = meta.total
  if (meta?.current_page != null) pagination.value.page = meta.current_page
  if (meta?.per_page != null) pagination.value.rowsPerPage = meta.per_page
})

function goPage(p) {
  if (p < 1 || p > totalPages.value) return
  pagination.value = { ...pagination.value, page: p }
}

function onSearchChange() {
  pagination.value.page = 1
}

function proprietaireClientCardLabel(client) {
  const vehicules = getUniqueVehicules(client?.vehicules)
  const names = []
  const seen = new Set()
  for (const v of vehicules) {
    const p = (v?.proprietaire ?? '').toString().trim()
    if (!p) continue
    const key = p.toLowerCase()
    if (seen.has(key)) continue
    seen.add(key)
    names.push(p)
  }
  if (names.length === 1) return names[0]
  if (names.length > 1) return names.join(' · ')
  return '—'
}

function emailLine(row) {
  const e = (row.email ?? '').toString().trim()
  return e || ''
}

function adresseLine(row) {
  const t = (row.adresse ?? '').toString().trim()
  if (!t) return ''
  return t.split(/\n|,;/)[0].trim() || t
}

function countLabel(n, one, many) {
  const x = Number(n) || 0
  return x <= 1 ? `${x} ${one}` : `${x} ${many}`
}

function formatMec(d) {
  if (d == null || d === '') return '—'
  const s = String(d)
  const day = s.includes('T') ? s.slice(0, 10) : s.slice(0, 10)
  const [y, m, dd] = day.split('-')
  if (!y || !m || !dd) return s
  return `${dd}/${m}/${y}`
}

async function loadClientOptions() {
  try {
    const { data } = await http.get('/clients', { params: { per_page: 500 } })
    clientOptionsForSelect.value = data.data || []
  } catch {
    clientOptionsForSelect.value = []
  }
}

function openClientModal(row) {
  clientEditId.value = row?.id || null
  clientCarteGrisePair.value = [null, null]
  clientForm.value = row
    ? { ...row }
    : { nom: '', ice: '', cin: '', adresse: '', telephone: '', email: '', contact_personne: '' }
  delete clientForm.value.vehicules
  delete clientForm.value.vehicules_count
  delete clientForm.value.demandes_count
  if (row?.id) loadClientModalCartes(row.id)
  else clientCarteDocs.value = []
  clientModal.value = true
}

async function saveClient() {
  clientSaving.value = true
  try {
    const payload = { ...clientForm.value }
    delete payload.id
    delete payload.vehicules_count
    delete payload.demandes_count
    delete payload.created_at
    delete payload.updated_at
    delete payload.immatriculations
    delete payload.vehicules
    delete payload.default_chronotachygraphe

    let targetClientId = clientEditId.value
    if (clientEditId.value) await http.put(`/clients/${clientEditId.value}`, payload)
    else {
      const { data: created } = await http.post('/clients', payload)
      targetClientId = created?.data?.id ?? created?.id ?? null
    }
    notify.success('Client enregistré avec succès')

    const pending = (Array.isArray(clientCarteGrisePair.value) ? clientCarteGrisePair.value : []).filter(
      (f) => f instanceof File,
    )
    if (pending.length) {
      if (!targetClientId) {
        notify.warning('Carte grise non envoyée : identifiant client introuvable. Réessayez depuis « Modifier client ».')
      } else {
        const fails = []
        for (let i = 0; i < pending.length; i++) {
          try {
            await postClientCarte(targetClientId, pending[i])
          } catch {
            fails.push(i + 1)
          }
        }
        if (fails.length) {
          notify.warning(`Carte grise : échec du téléversement pour ${fails.length} fichier(s). Réessayez depuis la fiche.`)
        } else {
          notify.success('Carte grise mise à jour.')
        }
      }
    }

    clientCarteGrisePair.value = [null, null]
    clientModal.value = false
    await queryClient.invalidateQueries({ queryKey: ['clients'] })
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur lors de l\'enregistrement')
  } finally {
    clientSaving.value = false
  }
}

function openVehiculeModal(row, clientId) {
  vehiculeClientIdLocked.value = clientId || null
  vehiculeEditId.value = row?.id || null
  carteGrisePair.value = [null, null]
  vehiculeForm.value = row
    ? { ...row, client_id: row.client_id ?? clientId }
    : {
        client_id: clientId || null,
        immatriculation: '',
        numero_chassis: '',
        marque: '',
        type_vehicule: '',
        date_mec: '',
        kilometrage_actuel: null,
        proprietaire: '',
      }
  loadClientOptions()
  vehiculeModal.value = true
}

async function saveVehicule() {
  vehiculeSaving.value = true
  try {
    const payload = { ...vehiculeForm.value }
    if (vehiculeEditId.value) await http.put(`/vehicules/${vehiculeEditId.value}`, payload)
    else await http.post('/vehicules', payload)
    notify.success('Véhicule enregistré avec succès')

    const cid = vehiculeForm.value.client_id
    const pending = (Array.isArray(carteGrisePair.value) ? carteGrisePair.value : []).filter((f) => f instanceof File)
    if (cid && pending.length) {
      const fails = []
      for (let i = 0; i < pending.length; i++) {
        try {
          await postClientCarte(cid, pending[i])
        } catch {
          fails.push(i + 1)
        }
      }
      if (fails.length) {
        notify.warning(`Carte grise : échec du téléversement pour ${fails.length} fichier(s). Réessayez depuis la fiche.`)
      } else if (pending.length) {
        notify.success('Carte grise mise à jour.')
      }
    }

    carteGrisePair.value = [null, null]
    vehiculeModal.value = false
    vehiculeClientIdLocked.value = null
    await queryClient.invalidateQueries({ queryKey: ['clients'] })
  } catch (e) {
    notify.error(e?.response?.data?.message || 'Erreur lors de l\'enregistrement du véhicule')
  } finally {
    vehiculeSaving.value = false
  }
}

useDataRefreshListener(() => queryClient.invalidateQueries({ queryKey: ['clients'] }))
</script>

<style scoped lang="scss">
.cv-page {
  width: 100%;
  color: var(--text-primary);
}

.header-avatar {
  box-shadow: 0 4px 12px rgba(249, 115, 22, 0.25);
}

.page-title {
  color: var(--text-primary);
  line-height: 1.2;
}

.add-client-btn {
  font-weight: 600;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(249, 115, 22, 0.25);
}

.action-refresh-btn {
  transition: transform 0.2s ease;
  &:hover {
    transform: rotate(45deg);
  }
}

/* KPI Cards */
.kpi-card {
  background: var(--bg-secondary);
  border-color: var(--border);
  border-radius: 10px;
  transition: transform 0.15s ease, box-shadow 0.15s ease;

  &:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
  }
}

.kpi-label {
  font-size: 0.75rem;
  font-weight: 600;
  color: var(--text-secondary);
  text-transform: uppercase;
  letter-spacing: 0.03em;
}

.kpi-value {
  font-size: 1.35rem;
  font-weight: 700;
  line-height: 1.2;
}

.kpi-icon {
  box-shadow: 0 3px 8px rgba(0, 0, 0, 0.08);
}

/* Filter Card */
.cv-filter-card {
  background: var(--bg-secondary);
  border-color: var(--border);
  border-radius: 10px;
}

.result-count-badge {
  border-radius: 6px;
  font-weight: 600;
}

/* Client Card */
.cv-card {
  background: var(--bg-secondary);
  border-color: var(--border) !important;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 1px 4px rgba(0, 0, 0, 0.03);
  transition: box-shadow 0.2s ease, transform 0.2s ease;

  &:hover {
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
  }
}

.cv-card__head {
  padding: 14px 18px;
}

.client-avatar {
  font-weight: 700;
  font-size: 0.9rem;
  letter-spacing: 0.05em;
  box-shadow: 0 2px 6px rgba(249, 115, 22, 0.2);
}

.cv-client-name {
  color: var(--text-primary);
  text-transform: uppercase;
  letter-spacing: 0.02em;
}

.doc-badge {
  font-size: 0.72rem;
  font-weight: 600;
  border-radius: 6px;
}

.stat-chip {
  font-weight: 600;
  font-size: 0.75rem;
}

.phone-badge-link {
  text-decoration: none;
  display: inline-flex;
  align-items: center;
}

.client-phone-badge {
  font-size: 0.8rem;
  font-weight: 700;
  border-radius: 6px;
  letter-spacing: 0.02em;
  box-shadow: 0 1px 4px rgba(16, 185, 129, 0.25);
  transition: transform 0.15s ease;
  cursor: pointer;

  &:hover {
    transform: scale(1.04);
  }
}

.chassis-badge {
  display: inline-flex;
  align-items: center;
  padding: 3px 8px;
  background: var(--bg-hover, #f8fafc);
  border: 1px solid var(--border, #cbd5e1);
  border-radius: 6px;
  font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
  font-weight: 700;
  font-size: 0.8rem;
  letter-spacing: 0.04em;
  color: var(--text-primary);
}

.chassis-summary-chip {
  display: inline-block;
  padding: 2px 7px;
  background: var(--bg-hover, #f1f5f9);
  border: 1px solid var(--border, #cbd5e1);
  border-radius: 4px;
  font-family: 'SFMono-Regular', Consolas, monospace;
  font-weight: 700;
  font-size: 0.76rem;
  color: var(--text-primary);
}

.cv-up {
  text-transform: uppercase;
}

/* Vehicles Table */
.cv-table-wrapper {
  overflow-x: auto;
}

.cv-veh-cards {
  display: grid;
  gap: 10px;
  padding: 10px;
}

.cv-veh-card {
  background: var(--bg-hover, #f8fafc);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 12px;
}

.cv-veh-table {
  background: transparent;

  :deep(thead tr) {
    background: var(--bg-hover, #f8fafc);
  }

  :deep(thead th) {
    font-size: 0.76rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--text-secondary);
    padding: 10px 16px;
    border-bottom: 1px solid var(--border);
  }

  :deep(tbody td) {
    padding: 8px 16px;
    font-size: 0.85rem;
    color: var(--text-primary);
    border-bottom: 1px solid var(--border);
  }

  :deep(tbody tr:hover) {
    background: var(--bg-hover, #f1f5f9) !important;
  }
}

/* Moroccan license plate style */
.immat-badge {
  display: inline-flex;
  align-items: center;
  padding: 3px 8px;
  background: var(--bg-hover, #f8fafc);
  border: 1.5px solid var(--border, #cbd5e1);
  border-radius: 6px;
  font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
  font-weight: 700;
  font-size: 0.82rem;
  letter-spacing: 0.05em;
  color: var(--text-primary);
  text-transform: uppercase;
}

.chassis-code {
  font-family: 'SFMono-Regular', Consolas, monospace;
  letter-spacing: 0.03em;
  color: var(--text-secondary);
}

.empty-vehicules-box {
  background: var(--bg-main, #f9fafb);
  border-top: 1px dashed var(--border);
}

/* Empty State */
.cv-empty-state {
  background: var(--bg-secondary);
  border: 1px dashed var(--border);
  border-radius: 12px;
}

/* Pagination */
.cv-pagination-wrapper {
  color: var(--text-secondary);
}
</style>
