<?php
/**
 * Pages publiques des tournois : recherche (EF01), page d'un tournoi et tableau en direct (EF02),
 * inscription (EF05), check-in (EF06), signalement.
 */
class TournoiController extends Controller
{
    private TournoiRepository $tournois;
    private InscriptionRepository $inscriptions;

    public function __construct()
    {
        $this->tournois = new TournoiRepository();
        $this->inscriptions = new InscriptionRepository();
    }

    /** Liste et recherche des tournois. */
    public function liste(): void
    {
        $jeu = trim((string) ($_GET['jeu'] ?? ''));
        $ville = trim((string) ($_GET['ville'] ?? ''));
        $etat = (string) ($_GET['etat'] ?? '');
        $date = (string) ($_GET['date'] ?? '');
        if (DateTimeImmutable::createFromFormat('!Y-m-d', $date) === false) {
            $date = '';
        }
        if (!in_array($etat, ['', 'ouverts', 'en-cours', 'termines'], true)) {
            $etat = '';
        }
        $tournois = $this->tournois->rechercher($jeu, $ville, $etat, $date);
        $inscrits = [];
        foreach ($tournois as $tournoi) {
            $inscrits[$tournoi->id] = $this->inscriptions->nombreInscrits($tournoi->id);
        }
        $this->afficher('tournois', [
            'titre' => 'Tournois',
            'tournois' => $tournois,
            'inscrits' => $inscrits,
            'recherche' => ['jeu' => $jeu, 'ville' => $ville, 'etat' => $etat, 'date' => $date],
        ]);
    }

    /** Page d'un tournoi (maquette 4). */
    public function voir(int $id): void
    {
        $utilisateur = utilisateur();
        $tournoi = $this->tournoiVisible($id, $utilisateur);

        $onglet = (string) ($_GET['onglet'] ?? 'tableau');
        if (!in_array($onglet, ['tableau', 'joueurs', 'resultats'], true)) {
            $onglet = 'tableau';
        }
        $rencontres = new RencontreRepository();
        $matchs = $rencontres->parTournoi($tournoi->id);
        $inscriptions = $this->inscriptions->parTournoi($tournoi->id);

        // Inscription de l'utilisateur connecté (pour les boutons S'inscrire / Check-in…)
        $monInscription = $utilisateur ? $this->inscriptions->active($tournoi->id, $utilisateur->id) : null;
        $positionAttente = $monInscription && $monInscription->estEnAttente()
            ? $this->inscriptions->positionAttente($monInscription) : 0;

        // Joueurs présents dans le tableau
        $participants = [];
        foreach ($matchs as $match) {
            if (($match->phase === 'principal' && $match->tour === 1) || $match->phase === 'poule') {
                foreach ([$match->joueur1Id, $match->joueur2Id] as $joueur) {
                    if ($joueur !== null) {
                        $participants[$joueur] = true;
                    }
                }
            }
        }

        // Inscrits (têtes de série d'abord, puis par date d'inscription) et liste d'attente
        $inscrits = array_values(array_filter($inscriptions, fn (Inscription $i) => $i->estInscrit()));
        usort($inscrits, fn ($a, $b) => [$a->teteDeSerie ?? 999, $a->dateInscription] <=> [$b->teteDeSerie ?? 999, $b->dateInscription]);
        $enAttente = array_values(array_filter($inscriptions, fn (Inscription $i) => $i->estEnAttente()));

        // Podium d'un tournoi terminé, dans l'ordre 1er, 2e, 3e
        $ordre = ['Vainqueur' => 1, 'Finaliste' => 2, '3e' => 3, 'Demi-finale' => 3];
        $podium = array_values(array_filter($inscrits, fn (Inscription $i) => isset($ordre[$i->resultat ?? ''])));
        usort($podium, fn ($a, $b) => $ordre[$a->resultat] <=> $ordre[$b->resultat]);

        // Match en cours de l'utilisateur connecté (bouton « Mon match : saisir le score »)
        $monMatch = null;
        foreach ($utilisateur ? $matchs : [] as $match) {
            if ($match->concerne($utilisateur->id) && !$match->estTerminee() && $match->aDeuxJoueurs()) {
                $monMatch = $match;
                break;
            }
        }
        $estOrganisateur = $utilisateur !== null && $utilisateur->id === $tournoi->organisateurId;

        $this->afficher('tournoi', [
            'titre' => $tournoi->nom,
            'tournoi' => $tournoi,
            'onglet' => $onglet,
            'vueListe' => ($_GET['vue'] ?? '') === 'liste',
            'aUnTableau' => $matchs !== [],
            'tableau' => TableauService::preparerAffichage($matchs),
            'inscrits' => $inscrits,
            'enAttente' => $enAttente,
            'participants' => $participants,
            'podium' => $podium,
            'monMatch' => $monMatch,
            'peutSignaler' => $utilisateur !== null && !$estOrganisateur && !$utilisateur->estAdmin(),
            'nbInscrits' => $this->inscriptions->nombreInscrits($tournoi->id),
            'nbParticipants' => count($participants),
            'pseudos' => (new UtilisateurRepository())->pseudos(),
            'monInscription' => $monInscription,
            'positionAttente' => $positionAttente,
            'estOrganisateur' => $estOrganisateur,
            'derniereMaj' => $rencontres->derniereMaj($tournoi->id),
        ]);
    }

    public function inscrire(int $id): void
    {
        $utilisateur = $this->exigerConnexion();
        $tournoi = $this->tournoiVisible($id, $utilisateur);
        try {
            flash((new InscriptionService())->inscrire($tournoi, $utilisateur));
        } catch (RuntimeException $erreur) {
            flash($erreur->getMessage(), 'erreur');
        }
        rediriger('/tournoi/' . $id);
    }

    public function desinscrire(int $id): void
    {
        $utilisateur = $this->exigerConnexion();
        $tournoi = $this->tournoiVisible($id, $utilisateur);
        $inscription = $this->inscriptions->active($id, $utilisateur->id);
        if ($inscription !== null) {
            try {
                (new InscriptionService())->desinscrire($inscription, $tournoi);
                flash('Vous êtes désinscrit de ' . $tournoi->nom . '.');
            } catch (RuntimeException $erreur) {
                flash($erreur->getMessage(), 'erreur');
            }
        }
        rediriger($this->retour('/tournoi/' . $id));
    }

    public function checkIn(int $id): void
    {
        $utilisateur = $this->exigerConnexion();
        $tournoi = $this->tournoiVisible($id, $utilisateur);
        $inscription = $this->inscriptions->active($id, $utilisateur->id);
        try {
            if ($inscription === null) {
                throw new RuntimeException('Vous n’êtes pas inscrit à ce tournoi.');
            }
            (new InscriptionService())->checkIn($inscription, $tournoi);
            flash('Check-in confirmé pour ' . $tournoi->nom . '. À tout à l’heure !');
        } catch (RuntimeException $erreur) {
            flash($erreur->getMessage(), 'erreur');
        }
        rediriger($this->retour('/tournoi/' . $id));
    }

    /** Formulaire pour signaler un tournoi à l'équipe (alimente EF16). */
    public function formulaireSignalement(int $id): void
    {
        $utilisateur = $this->exigerConnexion();
        $tournoi = $this->tournoiVisible($id, $utilisateur);
        $this->afficher('signaler', ['titre' => 'Signaler un tournoi', 'tournoi' => $tournoi, 'motif' => '', 'erreur' => null]);
    }

    public function signaler(int $id): void
    {
        $utilisateur = $this->exigerConnexion();
        $tournoi = $this->tournoiVisible($id, $utilisateur);
        $motif = $this->champ('motif');
        if (mb_strlen($motif) < 10 || mb_strlen($motif) > 500) {
            $this->afficher('signaler', [
                'titre' => 'Signaler un tournoi', 'tournoi' => $tournoi, 'motif' => $motif,
                'erreur' => 'Expliquez le problème en 10 à 500 caractères.',
            ], 422);
            return;
        }
        (new SignalementRepository())->creer($tournoi->id, $utilisateur->id, $motif);
        $notifications = new NotificationRepository();
        foreach ((new UtilisateurRepository())->administrateurs() as $admin) {
            $notifications->envoyer($admin, "Nouveau signalement : {$tournoi->nom}.", '/admin/signalements');
        }
        flash('Merci, l’équipe Touurnoi va examiner ce tournoi.');
        rediriger('/tournoi/' . $id);
    }

    /** Le tournoi doit exister et être visible : brouillons et tournois masqués seulement pour l'organisateur et l'équipe. */
    private function tournoiVisible(int $id, ?Utilisateur $utilisateur): Tournoi
    {
        $tournoi = $this->tournois->trouver($id);
        if ($tournoi === null) {
            $this->introuvable('Ce tournoi n’existe pas.');
        }
        $privilegie = $utilisateur !== null && ($utilisateur->estAdmin() || $utilisateur->id === $tournoi->organisateurId);
        if (($tournoi->estBrouillon() || $tournoi->masque) && !$privilegie) {
            $this->introuvable('Ce tournoi n’est pas public.');
        }
        return $tournoi;
    }
}
