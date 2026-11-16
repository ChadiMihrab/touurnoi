<?php
/**
 * Routeur : associe chaque adresse à une méthode de contrôleur.
 * C'est le même principe que le router.php vu en cours, mais avec une table
 * de routes au lieu d'une suite de if. {id} représente un nombre dans l'adresse.
 */

$routes = [
    // Pages publiques
    ['GET',  '/',                                        [HomeController::class, 'index']],
    ['GET',  '/tournois',                                [TournoiController::class, 'liste']],
    ['GET',  '/tournoi/{id}',                            [TournoiController::class, 'voir']],
    ['POST', '/tournoi/{id}/inscription',                [TournoiController::class, 'inscrire']],
    ['POST', '/tournoi/{id}/desinscription',             [TournoiController::class, 'desinscrire']],
    ['POST', '/tournoi/{id}/check-in',                   [TournoiController::class, 'checkIn']],
    ['GET',  '/tournoi/{id}/signaler',                   [TournoiController::class, 'formulaireSignalement']],
    ['POST', '/tournoi/{id}/signaler',                   [TournoiController::class, 'signaler']],
    ['GET',  '/mentions-legales',                        [PageController::class, 'mentionsLegales']],
    ['GET',  '/accessibilite',                           [PageController::class, 'accessibilite']],

    // Comptes
    ['GET',  '/connexion',                               [AuthController::class, 'connexion']],
    ['POST', '/connexion',                               [AuthController::class, 'connecter']],
    ['GET',  '/inscription',                             [AuthController::class, 'inscription']],
    ['POST', '/inscription',                             [AuthController::class, 'inscrire']],
    ['GET',  '/mot-de-passe-oublie',                     [AuthController::class, 'motDePasseOublie']],
    ['POST', '/mot-de-passe-oublie',                     [AuthController::class, 'envoyerLien']],
    ['GET',  '/nouveau-mot-de-passe',                    [AuthController::class, 'nouveauMotDePasse']],
    ['POST', '/nouveau-mot-de-passe',                    [AuthController::class, 'enregistrerMotDePasse']],
    ['POST', '/deconnexion',                             [AuthController::class, 'deconnecter']],

    // Espace connecté
    ['GET',  '/tableau-de-bord',                         [DashboardController::class, 'index']],
    ['GET',  '/mes-tournois',                            [DashboardController::class, 'mesTournois']],
    ['GET',  '/notifications',                           [NotificationController::class, 'index']],
    ['GET',  '/notifications/{id}',                      [NotificationController::class, 'ouvrir']],
    ['POST', '/notifications/tout-lire',                 [NotificationController::class, 'toutLire']],
    ['GET',  '/profil',                                  [ProfilController::class, 'index']],
    ['POST', '/profil',                                  [ProfilController::class, 'modifier']],
    ['POST', '/profil/mot-de-passe',                     [ProfilController::class, 'changerMotDePasse']],
    ['POST', '/profil/supprimer',                        [ProfilController::class, 'supprimer']],

    // Matchs (saisie et validation des scores)
    ['GET',  '/match/{id}',                              [RencontreController::class, 'voir']],
    ['POST', '/match/{id}/score',                        [RencontreController::class, 'saisir']],
    ['POST', '/match/{id}/corriger',                     [RencontreController::class, 'corriger']],
    ['POST', '/match/{id}/confirmer',                    [RencontreController::class, 'confirmer']],
    ['POST', '/match/{id}/contester',                    [RencontreController::class, 'contester']],
    ['GET',  '/match/{id}/probleme',                     [RencontreController::class, 'probleme']],
    ['POST', '/match/{id}/probleme',                     [RencontreController::class, 'signalerProbleme']],

    // Organisation d'un tournoi
    ['GET',  '/organiser',                               [OrganisateurController::class, 'nouveau']],
    ['GET',  '/organiser/etape/{id}',                    [OrganisateurController::class, 'etape']],
    ['POST', '/organiser/etape/{id}',                    [OrganisateurController::class, 'enregistrerEtape']],
    ['POST', '/organiser/fermer',                        [OrganisateurController::class, 'fermer']],
    ['GET',  '/organiser/tournoi/{id}',                  [OrganisateurController::class, 'gerer']],
    ['GET',  '/organiser/tournoi/{id}/modifier',         [OrganisateurController::class, 'modifier']],
    ['POST', '/organiser/tournoi/{id}/publier',          [OrganisateurController::class, 'publier']],
    ['POST', '/organiser/tournoi/{id}/check-in',         [OrganisateurController::class, 'basculerCheckIn']],
    ['POST', '/organiser/tournoi/{id}/lancer',           [OrganisateurController::class, 'lancer']],
    ['POST', '/organiser/tournoi/{id}/tetes-de-serie',   [OrganisateurController::class, 'tetesDeSerie']],
    ['POST', '/organiser/tournoi/{id}/supprimer',        [OrganisateurController::class, 'supprimer']],
    ['POST', '/organiser/tournoi/{id}/demo-inscrits',    [OrganisateurController::class, 'joueursDemo']],
    ['POST', '/organiser/inscription/{id}/retirer',      [OrganisateurController::class, 'retirer']],
    ['POST', '/organiser/match/{id}/score',              [OrganisateurController::class, 'corrigerScore']],
    ['POST', '/organiser/litige/{id}/trancher',          [OrganisateurController::class, 'trancher']],

    // Administration
    ['GET',  '/admin',                                   [AdminController::class, 'index']],
    ['GET',  '/admin/utilisateurs',                      [AdminController::class, 'utilisateurs']],
    ['POST', '/admin/utilisateurs/{id}/role',            [AdminController::class, 'changerRole']],
    ['POST', '/admin/utilisateurs/{id}/bannir',          [AdminController::class, 'basculerBannissement']],
    ['GET',  '/admin/jeux',                              [AdminController::class, 'jeux']],
    ['POST', '/admin/jeux',                              [AdminController::class, 'ajouterJeu']],
    ['POST', '/admin/jeux/{id}/supprimer',               [AdminController::class, 'supprimerJeu']],
    ['GET',  '/admin/signalements',                      [AdminController::class, 'signalements']],
    ['POST', '/admin/signalements/{id}/masquer',         [AdminController::class, 'masquer']],
    ['POST', '/admin/signalements/{id}/ignorer',         [AdminController::class, 'ignorer']],

    // API simulée (réponses JSON), base du futur back-end
    ['GET',  '/api/tournois',                            [ApiController::class, 'tournois']],
    ['GET',  '/api/tournois/{id}',                       [ApiController::class, 'tournoi']],

    // Données de démonstration
    ['GET',  '/reinitialiser',                           [PageController::class, 'reinitialisation']],
    ['POST', '/reinitialiser',                           [PageController::class, 'reinitialiser']],
];

$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$chemin = chemin_demande();

// Protection CSRF : tout formulaire envoyé doit contenir le jeton de la session.
if ($methode === 'POST' && !csrf_valide($_POST['_csrf'] ?? null)) {
    // 403 et non 419 : Apache (XAMPP, MAMP) ne connaît pas le code 419 et le transformerait en erreur 500.
    (new PageController())->erreur(403, 'Page expirée', 'Le formulaire a expiré. Rechargez la page et recommencez.');
    return;
}

$autreMethode = false;
foreach ($routes as [$verbe, $modele, [$classe, $action]]) {
    $motif = '#^' . preg_replace('#\{\w+\}#', '(\d+)', $modele) . '$#';
    if (!preg_match($motif, $chemin, $parametres)) {
        continue;
    }
    if ($verbe !== $methode) {
        $autreMethode = true;
        continue;
    }
    array_shift($parametres); // le premier élément est l'adresse entière
    (new $classe())->$action(...array_map('intval', $parametres));
    return;
}

if ($autreMethode) {
    (new PageController())->erreur(405, 'Action impossible', 'Cette adresse existe, mais pas pour ce type de demande.');
} else {
    (new PageController())->erreur(404, 'Page introuvable', 'Cette page n’existe pas ou a été déplacée.');
}
