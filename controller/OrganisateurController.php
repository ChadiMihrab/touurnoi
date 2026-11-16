<?php
/**
 * Organisation d'un tournoi :
 *  - création ou modification en 3 étapes (maquette 5, EF11) ;
 *  - gestion des inscrits et des têtes de série (EF12) ;
 *  - lancement et génération du tableau (EF13) ;
 *  - correction des scores et litiges (EF14).
 *
 * Tout compte joueur ou organisateur peut créer un tournoi : il en devient l'organisateur,
 * et lui seul peut ensuite le gérer.
 */
class OrganisateurController extends Controller
{
    private const CLE_ASSISTANT = 'assistant_tournoi';

    private TournoiRepository $tournois;

    public function __construct()
    {
        $this->tournois = new TournoiRepository();
    }

    /* =================================================================
       Assistant de création / modification (3 étapes)
       ================================================================= */

    /** Démarre une nouvelle création. */
    public function nouveau(): void
    {
        $this->exigerRole('joueur', 'organisateur');
        $_SESSION[self::CLE_ASSISTANT] = ['tournoiId' => null, 'etapeMax' => 1, 'donnees' => (new TournoiDTO())->versTableau()];
        rediriger('/organiser/etape/1');
    }

    /** Modification d'un tournoi existant (avant son lancement) : même assistant, pré-rempli. */
    public function modifier(int $id): void
    {
        [, $tournoi] = $this->chargerTournoi($id);
        if ($tournoi->aUnTableau()) {
            flash('Le tournoi a commencé : il ne peut plus être modifié.', 'erreur');
            rediriger('/organiser/tournoi/' . $id);
        }
        $_SESSION[self::CLE_ASSISTANT] = ['tournoiId' => $id, 'etapeMax' => 3, 'donnees' => TournoiDTO::depuisTournoi($tournoi)->versTableau()];
        rediriger('/organiser/etape/1');
    }

    public function etape(int $numero): void
    {
        $this->exigerRole('joueur', 'organisateur');
        $assistant = $_SESSION[self::CLE_ASSISTANT] ?? null;
        if ($assistant === null) {
            rediriger('/organiser');
        }
        if ($numero < 1 || $numero > 3 || $numero > $assistant['etapeMax']) {
            rediriger('/organiser/etape/' . min(3, $assistant['etapeMax']));
        }
        $this->afficherEtape($numero, TournoiDTO::depuisTableau($assistant['donnees']), []);
    }

    public function enregistrerEtape(int $numero): void
    {
        $utilisateur = $this->exigerRole('joueur', 'organisateur');
        $assistant = $_SESSION[self::CLE_ASSISTANT] ?? null;
        if ($assistant === null || $numero < 1 || $numero > 3) {
            rediriger('/organiser');
        }
        $dto = TournoiDTO::depuisTableau($assistant['donnees']);

        // « Retour » : on garde la saisie sans la vérifier et on revient en arrière.
        if (isset($_POST['retour_etape'])) {
            $dto->remplirEtape($numero, $_POST);
            $_SESSION[self::CLE_ASSISTANT]['donnees'] = $dto->versTableau();
            rediriger('/organiser/etape/' . max(1, $numero - 1));
        }

        $dto->remplirEtape($numero, $_POST);
        $inscrits = $assistant['tournoiId'] ? (new InscriptionRepository())->nombreInscrits($assistant['tournoiId']) : 0;
        $erreurs = $dto->erreurs($numero, $inscrits);
        $_SESSION[self::CLE_ASSISTANT]['donnees'] = $dto->versTableau();
        if ($erreurs !== []) {
            $this->afficherEtape($numero, $dto, $erreurs, 422);
            return;
        }
        if ($numero < 3) {
            $_SESSION[self::CLE_ASSISTANT]['etapeMax'] = max($assistant['etapeMax'], $numero + 1);
            rediriger('/organiser/etape/' . ($numero + 1));
        }

        // Dernière étape : on vérifie tout puis on enregistre.
        foreach ([1, 2] as $etape) {
            if ($dto->erreurs($etape, $inscrits) !== []) {
                rediriger('/organiser/etape/' . $etape);
            }
        }
        $id = $this->enregistrer($dto, $assistant['tournoiId'], $utilisateur);
        unset($_SESSION[self::CLE_ASSISTANT]);
        flash($assistant['tournoiId'] ? 'Modifications enregistrées.' : ($dto->publication === 'publier'
            ? 'Tournoi créé : les inscriptions sont ouvertes !' : 'Tournoi enregistré en brouillon.'));
        rediriger('/organiser/tournoi/' . $id);
    }

    /** Bouton « Fermer » : enregistre un brouillon si l'étape 1 est complète, sinon abandonne. */
    public function fermer(): void
    {
        $utilisateur = $this->exigerRole('joueur', 'organisateur');
        $assistant = $_SESSION[self::CLE_ASSISTANT] ?? null;
        unset($_SESSION[self::CLE_ASSISTANT]);
        if ($assistant !== null && $assistant['tournoiId'] === null) {
            $dto = TournoiDTO::depuisTableau($assistant['donnees']);
            if ($dto->erreurs(1) === [] && $dto->erreurs(2) === []) {
                $dto->publication = 'brouillon';
                $this->enregistrer($dto, null, $utilisateur);
                flash('Brouillon enregistré. Vous le retrouverez dans « Mes tournois ».');
                rediriger('/mes-tournois');
            }
        }
        rediriger('/tableau-de-bord');
    }

    private function enregistrer(TournoiDTO $dto, ?int $tournoiId, Utilisateur $utilisateur): int
    {
        $champs = $dto->champsTournoi();
        if ($tournoiId !== null) {
            $tournoi = $this->tournois->trouver($tournoiId);
            if ($tournoi->estBrouillon() && $dto->publication === 'publier') {
                $champs['statut'] = StatutTournoi::INSCRIPTIONS_OUVERTES->value;
            }
            $this->tournois->modifier($tournoiId, $champs);
            return $tournoiId;
        }
        $champs['statut'] = $dto->publication === 'publier'
            ? StatutTournoi::INSCRIPTIONS_OUVERTES->value : StatutTournoi::BROUILLON->value;
        $champs['organisateurId'] = $utilisateur->id;
        return $this->tournois->creer($champs);
    }

    private function afficherEtape(int $numero, TournoiDTO $dto, array $erreurs, int $code = 200): void
    {
        $assistant = $_SESSION[self::CLE_ASSISTANT];
        $jeu = (new JeuRepository())->trouver($dto->jeuId);
        $this->afficher('organisateur/etape' . $numero, [
            'titre' => ($assistant['tournoiId'] ? 'Modifier le tournoi' : 'Nouveau tournoi') . ' — étape ' . $numero,
            'dto' => $dto,
            'erreurs' => $erreurs,
            'etape' => $numero,
            'etapeMax' => $assistant['etapeMax'],
            'modification' => $assistant['tournoiId'] !== null,
            'jeux' => (new JeuRepository())->tous(),
            'jeuChoisi' => $jeu,
            // Étape 3 : horaires du check-in, d'après la date saisie à l'étape 1
            'horairesCheckin' => $numero === 3 && $dto->erreurs(1) === []
                ? Tournoi::horairesCheckin($dto->date . 'T' . $dto->heure) : null,
        ], $code);
    }

    /* =================================================================
       Gestion d'un tournoi
       ================================================================= */

    public function gerer(int $id): void
    {
        [$utilisateur, $tournoi] = $this->chargerTournoi($id);
        $onglet = (string) ($_GET['onglet'] ?? '');
        if (!in_array($onglet, ['inscrits', 'matchs', 'litiges'], true)) {
            $onglet = $tournoi->aUnTableau() ? 'matchs' : 'inscrits';
        }
        $inscriptions = new InscriptionRepository();
        $rencontreRepo = new RencontreRepository();
        $rencontres = $rencontreRepo->parTournoi($id);
        $tableau = TableauService::preparerAffichage($rencontres);

        // Inscrits, puis liste d'attente avec la position de chacun
        $tous = $inscriptions->parTournoi($id);
        $inscrits = array_values(array_filter($tous, fn (Inscription $i) => $i->estInscrit()));
        $attente = array_values(array_filter($tous, fn (Inscription $i) => $i->estEnAttente()));
        $positions = [];
        foreach ($attente as $index => $inscription) {
            $positions[$inscription->id] = $index + 1;
        }

        // Matchs à gérer, rangés par tour : sans les exemptions ni les matchs restés vides
        $aGerer = array_filter($rencontres, fn (Rencontre $m) => !$m->exempt && !($m->estTerminee() && $m->vainqueurId === null));
        $parTour = [];
        foreach ($aGerer as $match) {
            $parTour[$tableau['noms'][$match->id]['long']][] = $match;
        }

        // Litiges (ouverts d'abord) avec leur match
        $litiges = [];
        foreach ((new LitigeRepository())->parTournoi($id) as $litige) {
            $match = $rencontreRepo->trouver($litige->rencontreId);
            if ($match !== null) {
                $litiges[] = ['litige' => $litige, 'match' => $match, 'tour' => $tableau['noms'][$match->id]['long']];
            }
        }

        $this->afficher('organisateur/gestion', [
            'titre' => 'Gérer · ' . $tournoi->nom,
            'nbNonLues' => (new NotificationRepository())->nombreNonLues($utilisateur->id),
            'tournoi' => $tournoi,
            'onglet' => $onglet,
            'aUnTableau' => $rencontres !== [],
            'inscrits' => $inscrits,
            'attente' => $attente,
            'positions' => $positions,
            'nbInscrits' => $inscriptions->nombreInscrits($id),
            'presents' => count(array_filter($inscrits, fn (Inscription $i) => $i->checkIn)),
            'matchsJoues' => count(array_filter($aGerer, fn (Rencontre $m) => $m->estTerminee())),
            'matchsTotal' => count($aGerer),
            'parTour' => $parTour,
            'litiges' => $litiges,
            'litigesOuverts' => count(array_filter($litiges, fn (array $l) => $l['litige']->estOuvert())),
            // Règles d'affichage des actions
            'editionTetes' => $tournoi->placement === 'tetes' && $rencontres === [],
            'retirable' => $tournoi->estOuvert() || $tournoi->estBrouillon(), // après le lancement, le tableau est figé
            'pseudos' => (new UtilisateurRepository())->pseudos(),
        ]);
    }

    public function publier(int $id): void
    {
        [, $tournoi] = $this->chargerTournoi($id);
        if ($tournoi->estBrouillon()) {
            $this->tournois->modifier($id, ['statut' => StatutTournoi::INSCRIPTIONS_OUVERTES->value]);
            flash('Tournoi publié : les inscriptions sont ouvertes.');
        }
        rediriger('/organiser/tournoi/' . $id);
    }

    /** Ouvre ou ferme le check-in (règle : 1 h avant le début ; ici l'organisateur le déclenche). */
    public function basculerCheckIn(int $id): void
    {
        [, $tournoi] = $this->chargerTournoi($id);
        if (!$tournoi->estOuvert()) {
            flash('Le check-in n’est possible que tant que les inscriptions sont ouvertes.', 'erreur');
            rediriger('/organiser/tournoi/' . $id);
        }
        $ouvert = !$tournoi->checkinOuvert;
        $this->tournois->modifier($id, ['checkinOuvert' => $ouvert]);
        if ($ouvert) {
            $notifications = new NotificationRepository();
            foreach ((new InscriptionRepository())->inscrits($id) as $inscription) {
                if (!$inscription->checkIn) {
                    $notifications->envoyer($inscription->joueurId, "Le check-in de {$tournoi->nom} est ouvert : confirmez votre présence avant {$tournoi->finCheckin()}.", '/tableau-de-bord');
                }
            }
        }
        flash($ouvert ? 'Check-in ouvert : les joueurs ont été prévenus.' : 'Check-in fermé.');
        rediriger('/organiser/tournoi/' . $id);
    }

    /** lancerTournoi() du diagramme : génère le tableau. */
    public function lancer(int $id): void
    {
        [, $tournoi] = $this->chargerTournoi($id);
        try {
            $nombre = (new TableauService())->lancer($tournoi);
            flash("Tournoi lancé avec {$nombre} joueurs : le tableau est en ligne.");
            rediriger('/organiser/tournoi/' . $id . '?onglet=matchs');
        } catch (RuntimeException $erreur) {
            flash($erreur->getMessage(), 'erreur');
            rediriger('/organiser/tournoi/' . $id);
        }
    }

    public function tetesDeSerie(int $id): void
    {
        [, $tournoi] = $this->chargerTournoi($id);
        if ($tournoi->aUnTableau()) {
            flash('Le tableau est déjà généré.', 'erreur');
            rediriger('/organiser/tournoi/' . $id);
        }
        $inscriptions = new InscriptionRepository();
        $valeurs = [];
        foreach ($inscriptions->inscrits($id) as $inscription) {
            $saisie = trim((string) ($_POST['tetes'][$inscription->id] ?? ''));
            $valeur = ctype_digit($saisie) && (int) $saisie > 0 ? (int) $saisie : null;
            if ($valeur !== null && in_array($valeur, $valeurs, true)) {
                flash("La tête de série n°{$valeur} est donnée deux fois.", 'erreur');
                rediriger('/organiser/tournoi/' . $id . '?onglet=inscrits');
            }
            $valeurs[$inscription->id] = $valeur;
        }
        foreach ($valeurs as $inscriptionId => $valeur) {
            $inscriptions->modifier($inscriptionId, ['teteDeSerie' => $valeur]);
        }
        flash('Têtes de série enregistrées.');
        rediriger('/organiser/tournoi/' . $id . '?onglet=inscrits');
    }

    public function supprimer(int $id): void
    {
        [, $tournoi] = $this->chargerTournoi($id);
        if (!$tournoi->estBrouillon()) {
            flash('Seul un brouillon peut être supprimé.', 'erreur');
            rediriger('/organiser/tournoi/' . $id);
        }
        $this->tournois->supprimer($id);
        flash('Brouillon supprimé.');
        rediriger('/mes-tournois');
    }

    /**
     * Démonstration : complète le tournoi avec des comptes joueurs de test (8 au plus),
     * pour essayer le lancement et les trois formats sans créer les comptes à la main.
     */
    public function joueursDemo(int $id): void
    {
        [, $tournoi] = $this->chargerTournoi($id);
        $retour = '/organiser/tournoi/' . $id . '?onglet=inscrits';
        if (!$tournoi->estOuvert()) {
            flash('Les inscriptions de ce tournoi ne sont pas ouvertes.', 'erreur');
            rediriger('/organiser/tournoi/' . $id);
        }
        $inscriptions = new InscriptionRepository();
        $aAjouter = min(8, $tournoi->nbPlaces - $inscriptions->nombreInscrits($id));
        if ($aAjouter <= 0) {
            flash('Le tournoi est déjà complet.', 'erreur');
            rediriger($retour);
        }
        $candidats = array_filter(
            (new UtilisateurRepository())->tous(),
            fn (Utilisateur $u) => $u->estJoueur() && !$u->banni && !$u->supprime
                && $u->id !== $tournoi->organisateurId && $inscriptions->active($id, $u->id) === null
        );
        shuffle($candidats);
        $ajoutes = 0;
        foreach (array_slice($candidats, 0, $aAjouter) as $joueur) {
            $nouvelle = $inscriptions->creer($id, $joueur->id, StatutInscription::INSCRIT);
            if ($tournoi->checkinOuvert) {
                $inscriptions->modifier($nouvelle, ['checkIn' => true]);
            }
            $ajoutes++;
        }
        flash(pluriel($ajoutes, 'joueur de démo ajouté', 'joueurs de démo ajoutés') . '.');
        rediriger($retour);
    }

    /** Retirer un joueur (EF12). */
    public function retirer(int $inscriptionId): void
    {
        $inscription = (new InscriptionRepository())->trouver($inscriptionId);
        if ($inscription === null || $inscription->tournoi === null) {
            $this->introuvable();
        }
        [, $tournoi] = $this->chargerTournoi($inscription->tournoiId);
        try {
            (new InscriptionService())->retirer($inscription, $tournoi);
            flash(($inscription->joueur?->pseudo ?? 'Le joueur') . ' a été retiré du tournoi.');
        } catch (RuntimeException $erreur) {
            flash($erreur->getMessage(), 'erreur');
        }
        rediriger('/organiser/tournoi/' . $tournoi->id . '?onglet=inscrits');
    }

    /** Corriger le score d'un match (EF14). */
    public function corrigerScore(int $matchId): void
    {
        $match = (new RencontreRepository())->trouver($matchId);
        if ($match === null) {
            $this->introuvable();
        }
        [, $tournoi] = $this->chargerTournoi($match->tournoiId);
        $retour = '/organiser/tournoi/' . $tournoi->id . '?onglet=matchs';
        if (!$match->aDeuxJoueurs() || $match->exempt || !$this->corrigeable($match)) {
            flash('Ce score ne peut plus être modifié : la suite du tableau a déjà été jouée.', 'erreur');
            rediriger($retour);
        }
        $dto = ScoreDTO::depuisFormulaire($_POST, $tournoi->manchesGagnantes);
        if ($erreur = $dto->erreur()) {
            flash($erreur, 'erreur');
            rediriger($retour);
        }
        $litige = (new LitigeRepository())->ouvertPour($matchId);
        (new TableauService())->terminer($match, $dto->score1, $dto->score2, 'par l’organisateur');
        if ($litige !== null) {
            (new LitigeRepository())->resoudre($litige->id, 'Score fixé par l’organisateur.');
        }
        flash('Score enregistré.');
        rediriger($retour);
    }

    /** Trancher un litige (EF14). */
    public function trancher(int $litigeId): void
    {
        $litiges = new LitigeRepository();
        $litige = $litiges->trouver($litigeId);
        $match = $litige ? (new RencontreRepository())->trouver($litige->rencontreId) : null;
        if ($litige === null || $match === null) {
            $this->introuvable();
        }
        [, $tournoi] = $this->chargerTournoi($match->tournoiId);
        $retour = '/organiser/tournoi/' . $tournoi->id . '?onglet=litiges';
        if (!$litige->estOuvert()) {
            rediriger($retour);
        }
        $dto = ScoreDTO::depuisFormulaire($_POST, $tournoi->manchesGagnantes);
        $decision = $this->champ('decision');
        if ($erreur = $dto->erreur()) {
            flash($erreur, 'erreur');
            rediriger($retour);
        }
        if (mb_strlen($decision) < 5) {
            flash('Expliquez votre décision en quelques mots : les deux joueurs la recevront.', 'erreur');
            rediriger($retour);
        }
        (new TableauService())->terminer($match, $dto->score1, $dto->score2, 'après litige');
        $litiges->resoudre($litigeId, $decision);
        $notifications = new NotificationRepository();
        foreach ([$match->joueur1Id, $match->joueur2Id] as $joueur) {
            $notifications->envoyer($joueur, "Litige tranché par l’organisateur : {$decision}", '/tournoi/' . $tournoi->id);
        }
        flash('Litige tranché.');
        rediriger($retour);
    }

    /** Un score se corrige tant que les matchs qui en dépendent n'ont pas commencé. */
    private function corrigeable(Rencontre $match): bool
    {
        foreach ((new RencontreRepository())->suivants($match->id) as $suivant) {
            if ($suivant->exempt) {
                continue;
            }
            if ($suivant->estTerminee() || in_array($suivant->statut, [StatutMatch::SCORE_A_VALIDER, StatutMatch::EN_LITIGE], true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Charge un tournoi et vérifie que l'utilisateur en est l'organisateur.
     * @return array{0: Utilisateur, 1: Tournoi}
     */
    private function chargerTournoi(int $id): array
    {
        $utilisateur = $this->exigerConnexion();
        $tournoi = $this->tournois->trouver($id);
        if ($tournoi === null) {
            $this->introuvable('Ce tournoi n’existe pas.');
        }
        if ($tournoi->organisateurId !== $utilisateur->id) {
            $this->interdire('Seul l’organisateur de ce tournoi peut le gérer.');
        }
        return [$utilisateur, $tournoi];
    }
}
