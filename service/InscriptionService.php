<?php
/**
 * Règles des inscriptions : places, liste d'attente, check-in.
 */
class InscriptionService
{
    private InscriptionRepository $inscriptions;
    private NotificationRepository $notifications;

    public function __construct()
    {
        $this->inscriptions = new InscriptionRepository();
        $this->notifications = new NotificationRepository();
    }

    /**
     * sInscrire() du diagramme. Si le tournoi est complet, le joueur rejoint la liste d'attente.
     * Renvoie le message à afficher.
     */
    public function inscrire(Tournoi $tournoi, Utilisateur $joueur): string
    {
        if (!$joueur->estJoueur()) {
            throw new RuntimeException('Seuls les comptes joueurs peuvent s’inscrire à un tournoi.');
        }
        if (!$tournoi->estOuvert()) {
            throw new RuntimeException('Les inscriptions de ce tournoi sont fermées.');
        }
        if ($this->inscriptions->active($tournoi->id, $joueur->id) !== null) {
            throw new RuntimeException('Vous êtes déjà inscrit à ce tournoi.');
        }

        $complet = $this->inscriptions->nombreInscrits($tournoi->id) >= $tournoi->nbPlaces;
        $statut = $complet ? StatutInscription::LISTE_ATTENTE : StatutInscription::INSCRIT;
        $id = $this->inscriptions->creer($tournoi->id, $joueur->id, $statut);
        $lien = '/tournoi/' . $tournoi->id;

        if ($complet) {
            $position = $this->inscriptions->positionAttente($this->inscriptions->trouver($id));
            $this->notifications->envoyer($joueur->id, "Vous êtes sur la liste d’attente de {$tournoi->nom} (n°{$position}).", $lien);
            $message = "Le tournoi est complet : vous êtes sur la liste d’attente (n°{$position}).";
        } else {
            $this->notifications->envoyer($joueur->id, "Inscription confirmée : {$tournoi->nom}.", $lien);
            $message = 'Inscription confirmée !';
        }
        $this->notifications->envoyer(
            $tournoi->organisateurId,
            "Nouvelle inscription à {$tournoi->nom} : {$joueur->pseudo}" . ($complet ? ' (liste d’attente).' : '.'),
            '/organiser/tournoi/' . $tournoi->id
        );
        return $message;
    }

    /** Le joueur se désinscrit (possible jusqu'au lancement du tournoi). */
    public function desinscrire(Inscription $inscription, Tournoi $tournoi): void
    {
        if (!$tournoi->estOuvert()) {
            throw new RuntimeException('Le tournoi a commencé : vous ne pouvez plus vous désinscrire.');
        }
        $this->annuler($inscription, $tournoi);
    }

    /** L'organisateur retire un joueur (EF12). */
    public function retirer(Inscription $inscription, Tournoi $tournoi): void
    {
        if (!$tournoi->estOuvert() && !$tournoi->estBrouillon()) {
            throw new RuntimeException('Le tournoi a commencé : les inscriptions ne peuvent plus changer.');
        }
        $this->annuler($inscription, $tournoi);
        $this->notifications->envoyer($inscription->joueurId, "L’organisateur vous a retiré de {$tournoi->nom}.", '/tournoi/' . $tournoi->id);
    }

    /** Annule l'inscription ; si une place se libère, le premier de la liste d'attente monte (règle de gestion). */
    private function annuler(Inscription $inscription, Tournoi $tournoi): void
    {
        $libereUnePlace = $inscription->estInscrit();
        $this->inscriptions->modifier($inscription->id, ['statut' => StatutInscription::ANNULE->value, 'checkIn' => false]);
        if (!$libereUnePlace) {
            return;
        }
        $suivant = $this->inscriptions->enAttente($tournoi->id)[0] ?? null;
        if ($suivant !== null) {
            $this->inscriptions->modifier($suivant->id, ['statut' => StatutInscription::INSCRIT->value]);
            $this->notifications->envoyer($suivant->joueurId, "Une place s’est libérée : vous êtes inscrit à {$tournoi->nom} !", '/tournoi/' . $tournoi->id);
        }
    }

    /** faireCheckIn() du diagramme : le joueur confirme qu'il est présent. */
    public function checkIn(Inscription $inscription, Tournoi $tournoi): void
    {
        if (!$inscription->estInscrit()) {
            throw new RuntimeException('Seuls les joueurs inscrits peuvent faire leur check-in.');
        }
        if (!$tournoi->estOuvert() || !$tournoi->checkinOuvert) {
            throw new RuntimeException('Le check-in n’est pas ouvert pour ce tournoi.');
        }
        $this->inscriptions->modifier($inscription->id, ['checkIn' => true]);
    }
}
