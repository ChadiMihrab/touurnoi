<?php
/**
 * Petites fonctions utilisées partout (contrôleurs et vues).
 */

/* ---------------------------------------------------------------
   Sécurité
   --------------------------------------------------------------- */

/**
 * Échappe un texte avant de l'afficher dans la page.
 * À utiliser pour TOUT ce qui vient des données ou de l'utilisateur :
 * c'est ce qui protège contre les failles XSS.
 */
function e(mixed $texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Jeton anti-CSRF : un code secret propre à la session, ajouté à chaque formulaire. */
function csrf_jeton(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Champ caché à placer dans chaque formulaire envoyé en POST. */
function csrf_champ(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_jeton()) . '">';
}

/** Vérifie le jeton reçu (comparaison à temps constant). */
function csrf_valide(mixed $jeton): bool
{
    return is_string($jeton) && hash_equals(csrf_jeton(), $jeton);
}

/* ---------------------------------------------------------------
   Adresses (URL)
   --------------------------------------------------------------- */

/**
 * Dossier de l'application dans l'adresse :
 * "" avec « php -S localhost:8000 », "/touurnoi" si le projet est dans htdocs/touurnoi (XAMPP, WAMP…).
 */
function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $dossier = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $base = rtrim($dossier, '/');
    }
    return $base;
}

/** Adresse complète d'une page de l'application, ex. url('/tournois'). */
function url(string $chemin = '/'): string
{
    return base_url() . $chemin;
}

/** Adresse d'un fichier du dossier assets, avec un numéro de version pour le cache du navigateur. */
function asset(string $fichier): string
{
    $chemin = __DIR__ . '/assets/' . $fichier;
    $version = is_file($chemin) ? filemtime($chemin) : 0;
    return url('/assets/' . $fichier) . '?v=' . $version;
}

/** Chemin demandé, sans le dossier de l'application ni les paramètres : "/tournoi/1". */
function chemin_demande(): string
{
    $chemin = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $base = base_url();
    if ($base !== '' && str_starts_with($chemin, $base)) {
        $chemin = substr($chemin, strlen($base));
    }
    $chemin = '/' . trim($chemin, '/');
    return $chemin === '/index.php' ? '/' : $chemin;
}

/** Envoie le navigateur vers une autre page de l'application et arrête le script. */
function rediriger(string $chemin): never
{
    header('Location: ' . url($chemin));
    exit;
}

/** N'accepte que des chemins internes (« /… ») pour éviter les redirections vers un autre site. */
function chemin_interne(?string $chemin, string $defaut = '/'): string
{
    if (!is_string($chemin) || !str_starts_with($chemin, '/') || str_starts_with($chemin, '//')) {
        return $defaut;
    }
    return $chemin;
}

/** Vrai si le lien correspond à la page affichée (pour aria-current). */
function page_active(string $chemin): bool
{
    return chemin_demande() === $chemin;
}

/* ---------------------------------------------------------------
   Session : messages et utilisateur connecté
   --------------------------------------------------------------- */

/** Message affiché une seule fois sur la page suivante (après une redirection). */
function flash(string $message, string $type = 'succes'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function flash_prendre(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/** Utilisateur connecté, ou null pour un invité. */
function utilisateur(bool $recharger = false): ?Utilisateur
{
    static $courant = false;
    if ($courant === false || $recharger) {
        $id = $_SESSION['utilisateur_id'] ?? null;
        $courant = $id ? (new UtilisateurRepository())->trouver((int) $id) : null;
        if ($courant !== null && ($courant->banni || $courant->supprime)) {
            unset($_SESSION['utilisateur_id']);
            $courant = null;
        }
    }
    return $courant;
}

/* ---------------------------------------------------------------
   Dates en français
   --------------------------------------------------------------- */

const JOURS_COURTS = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
const JOURS_LONGS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
const MOIS_COURTS = [1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
const MOIS_LONGS = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

/** « Maintenant » pour l'application (date figée des données de démonstration). */
function maintenant(): DateTimeImmutable
{
    return new DateTimeImmutable(DATE_DEMO, new DateTimeZone(FUSEAU));
}

function date_objet(string $iso): DateTimeImmutable
{
    return new DateTimeImmutable($iso, new DateTimeZone(FUSEAU));
}

/** « Sam. 17 oct. » (ou « sam. 17 oct. » avec $majuscule = false). L'année est ajoutée si elle diffère. */
function date_courte(string $iso, bool $majuscule = true): string
{
    $d = date_objet($iso);
    $texte = JOURS_COURTS[(int) $d->format('w')] . ' ' . $d->format('j') . ' ' . MOIS_COURTS[(int) $d->format('n')];
    if ($d->format('Y') !== maintenant()->format('Y')) {
        $texte .= ' ' . $d->format('Y');
    }
    return $majuscule ? ucfirst($texte) : $texte;
}

/** « aujourd’hui », « demain », « hier » ou « dim. 18 oct. ». */
function date_relative(string $iso): string
{
    $jour = date_objet($iso)->setTime(0, 0);
    $reference = maintenant()->setTime(0, 0);
    $ecart = (int) $reference->diff($jour)->format('%r%a');
    return match ($ecart) {
        0 => 'aujourd’hui',
        -1 => 'hier',
        default => date_courte($iso, false), // « dim. 18 oct. », comme sur la maquette 3
    };
}

/** « 14h00 ». */
function heure(string $iso): string
{
    return date_objet($iso)->format('G\hi');
}

/**
 * Date et heure à enregistrer pour une nouvelle donnée (inscription, notification…).
 * L'horloge de la démo part du 17 octobre 2026 à 15 h et avance en temps réel
 * depuis le chargement des données : les dates restent cohérentes avec le reste.
 */
function horodatage(): string
{
    $ecoule = max(0, time() - (int) ($_SESSION['debut_demo'] ?? time()));
    return maintenant()->modify('+' . $ecoule . ' seconds')->format('Y-m-d\TH:i:s');
}

/** « samedi 17 octobre 2026 à 14h00 ». */
function date_longue(string $iso): string
{
    $d = date_objet($iso);
    return JOURS_LONGS[(int) $d->format('w')] . ' ' . $d->format('j') . ' ' . MOIS_LONGS[(int) $d->format('n')]
        . ' ' . $d->format('Y') . ' à ' . heure($iso);
}

/** Date d'une notification : « aujourd’hui à 14h55 » ou « 12 oct. à 10h00 ». */
function date_notification(string $iso): string
{
    $relatif = date_relative($iso);
    if (in_array($relatif, ['aujourd’hui', 'hier'], true)) {
        return $relatif . ' à ' . heure($iso);
    }
    $d = date_objet($iso);
    return $d->format('j') . ' ' . MOIS_COURTS[(int) $d->format('n')] . ' à ' . heure($iso);
}

/* ---------------------------------------------------------------
   Textes
   --------------------------------------------------------------- */

/** « 1 joueur », « 8 joueurs » (en français, 0 et 1 restent au singulier). */
function pluriel(int $nombre, string $singulier, ?string $pluriel = null): string
{
    return $nombre . ' ' . ($nombre > 1 ? ($pluriel ?? $singulier . 's') : $singulier);
}

/** Pseudo d'un joueur d'après la table id → pseudo ; $defaut si le joueur n'est pas encore connu. */
function pseudo(array $pseudos, ?int $id, string $defaut = '?'): string
{
    // On ne lit jamais $pseudos[null] : PHP 8.5 le signale comme obsolète.
    return $id !== null && isset($pseudos[$id]) ? $pseudos[$id] : $defaut;
}

/* ---------- Formulaires : erreurs par champ ---------- */

/** Attributs à ajouter à un champ en erreur (lus par les lecteurs d'écran). */
function attributs_erreur(array $erreurs, string $champ): string
{
    return isset($erreurs[$champ]) ? ' aria-invalid="true" aria-describedby="erreur-' . e($champ) . '"' : '';
}

/** Message d'erreur affiché sous un champ. */
function message_erreur(array $erreurs, string $champ): string
{
    return isset($erreurs[$champ])
        ? '<p class="erreur-champ" id="erreur-' . e($champ) . '">' . e($erreurs[$champ]) . '</p>'
        : '';
}

/** Texte en minuscules et sans accents, pour comparer des recherches (« Échecs » = « echecs »). */
function normaliser(string $texte): string
{
    $texte = mb_strtolower(trim($texte), 'UTF-8');
    return strtr($texte, [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ú' => 'u', 'ÿ' => 'y', 'œ' => 'oe', 'æ' => 'ae', '’' => "'",
    ]);
}

/** « 1er », « 2e », « 3e »… */
function rang(int $position): string
{
    return $position === 1 ? '1er' : $position . 'e';
}

/* ---------------------------------------------------------------
   Icônes (dessins SVG repris des maquettes)
   --------------------------------------------------------------- */

function icone(string $nom): string
{
    $trait = 'fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"';
    return match ($nom) {
        'logo' => '<svg width="30" height="30" viewBox="0 0 30 30" fill="none" stroke="#0B7A6D" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 6h7v8h7"/><path d="M3 22h7v-8"/><path d="M17 14h10"/></svg>',
        'grille' => '<svg width="20" height="20" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><rect x="2" y="2" width="6" height="6" rx="1.5"/><rect x="10" y="2" width="6" height="6" rx="1.5"/><rect x="2" y="10" width="6" height="6" rx="1.5"/><rect x="10" y="10" width="6" height="6" rx="1.5"/></svg>',
        'tableau' => '<svg width="20" height="20" viewBox="0 0 30 30" stroke-width="2.8" ' . $trait . '><path d="M3 6h7v8h7"/><path d="M3 22h7v-8"/><path d="M17 14h10"/></svg>',
        'plus' => '<svg width="20" height="20" viewBox="0 0 18 18" stroke-width="2" ' . $trait . '><path d="M9 3v12M3 9h12"/></svg>',
        'profil' => '<svg width="20" height="20" viewBox="0 0 18 18" stroke-width="2" ' . $trait . '><circle cx="9" cy="6" r="3.2"/><path d="M3 16c.8-3 3.2-4.5 6-4.5s5.2 1.5 6 4.5"/></svg>',
        'cloche' => '<svg width="20" height="20" viewBox="0 0 20 20" stroke-width="1.8" ' . $trait . '><path d="M5 8a5 5 0 0 1 10 0c0 5 2 6 2 6H3s2-1 2-6"/><path d="M8.5 17a1.7 1.7 0 0 0 3 0"/></svg>',
        'plein-ecran' => '<svg width="18" height="18" viewBox="0 0 18 18" stroke-width="1.8" ' . $trait . '><path d="M2 6V2h4M16 6V2h-4M2 12v4h4M16 12v4h-4"/></svg>',
        'fermer' => '<svg width="16" height="16" viewBox="0 0 16 16" stroke-width="2" ' . $trait . '><path d="M3 3l10 10M13 3L3 13"/></svg>',
        'retour' => '<svg width="20" height="20" viewBox="0 0 20 20" stroke-width="2" ' . $trait . '><path d="M12.5 4.5L7 10l5.5 5.5"/></svg>',
        'direct' => '<svg width="8" height="8" viewBox="0 0 8 8" aria-hidden="true" focusable="false"><circle cx="4" cy="4" r="4" fill="#D6336C"/></svg>',
        'coche' => '<svg width="36" height="36" viewBox="0 0 34 34" stroke-width="3.2" ' . $trait . '><path d="M8 17.5l6 6L26 10"/></svg>',
        'alerte' => '<svg width="36" height="36" viewBox="0 0 34 34" stroke-width="3.4" ' . $trait . '><path d="M17 8.5v11"/><path d="M17 25.5v.1"/></svg>',
        'horloge' => '<svg width="36" height="36" viewBox="0 0 34 34" stroke-width="3" ' . $trait . '><circle cx="17" cy="17" r="11"/><path d="M17 11v6.5l4 2.5"/></svg>',
        'deconnexion' => '<svg width="20" height="20" viewBox="0 0 20 20" stroke-width="1.8" ' . $trait . '><path d="M8 3.5H5a1.5 1.5 0 0 0-1.5 1.5v10A1.5 1.5 0 0 0 5 16.5h3"/><path d="M12.5 6l4 4-4 4"/><path d="M16.5 10H8"/></svg>',
        'utilisateurs' => '<svg width="20" height="20" viewBox="0 0 20 20" stroke-width="1.8" ' . $trait . '><circle cx="7.5" cy="7" r="2.8"/><path d="M2.5 16c.6-2.6 2.6-4 5-4s4.4 1.4 5 4"/><path d="M13 4.6a2.6 2.6 0 0 1 0 5"/><path d="M14.6 12.2c1.6.5 2.6 1.8 2.9 3.8"/></svg>',
        'manette' => '<svg width="20" height="20" viewBox="0 0 20 20" stroke-width="1.8" ' . $trait . '><path d="M6.5 6h7a4 4 0 0 1 3.9 4.8l-.7 3.4a1.9 1.9 0 0 1-3.2 1L12 13.5H8l-1.5 1.7a1.9 1.9 0 0 1-3.2-1l-.7-3.4A4 4 0 0 1 6.5 6z"/><path d="M7 8.8v3M5.5 10.3h3"/><path d="M13 10h.01M14.6 11.4h.01"/></svg>',
        'drapeau' => '<svg width="20" height="20" viewBox="0 0 20 20" stroke-width="1.8" ' . $trait . '><path d="M4.5 17.5v-14"/><path d="M4.5 3.5h10l-2.2 4 2.2 4h-10"/></svg>',
        'menu' => '<svg width="20" height="20" viewBox="0 0 20 20" stroke-width="2" ' . $trait . '><path d="M3 6h14M3 10h14M3 14h14"/></svg>',
        default => '',
    };
}
