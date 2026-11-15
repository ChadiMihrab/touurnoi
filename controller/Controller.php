<?php
/**
 * Classe parente de tous les contrôleurs : affichage des vues, droits d'accès, réponses JSON.
 */
abstract class Controller
{
    /**
     * Affiche une vue du dossier view/ dans la mise en page commune (view/layout/base.php).
     * Les clés de $donnees deviennent des variables dans la vue.
     */
    protected function afficher(string $vue, array $donnees = [], int $code = 200): void
    {
        http_response_code($code);
        $donnees['utilisateur'] ??= utilisateur();
        extract($donnees, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../view/' . $vue . '.php';
        $contenu = ob_get_clean();
        require __DIR__ . '/../view/layout/base.php';
    }

    /** Renvoie l'utilisateur connecté, ou l'envoie vers la page de connexion. */
    protected function exigerConnexion(): Utilisateur
    {
        $utilisateur = utilisateur();
        if ($utilisateur === null) {
            $retour = chemin_demande();
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !empty($_SERVER['QUERY_STRING'])) {
                $retour .= '?' . $_SERVER['QUERY_STRING'];
            }
            flash('Connectez-vous pour continuer.', 'info');
            rediriger('/connexion?retour=' . rawurlencode($retour));
        }
        return $utilisateur;
    }

    /** Comme exigerConnexion(), et vérifie en plus le rôle (« joueur », « organisateur », « admin »). */
    protected function exigerRole(string ...$roles): Utilisateur
    {
        $utilisateur = $this->exigerConnexion();
        if (!in_array($utilisateur->role, $roles, true)) {
            $this->interdire();
        }
        return $utilisateur;
    }

    protected function interdire(string $message = 'Vous n’avez pas accès à cette page.'): never
    {
        (new PageController())->erreur(403, 'Accès refusé', $message);
        exit;
    }

    protected function introuvable(string $message = 'Cette page n’existe pas ou a été supprimée.'): never
    {
        (new PageController())->erreur(404, 'Page introuvable', $message);
        exit;
    }

    /** Réponse JSON (API simulée). */
    protected function json(mixed $donnees, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /** Valeur texte d'un champ du formulaire envoyé. */
    protected function champ(string $nom): string
    {
        return trim((string) ($_POST[$nom] ?? ''));
    }

    /** Page d'où vient le formulaire (champ caché « retour »), sinon $defaut. */
    protected function retour(string $defaut): string
    {
        return chemin_interne($_POST['retour'] ?? null, $defaut);
    }
}
