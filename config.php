<?php
/**
 * Réglages généraux de l'application.
 */

const APP_NOM = 'Touurnoi';
const FUSEAU = 'Europe/Paris';

// Les données de démonstration se passent le samedi 17 octobre 2026 vers 15 h
// (comme dans les maquettes). Cette date sert de « maintenant » pour écrire
// « aujourd'hui », « demain », etc.
const DATE_DEMO = '2026-10-17 15:00:00';

// Exigence de sécurité : déconnexion après 30 minutes sans activité.
const DUREE_SESSION = 30 * 60;

// Règle de gestion : un score non confirmé par l'adversaire est validé au bout de 10 minutes.
const DELAI_VALIDATION_SCORE = 10 * 60;

// Dossier des fichiers JSON qui jouent le rôle de base de données.
const DOSSIER_DONNEES = __DIR__ . '/data';

// Bornes du nombre de places d'un tournoi (règle de gestion).
const PLACES_MIN = 4;
const PLACES_MAX = 128;

// Nombre de postes de jeu (consoles, tables…) utilisés en même temps pendant un tournoi.
const NB_POSTES = 4;
