<?php
/**
 * Pages simples : mentions légales, accessibilité, erreurs, remise à zéro de la démonstration.
 */
class PageController extends Controller
{
    public function mentionsLegales(): void
    {
        $this->afficher('pages/mentions', ['titre' => 'Mentions légales']);
    }

    public function accessibilite(): void
    {
        $this->afficher('pages/accessibilite', ['titre' => 'Accessibilité']);
    }

    public function reinitialisation(): void
    {
        $this->afficher('pages/reinitialisation', ['titre' => 'Réinitialiser la démonstration']);
    }

    /** Recharge les fichiers JSON : toutes les actions faites pendant la visite sont effacées. */
    public function reinitialiser(): void
    {
        JsonStore::charger();
        unset($_SESSION['utilisateur_id'], $_SESSION['assistant_tournoi'], $_SESSION['reinitialisation']);
        flash('Les données de démonstration ont été remises à zéro.');
        rediriger('/');
    }

    public function erreur(int $code, string $titre, string $message): void
    {
        $this->afficher('pages/erreur', [
            'titre' => $titre,
            'code' => $code,
            'message' => $message,
        ], $code);
    }
}
