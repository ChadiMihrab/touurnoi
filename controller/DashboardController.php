<?php
/**
 * Tableau de bord (maquette 3) et « Mes tournois ».
 * Le contenu dépend du rôle : joueur ou organisateur (l'administrateur a son propre espace).
 */
class DashboardController extends Controller
{
    public function index(): void
    {
        $utilisateur = $this->exigerConnexion();
        if ($utilisateur->estAdmin()) {
            rediriger('/admin');
        }
        $commun = [
            'titre' => 'Tableau de bord',
            'nbNonLues' => (new NotificationRepository())->nombreNonLues($utilisateur->id),
        ];
        if ($utilisateur->estOrganisateur()) {
            $this->afficher('espace/organisateur', $commun + $this->donneesOrganisateur($utilisateur));
        } else {
            $this->afficher('espace/joueur', $commun + $this->donneesJoueur($utilisateur));
        }
    }

    /** Liste complète des tournois de l'utilisateur. */
    public function mesTournois(): void
    {
        $utilisateur = $this->exigerConnexion();
        if ($utilisateur->estAdmin()) {
            rediriger('/admin');
        }
        $inscriptions = new InscriptionRepository();
        $organises = (new TournoiRepository())->parOrganisateur($utilisateur->id);
        $nbInscrits = [];
        foreach ($organises as $tournoi) {
            $nbInscrits[$tournoi->id] = $inscriptions->nombreInscrits($tournoi->id);
        }
        $participations = $utilisateur->estJoueur() ? $inscriptions->parJoueur($utilisateur->id) : [];
        foreach ($participations as $inscription) {
            $inscription->positionAttente = $inscription->estEnAttente() ? $inscriptions->positionAttente($inscription) : 0;
        }
        $aVenir = array_values(array_filter($participations, fn (Inscription $i) => !$i->tournoi->estTermine()));
        $passes = array_values(array_filter($participations, fn (Inscription $i) => $i->tournoi->estTermine()));
        usort($aVenir, fn ($a, $b) => strcmp($a->tournoi->dateDebut, $b->tournoi->dateDebut)); // le plus proche d'abord
        usort($passes, fn ($a, $b) => strcmp($b->tournoi->dateDebut, $a->tournoi->dateDebut)); // le plus récent d'abord
        $this->afficher('espace/mes_tournois', [
            'titre' => 'Mes tournois',
            'nbNonLues' => (new NotificationRepository())->nombreNonLues($utilisateur->id),
            'aVenir' => $aVenir,
            'passes' => $passes,
            'organises' => $organises,
            'nbInscrits' => $nbInscrits,
        ]);
    }

    private function donneesJoueur(Utilisateur $joueur): array
    {
        $inscriptions = new InscriptionRepository();
        $toutes = $inscriptions->parJoueur($joueur->id);

        // Tournois pas encore terminés, avec la pastille à afficher
        $prochains = [];
        $checkins = [];
        foreach ($toutes as $inscription) {
            $tournoi = $inscription->tournoi;
            if ($tournoi->estTermine() || $tournoi->estBrouillon()) {
                continue;
            }
            $prochains[] = ['inscription' => $inscription, 'pastille' => $this->pastille($inscription, $inscriptions)];
            if ($tournoi->estOuvert() && $tournoi->checkinOuvert && $inscription->estInscrit() && !$inscription->checkIn) {
                $checkins[] = $tournoi;
            }
        }

        return [
            'match' => $this->matchCourant($joueur->id),
            'checkins' => $checkins,
            'prochains' => $prochains,
            'nbTournois' => count($toutes),
        ];
    }

    /** Pastille d'état d'une inscription : [texte, style]. */
    private function pastille(Inscription $inscription, InscriptionRepository $inscriptions): array
    {
        $tournoi = $inscription->tournoi;
        if ($tournoi->estEnCours()) {
            return $inscription->estInscrit() && ($inscription->checkIn || !$this->checkinUtilise($tournoi->id))
                ? ['En cours', 'direct'] : ['Non retenu', 'gris'];
        }
        if ($inscription->estEnAttente()) {
            return ['Attente n°' . $inscriptions->positionAttente($inscription), 'gris'];
        }
        if ($tournoi->checkinOuvert) {
            return $inscription->checkIn ? ['Présent', 'accent'] : ['Check-in', 'accent'];
        }
        return ['Inscrit', 'gris'];
    }

    /** Vrai si au moins un joueur du tournoi a fait son check-in. */
    private function checkinUtilise(int $tournoiId): bool
    {
        foreach ((new InscriptionRepository())->inscrits($tournoiId) as $inscription) {
            if ($inscription->checkIn) {
                return true;
            }
        }
        return false;
    }

    /** Match en cours (ou le prochain) du joueur, avec ce qu'il faut pour la carte verte. */
    private function matchCourant(int $joueurId): ?array
    {
        $tournois = new TournoiRepository();
        $priorite = [StatutMatch::EN_COURS->value => 0, StatutMatch::SCORE_A_VALIDER->value => 1, StatutMatch::EN_LITIGE->value => 2, StatutMatch::A_VENIR->value => 3];
        $candidats = array_filter(
            (new RencontreRepository())->pourJoueur($joueurId),
            fn (Rencontre $m) => !$m->estTerminee() && $m->aDeuxJoueurs()
        );
        usort($candidats, fn ($a, $b) => [$priorite[$a->statut->value], $a->tour] <=> [$priorite[$b->statut->value], $b->tour]);
        foreach ($candidats as $match) {
            $tournoi = $tournois->trouver($match->tournoiId);
            if ($tournoi === null || !$tournoi->estEnCours()) {
                continue;
            }
            $tousLesMatchs = (new RencontreRepository())->parTournoi($tournoi->id);
            $pseudos = (new UtilisateurRepository())->pseudos();
            return [
                'rencontre' => $match,
                'tournoi' => $tournoi,
                'tour' => TableauService::nomTour($match, TableauService::contexte($tousLesMatchs)),
                'joueur1' => pseudo($pseudos, $match->joueur1Id),
                'joueur2' => pseudo($pseudos, $match->joueur2Id),
            ];
        }
        return null;
    }

    private function donneesOrganisateur(Utilisateur $organisateur): array
    {
        $inscriptions = new InscriptionRepository();
        $litiges = new LitigeRepository();
        $tournois = (new TournoiRepository())->parOrganisateur($organisateur->id);
        $pseudos = (new UtilisateurRepository())->pseudos();

        $enCours = null;
        $aJouer = 0;
        $litigesOuverts = [];
        $nbJoueurs = 0;
        $lignes = [];
        foreach ($tournois as $tournoi) {
            $inscrits = $inscriptions->nombreInscrits($tournoi->id);
            if (!$tournoi->estTermine()) {
                $nbJoueurs += $inscrits;
            }
            if ($tournoi->estEnCours() && $enCours === null) {
                $enCours = $tournoi;
                foreach ((new RencontreRepository())->parTournoi($tournoi->id) as $match) {
                    if (!$match->estTerminee()) {
                        $aJouer++;
                    }
                }
            }
            foreach ($litiges->parTournoi($tournoi->id) as $litige) {
                if ($litige->estOuvert()) {
                    $match = (new RencontreRepository())->trouver($litige->rencontreId);
                    $litigesOuverts[] = [
                        'litige' => $litige,
                        'tournoi' => $tournoi,
                        'joueur1' => pseudo($pseudos, $match?->joueur1Id),
                        'joueur2' => pseudo($pseudos, $match?->joueur2Id),
                    ];
                }
            }
            $lignes[] = ['tournoi' => $tournoi, 'inscrits' => $inscrits];
        }
        // Les tournois à venir d'abord, du plus proche au plus lointain, puis les terminés.
        usort($lignes, fn ($a, $b) => [$a['tournoi']->estTermine(), $a['tournoi']->estTermine() ? 0 : strtotime($a['tournoi']->dateDebut)]
            <=> [$b['tournoi']->estTermine(), $b['tournoi']->estTermine() ? 0 : strtotime($b['tournoi']->dateDebut)]);

        return [
            'enCours' => $enCours,
            'matchsAJouer' => $aJouer,
            'litigesOuverts' => $litigesOuverts,
            'nbTournois' => count($tournois),
            'nbJoueurs' => $nbJoueurs,
            'lignes' => $lignes,
        ];
    }
}
