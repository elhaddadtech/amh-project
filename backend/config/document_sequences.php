<?php

/**
 * Numéros de départ par année (dernier numéro déjà utilisé ; le prochain document = last_num + 1).
 * Configurer via : php artisan numeros:configurer
 */
return array (
  'initial_last_num' => 
  array (
    2026 => 
    array (
      'demande' => 0,
      'ordre_service' => 1144,
      'rapport_verification' => 894,
      'fiche_intervention_vai' => 894,
      'fiche_intervention_vp' => 1217,
      'certificat_vp' => 89,
      'certificat_installation' => 869,
    ),
  ),
  'labels' => 
  array (
    'demande' => 'Numéro de demande',
    'ordre_service' => 'Ordre de service (EN-VER-02)',
    'rapport_verification' => 'Rapport vérification (EN-VER-01)',
    'fiche_intervention_vai' => 'Fiche intervention VAI (EN-VER-03)',
    'fiche_intervention_vp' => 'Fiche intervention VP (EN-VER-12)',
    'certificat_vp' => 'Certificat vérification périodique (VP)',
    'certificat_installation' => 'Certificat installation (VAI)',
  ),
);
