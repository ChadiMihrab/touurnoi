<?php
/**
 * Saisie du score par les joueurs (maquette 6, EF07), confirmation ou contestation par l'adversaire (EF08).
 */
class RencontreController extends Controller
{
    private RencontreRepository $rencontres;
    private NotificationRepository $notifications;

    public function __construct()
    {
        $this->rencontres = new RencontreRepository();
        $this->notifications = new NotificationRepository();
    }

    /** Écran du match : saisie, envoyé, à confirmer, litige ou terminé selon l'état. */
    public function voir(int $id): void
    {
        [$utilisateur, $match, $tournoi] = $this->charger($id, false);
        if (!$match->concerne($utilisateur->id)) {
            // L'organisateur gère les scores depuis son espace.
            if ($utilisateur->id === $tournoi->organisateurId) {
                rediriger('/organiser/tournoi/' . $tournoi->id . '?onglet=matchs');
            }
            $this->interdire('Seuls les deux joueurs du match peuvent saisir son score.');
        }
        $this->afficherEcran($match, $tournoi, $utilisateur);
    }

    public function saisir(int $id): void
    {
        [$utilisateur, $match, $tournoi] = $this->charger($id);
        if (!$match->estJouable()) {
            flash('Le score de ce match a déjà été saisi.', 'erreur');
            rediriger('/match/' . $id);
        }
        $dto = ScoreDTO::depuisSaisieJoueur($_POST, $match->joueur1Id === $utilisateur->id, $tournoi->manchesGagnantes);
        if ($erreur = $dto->erreur()) {
            $this->afficherEcran($match, $tournoi, $utilisateur, $erreur, [$dto->score1, $dto->score2]);
            return;
        }
        $this->rencontres->modifier($id, [
            'score1' => $dto->score1,
            'score2' => $dto->score2,
            'statut' => StatutMatch::SCORE_A_VALIDER->value,
            'saisiPar' => $utilisateur->id,
            'saisiLe' => time(),
        ]);
        $pseudos = (new UtilisateurRepository())->pseudos();
        $this->notifications->envoyer(
            $match->adversaireDe($utilisateur->id),
            "{$utilisateur->pseudo} a saisi le score : {$pseudos[$match->joueur1Id]} {$dto->score1}–{$dto->score2} {$pseudos[$match->joueur2Id]}. Confirmez-le ou contestez-le.",
            '/match/' . $id
        );
        rediriger('/match/' . $id);
    }

    /** « Corriger » : le joueur qui a saisi le score revient au formulaire tant que l'adversaire n'a pas répondu. */
    public function corriger(int $id): void
    {
        [$utilisateur, $match] = $this->charger($id);
        if ($match->statut === StatutMatch::SCORE_A_VALIDER && $match->saisiPar === $utilisateur->id) {
            $this->rencontres->modifier($id, ['statut' => StatutMatch::EN_COURS->value, 'saisiPar' => null, 'saisiLe' => null]);
        }
        rediriger('/match/' . $id);
    }

    public function confirmer(int $id): void
    {
        [$utilisateur, $match] = $this->charger($id);
        if ($match->statut !== StatutMatch::SCORE_A_VALIDER || $match->saisiPar === $utilisateur->id) {
            flash('Ce score ne peut pas être confirmé.', 'erreur');
            rediriger('/match/' . $id);
        }
        (new TableauService())->terminer($match, (int) $match->score1, (int) $match->score2);
        flash('Score confirmé, merci !');
        rediriger('/match/' . $id);
    }

    public function contester(int $id): void
    {
        [$utilisateur, $match, $tournoi] = $this->charger($id);
        if ($match->statut !== StatutMatch::SCORE_A_VALIDER || $match->saisiPar === $utilisateur->id) {
            flash('Ce score ne peut pas être contesté.', 'erreur');
            rediriger('/match/' . $id);
        }
        $motif = $this->champ('motif');
        if (mb_strlen($motif) < 5) {
            flash('Expliquez en quelques mots pourquoi vous contestez ce score.', 'erreur');
            rediriger('/match/' . $id);
        }
        $this->ouvrirLitige($match, $tournoi, $utilisateur, $motif);
        flash('Score contesté : l’organisateur va trancher.');
        rediriger('/match/' . $id);
    }

    /** « Signaler un problème » pendant un match (adversaire absent, matériel en panne…). */
    public function probleme(int $id): void
    {
        [$utilisateur, $match, $tournoi] = $this->charger($id);
        $this->afficher('match/probleme', [
            'titre' => 'Signaler un problème',
            'match' => $match,
            'tournoi' => $tournoi,
            'pseudos' => (new UtilisateurRepository())->pseudos(),
            'motif' => '',
            'erreur' => null,
        ]);
    }

    public function signalerProbleme(int $id): void
    {
        [$utilisateur, $match, $tournoi] = $this->charger($id);
        $motif = $this->champ('motif');
        if (mb_strlen($motif) < 5 || mb_strlen($motif) > 500) {
            $this->afficher('match/probleme', [
                'titre' => 'Signaler un problème', 'match' => $match, 'tournoi' => $tournoi,
                'pseudos' => (new UtilisateurRepository())->pseudos(), 'motif' => $motif,
                'erreur' => 'Décrivez le problème en 5 à 500 caractères.',
            ], 422);
            return;
        }
        if ($match->estTerminee() || (new LitigeRepository())->ouvertPour($match->id) !== null) {
            flash('Ce match est déjà terminé ou un litige est déjà ouvert.', 'erreur');
            rediriger('/match/' . $id);
        }
        $this->ouvrirLitige($match, $tournoi, $utilisateur, $motif);
        flash('Problème signalé : l’organisateur a été prévenu.');
        rediriger('/match/' . $id);
    }

    private function ouvrirLitige(Rencontre $match, Tournoi $tournoi, Utilisateur $auteur, string $motif): void
    {
        (new LitigeRepository())->creer($match->id, $auteur->id, $motif);
        $this->rencontres->modifier($match->id, ['statut' => StatutMatch::EN_LITIGE->value]);
        $this->notifications->envoyer($tournoi->organisateurId, "Litige ouvert par {$auteur->pseudo} dans {$tournoi->nom}.", '/organiser/tournoi/' . $tournoi->id . '?onglet=litiges');
        $this->notifications->envoyer($match->adversaireDe($auteur->id), "{$auteur->pseudo} a ouvert un litige sur votre match. L’organisateur va trancher.", '/match/' . $match->id);
    }

    /**
     * Charge le match et son tournoi, et vérifie que l'utilisateur est l'un des deux joueurs.
     * @return array{0: Utilisateur, 1: Rencontre, 2: Tournoi}
     */
    private function charger(int $id, bool $exigerJoueur = true): array
    {
        $utilisateur = $this->exigerConnexion();
        $match = $this->rencontres->trouver($id);
        $tournoi = $match ? (new TournoiRepository())->trouver($match->tournoiId) : null;
        if ($match === null || $tournoi === null) {
            $this->introuvable('Ce match n’existe pas.');
        }
        if ($exigerJoueur && !$match->concerne($utilisateur->id)) {
            $this->interdire('Seuls les deux joueurs du match peuvent faire cette action.');
        }
        return [$utilisateur, $match, $tournoi];
    }

    private function afficherEcran(Rencontre $match, Tournoi $tournoi, Utilisateur $utilisateur, ?string $erreur = null, ?array $saisie = null): void
    {
        $estJoueur1 = $match->joueur1Id === $utilisateur->id;
        $tous = $this->rencontres->parTournoi($tournoi->id);
        $etat = match (true) {
            !$match->aDeuxJoueurs() => 'attente',
            $match->statut === StatutMatch::TERMINE => 'termine',
            $match->statut === StatutMatch::EN_LITIGE => 'litige',
            $match->statut === StatutMatch::SCORE_A_VALIDER && $match->saisiPar === $utilisateur->id => 'envoye',
            $match->statut === StatutMatch::SCORE_A_VALIDER => 'a_confirmer',
            default => 'saisie',
        };
        $pseudos = (new UtilisateurRepository())->pseudos();
        // Scores vus « de mon côté » : d'abord moi, ensuite l'adversaire.
        [$score1, $score2] = $saisie ?? [$match->score1, $match->score2];
        $this->afficher('match/score', [
            'titre' => 'Saisir le score',
            'match' => $match,
            'tournoi' => $tournoi,
            'etat' => $etat,
            'erreur' => $erreur,
            'nomTour' => TableauService::nomTour($match, TableauService::contexte($tous)),
            'moi' => $utilisateur,
            'adversaire' => (new UtilisateurRepository())->trouver((int) $match->adversaireDe($utilisateur->id)),
            'scoreMoi' => (int) ($estJoueur1 ? $score1 : $score2),
            'scoreAdversaire' => (int) ($estJoueur1 ? $score2 : $score1),
            'litige' => (new LitigeRepository())->ouvertPour($match->id),
            'joueur1' => pseudo($pseudos, $match->joueur1Id),
            'joueur2' => pseudo($pseudos, $match->joueur2Id),
            'expiration' => $this->heureValidationAuto($match),
        ], $erreur ? 422 : 200);
    }

    /** Heure (sur l'horloge de la démo) à laquelle un score non confirmé sera validé tout seul. */
    private function heureValidationAuto(Rencontre $match): ?string
    {
        if ($match->saisiLe === null) {
            return null;
        }
        $restant = max(0, (int) $match->saisiLe + DELAI_VALIDATION_SCORE - time());
        return heure(maintenant()->modify('+' . $restant . ' seconds')->format('Y-m-d\TH:i'));
    }
}
