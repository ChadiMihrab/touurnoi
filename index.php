<?php
/**
 * Point d'entrée unique de l'application (« front controller »).
 * Toutes les adresses arrivent ici :
 *  - avec Apache (XAMPP, WAMP…) grâce au fichier .htaccess ;
 *  - avec le serveur intégré de PHP : php -S localhost:8000 index.php
 */
declare(strict_types=1);

// Serveur intégré de PHP : les fichiers du dossier assets (CSS, JS, polices) et la
// documentation sont envoyés tels quels. Le reste passe par le routeur.
if (PHP_SAPI === 'cli-server') {
    $chemin = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
    if (preg_match('#^/(assets|docs)/#', $chemin) && is_file(__DIR__ . $chemin)) {
        return false;
    }
}

require __DIR__ . '/config.php';
require __DIR__ . '/helpers.php';

// Chargement automatique des classes : une classe = un fichier du même nom
// dans l'un des dossiers ci-dessous (évite une longue liste de require_once).
spl_autoload_register(function (string $classe): void {
    foreach (['controller', 'model', 'DTO', 'repository', 'service'] as $dossier) {
        $fichier = __DIR__ . '/' . $dossier . '/' . $classe . '.php';
        if (is_file($fichier)) {
            require $fichier;
            return;
        }
    }
});

date_default_timezone_set(FUSEAU);

// Session : cookie illisible par le JavaScript et non envoyé depuis d'autres sites.
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

// Déconnexion automatique après 30 minutes sans activité.
if (isset($_SESSION['utilisateur_id'], $_SESSION['derniere_activite'])
    && time() - $_SESSION['derniere_activite'] > DUREE_SESSION) {
    unset($_SESSION['utilisateur_id']);
    flash('Votre session a expiré, reconnectez-vous.', 'info');
}
$_SESSION['derniere_activite'] = time();

// Données de démonstration : les fichiers JSON sont copiés dans la session au premier passage.
JsonStore::demarrer();

// Règle de gestion : un score non confirmé au bout de 10 minutes est validé automatiquement.
(new TableauService())->validerScoresExpires();

require __DIR__ . '/router.php';
