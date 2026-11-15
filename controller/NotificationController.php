<?php
/**
 * Notifications de l'utilisateur connecté (EF09).
 */
class NotificationController extends Controller
{
    private NotificationRepository $notifications;

    public function __construct()
    {
        $this->notifications = new NotificationRepository();
    }

    public function index(): void
    {
        $utilisateur = $this->exigerConnexion();
        $this->afficher('espace/notifications', [
            'titre' => 'Notifications',
            'notifications' => $this->notifications->pour($utilisateur->id),
            'nbNonLues' => $this->notifications->nombreNonLues($utilisateur->id),
        ]);
    }

    /** Ouvre une notification : elle passe en « lue » et on suit son lien. */
    public function ouvrir(int $id): void
    {
        $utilisateur = $this->exigerConnexion();
        $notification = $this->notifications->trouver($id);
        if ($notification === null || $notification->utilisateurId !== $utilisateur->id) {
            $this->introuvable('Cette notification n’existe pas.');
        }
        $this->notifications->marquerLue($id);
        rediriger(chemin_interne($notification->lien, '/notifications'));
    }

    public function toutLire(): void
    {
        $utilisateur = $this->exigerConnexion();
        $this->notifications->toutLire($utilisateur->id);
        flash('Toutes les notifications sont marquées comme lues.');
        rediriger('/notifications');
    }
}
