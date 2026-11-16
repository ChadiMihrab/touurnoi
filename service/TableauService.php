<?php
/**
 * Règles du tableau d'un tournoi :
 *  - génération des matchs au lancement (genererTableau() du diagramme) ;
 *  - enregistrement d'un résultat et passage du vainqueur au match suivant ;
 *  - joueurs exempts, mise en jeu des matchs quand un poste se libère ;
 *  - fin du tournoi et calcul des résultats.
 */
class TableauService
{
    private RencontreRepository $rencontres;
    private TournoiRepository $tournois;
    private InscriptionRepository $inscriptions;
    private UtilisateurRepository $utilisateurs;
    private NotificationRepository $notifications;

    public function __construct()
    {
        $this->rencontres = new RencontreRepository();
        $this->tournois = new TournoiRepository();
        $this->inscriptions = new InscriptionRepository();
        $this->utilisateurs = new UtilisateurRepository();
        $this->notifications = new NotificationRepository();
    }

    /* =================================================================
       1. Lancement du tournoi
       ================================================================= */

    /**
     * Lance le tournoi : crée tous les matchs selon le format choisi.
     * Si le check-in a été utilisé, seuls les joueurs présents participent.
     * Renvoie le nombre de joueurs dans le tableau.
     */
    public function lancer(Tournoi $tournoi): int
    {
        if (!$tournoi->estOuvert()) {
            throw new RuntimeException('Ce tournoi ne peut pas être lancé.');
        }
        $inscrits = $this->inscriptions->inscrits($tournoi->id);
        $presents = array_values(array_filter($inscrits, fn (Inscription $i) => $i->checkIn));
        $participants = $presents !== [] ? $presents : $inscrits;
        if (count($participants) < 2) {
            throw new RuntimeException('Il faut au moins 2 joueurs pour lancer le tournoi.');
        }

        // Ordre des joueurs : têtes de série (1, 2, 3…) ou tirage au sort.
        if ($tournoi->placement === 'tetes') {
            usort($participants, fn (Inscription $a, Inscription $b) =>
                ($a->teteDeSerie ?? PHP_INT_MAX) <=> ($b->teteDeSerie ?? PHP_INT_MAX)
                ?: strcmp($a->dateInscription, $b->dateInscription));
        } else {
            shuffle($participants);
        }
        $joueurs = array_map(fn (Inscription $i) => $i->joueurId, $participants);

        match ($tournoi->format) {
            FormatTournoi::ELIMINATION_SIMPLE => $this->genererElimination($tournoi, $joueurs, false),
            FormatTournoi::DOUBLE_ELIMINATION => $this->genererElimination($tournoi, $joueurs, true),
            FormatTournoi::POULES => $this->genererPoules($tournoi, $joueurs),
        };
        $this->tournois->modifier($tournoi->id, ['statut' => StatutTournoi::EN_COURS->value, 'checkinOuvert' => false]);

        $lien = '/tournoi/' . $tournoi->id;
        foreach ($inscrits as $inscription) {
            $participe = in_array($inscription->joueurId, $joueurs, true);
            $this->notifications->envoyer($inscription->joueurId, $participe
                ? "{$tournoi->nom} commence : le tableau est en ligne."
                : "{$tournoi->nom} a commencé sans vous : votre check-in n’a pas été fait.", $lien);
        }
        foreach ($this->inscriptions->enAttente($tournoi->id) as $attente) {
            $this->notifications->envoyer($attente->joueurId, "{$tournoi->nom} a commencé : la liste d’attente est close.", $lien);
        }

        $this->propager($tournoi->id);
        $this->demarrerMatchsLibres($tournoi->id);
        return count($joueurs);
    }

    /**
     * Élimination simple, ou double élimination (tableau principal + tableau des perdants + grande finale).
     * Chaque match indique d'où viennent ses joueurs (source1 / source2).
     */
    private function genererElimination(Tournoi $tournoi, array $joueurs, bool $double): void
    {
        $taille = 2;
        while ($taille < count($joueurs)) {
            $taille *= 2;
        }
        $ordre = self::ordreDesTetes($taille);
        $nbTours = (int) round(log($taille, 2));

        // Tableau principal
        $principal = [];
        for ($tour = 1; $tour <= $nbTours; $tour++) {
            for ($position = 0; $position < intdiv($taille, 2 ** $tour); $position++) {
                $ligne = $this->nouvelleRencontre($tournoi, 'principal', $tour, $position);
                if ($tour === 1) {
                    // Les places sans joueur (au-delà du nombre d'inscrits) donnent des exempts aux meilleures têtes de série.
                    $ligne['joueur1Id'] = $joueurs[$ordre[2 * $position] - 1] ?? null;
                    $ligne['joueur2Id'] = $joueurs[$ordre[2 * $position + 1] - 1] ?? null;
                } else {
                    $ligne['source1'] = ['type' => 'gagnant', 'rencontreId' => $principal[$tour - 1][2 * $position]];
                    $ligne['source2'] = ['type' => 'gagnant', 'rencontreId' => $principal[$tour - 1][2 * $position + 1]];
                }
                $principal[$tour][$position] = $this->rencontres->creer($ligne);
            }
        }
        if (!$double) {
            return;
        }

        // Tableau des perdants : 2 × (nombre de tours − 1) tours.
        $perdants = [];
        $nbToursPerdants = 2 * ($nbTours - 1);
        for ($tour = 1; $tour <= $nbToursPerdants; $tour++) {
            $niveau = intdiv($tour + 1, 2);
            $nbMatchs = intdiv($taille, 2 ** ($niveau + 1));
            for ($position = 0; $position < $nbMatchs; $position++) {
                $ligne = $this->nouvelleRencontre($tournoi, 'perdants', $tour, $position);
                if ($tour === 1) {
                    // Les perdants du 1er tour se rencontrent deux par deux.
                    $ligne['source1'] = ['type' => 'perdant', 'rencontreId' => $principal[1][2 * $position]];
                    $ligne['source2'] = ['type' => 'perdant', 'rencontreId' => $principal[1][2 * $position + 1]];
                } elseif ($tour % 2 === 0) {
                    // Les qualifiés rencontrent les perdants du tour suivant du tableau principal (ordre inversé
                    // pour éviter de rejouer tout de suite le même adversaire).
                    $ligne['source1'] = ['type' => 'gagnant', 'rencontreId' => $perdants[$tour - 1][$position]];
                    $ligne['source2'] = ['type' => 'perdant', 'rencontreId' => $principal[$niveau + 1][$nbMatchs - 1 - $position]];
                } else {
                    $ligne['source1'] = ['type' => 'gagnant', 'rencontreId' => $perdants[$tour - 1][2 * $position]];
                    $ligne['source2'] = ['type' => 'gagnant', 'rencontreId' => $perdants[$tour - 1][2 * $position + 1]];
                }
                $perdants[$tour][$position] = $this->rencontres->creer($ligne);
            }
        }

        // Grande finale : vainqueur du tableau principal contre vainqueur du tableau des perdants.
        $finale = $this->nouvelleRencontre($tournoi, 'finale', 1, 0);
        $finale['source1'] = ['type' => 'gagnant', 'rencontreId' => $principal[$nbTours][0]];
        $finale['source2'] = $nbToursPerdants > 0
            ? ['type' => 'gagnant', 'rencontreId' => $perdants[$nbToursPerdants][0]]
            : ['type' => 'perdant', 'rencontreId' => $principal[$nbTours][0]];
        $this->rencontres->creer($finale);
    }

    /** Poules : chaque joueur rencontre tous les joueurs de sa poule. */
    private function genererPoules(Tournoi $tournoi, array $joueurs): void
    {
        $nbPoules = count($joueurs) <= 6 ? 1 : (int) ceil(count($joueurs) / 4);
        $poules = array_fill(0, $nbPoules, []);
        foreach ($joueurs as $index => $joueur) {
            // Répartition « en serpentin » (A B C C B A…) pour équilibrer les têtes de série.
            $rangee = intdiv($index, $nbPoules);
            $poule = $rangee % 2 === 0 ? $index % $nbPoules : $nbPoules - 1 - $index % $nbPoules;
            $poules[$poule][] = $joueur;
        }
        $position = 0;
        foreach ($poules as $numero => $membres) {
            foreach (self::journees($membres) as $journee => $paires) {
                foreach ($paires as [$joueur1, $joueur2]) {
                    $ligne = $this->nouvelleRencontre($tournoi, 'poule', $journee + 1, $position++);
                    $ligne['groupe'] = chr(65 + $numero);
                    $ligne['joueur1Id'] = $joueur1;
                    $ligne['joueur2Id'] = $joueur2;
                    $this->rencontres->creer($ligne);
                }
            }
        }
    }

    private function nouvelleRencontre(Tournoi $tournoi, string $phase, int $tour, int $position): array
    {
        $heure = date_objet($tournoi->dateDebut)->modify('+' . (($tour - 1) * 30) . ' minutes');
        return [
            'tournoiId' => $tournoi->id, 'phase' => $phase, 'tour' => $tour, 'position' => $position, 'groupe' => null,
            'joueur1Id' => null, 'joueur2Id' => null, 'score1' => null, 'score2' => null,
            'statut' => StatutMatch::A_VENIR->value, 'poste' => $position % NB_POSTES + 1,
            'heurePrevue' => $heure->format('H:i'), 'saisiPar' => null, 'saisiLe' => null,
            'vainqueurId' => null, 'exempt' => false, 'source1' => null, 'source2' => null, 'majLe' => time(),
        ];
    }

    /** Ordre classique des têtes de série. Pour 8 joueurs : 1-8, 4-5, 2-7, 3-6. */
    public static function ordreDesTetes(int $taille): array
    {
        $ordre = [1, 2];
        while (count($ordre) < $taille) {
            $somme = count($ordre) * 2 + 1;
            $suivant = [];
            foreach ($ordre as $tete) {
                $suivant[] = $tete;
                $suivant[] = $somme - $tete;
            }
            $ordre = $suivant;
        }
        return $ordre;
    }

    /** Méthode « du cercle » : liste des journées d'une poule où chacun rencontre tout le monde une fois. */
    private static function journees(array $joueurs): array
    {
        if (count($joueurs) % 2 === 1) {
            $joueurs[] = null; // joueur fictif : celui qui le rencontre est au repos
        }
        $nombre = count($joueurs);
        $journees = [];
        for ($journee = 0; $journee < $nombre - 1; $journee++) {
            $paires = [];
            for ($i = 0; $i < $nombre / 2; $i++) {
                $a = $joueurs[$i];
                $b = $joueurs[$nombre - 1 - $i];
                if ($a !== null && $b !== null) {
                    $paires[] = [$a, $b];
                }
            }
            $journees[] = $paires;
            // Rotation : le premier joueur reste fixe, les autres tournent.
            $joueurs = array_merge([$joueurs[0], $joueurs[$nombre - 1]], array_slice($joueurs, 1, $nombre - 2));
        }
        return $journees;
    }

    /* =================================================================
       2. Résultats des matchs
       ================================================================= */

    /**
     * designerVainqueur() du diagramme : enregistre le score final, met à jour
     * le bilan des joueurs et fait avancer le tableau.
     */
    public function terminer(Rencontre $match, int $score1, int $score2, string $precision = ''): void
    {
        if (!$match->aDeuxJoueurs() || $score1 === $score2) {
            throw new RuntimeException('Score invalide : il faut un vainqueur.');
        }
        $vainqueur = $score1 > $score2 ? $match->joueur1Id : $match->joueur2Id;
        $perdant = $vainqueur === $match->joueur1Id ? $match->joueur2Id : $match->joueur1Id;
        $ancienVainqueur = $match->estTerminee() && !$match->exempt ? $match->vainqueurId : null;

        $this->rencontres->modifier($match->id, [
            'score1' => $score1,
            'score2' => $score2,
            'statut' => StatutMatch::TERMINE->value,
            'vainqueurId' => $vainqueur,
        ]);

        // Bilan des joueurs (corrigé si l'organisateur change le vainqueur d'un match déjà terminé).
        if ($ancienVainqueur === null) {
            $this->utilisateurs->ajusterBilan($vainqueur, 1, 0);
            $this->utilisateurs->ajusterBilan($perdant, 0, 1);
        } elseif ($ancienVainqueur !== $vainqueur) {
            $this->utilisateurs->ajusterBilan($vainqueur, 1, -1);
            $this->utilisateurs->ajusterBilan($perdant, -1, 1);
        }

        $pseudos = $this->utilisateurs->pseudos();
        $texte = "{$pseudos[$match->joueur1Id]} {$score1}–{$score2} {$pseudos[$match->joueur2Id]}";
        $message = 'Score validé' . ($precision !== '' ? ' ' . $precision : '') . ' : ' . $texte . '.';
        foreach ([$match->joueur1Id, $match->joueur2Id] as $joueur) {
            $this->notifications->envoyer($joueur, $message, '/tournoi/' . $match->tournoiId);
        }

        $this->propager($match->tournoiId);
        $this->demarrerMatchsLibres($match->tournoiId);
        $this->verifierFin($match->tournoiId);
    }

    /** Règle de gestion : un score sans réponse de l'adversaire pendant 10 minutes est validé. */
    public function validerScoresExpires(): void
    {
        foreach ($this->rencontres->aValiderAvant(time() - DELAI_VALIDATION_SCORE) as $match) {
            $this->terminer($match, (int) $match->score1, (int) $match->score2, 'automatiquement (pas de réponse en 10 min)');
        }
    }

    /* =================================================================
       3. Avancement du tableau
       ================================================================= */

    /**
     * Place les vainqueurs (et les perdants en double élimination) dans les matchs suivants.
     * Un joueur sans adversaire possible passe directement au tour suivant (exempt).
     */
    public function propager(int $tournoiId): void
    {
        do {
            $changement = false;
            $matchs = $this->rencontres->parTournoi($tournoiId);
            $parId = [];
            foreach ($matchs as $match) {
                $parId[$match->id] = $match;
            }

            foreach ($matchs as $match) {
                if ($match->estTerminee()) {
                    continue;
                }
                $sourcesConnues = true;
                $maj = [];
                foreach ([1 => $match->source1, 2 => $match->source2] as $numero => $source) {
                    if ($source === null) {
                        continue; // joueur placé dès la création du tableau
                    }
                    $origine = $parId[$source['rencontreId']] ?? null;
                    if ($origine === null || !$origine->estTerminee()) {
                        $sourcesConnues = false;
                        continue;
                    }
                    $joueur = $source['type'] === 'gagnant' ? $origine->vainqueurId : $origine->perdantId();
                    $champ = 'joueur' . $numero . 'Id';
                    if ($match->$champ !== $joueur) {
                        $maj[$champ] = $joueur;
                        $match->$champ = $joueur;
                    }
                }
                if ($maj !== []) {
                    $this->rencontres->modifier($match->id, $maj);
                    $changement = true;
                }
                if ($sourcesConnues && !$match->aDeuxJoueurs()) {
                    $this->rencontres->modifier($match->id, [
                        'statut' => StatutMatch::TERMINE->value,
                        'vainqueurId' => $match->joueur1Id ?? $match->joueur2Id,
                        'exempt' => true,
                    ]);
                    $changement = true;
                }
            }
        } while ($changement);
    }

    /** Met en jeu les matchs prêts dès qu'un poste est libre, et prévient les deux joueurs. */
    public function demarrerMatchsLibres(int $tournoiId): void
    {
        $tournoi = $this->tournois->trouver($tournoiId);
        if ($tournoi === null || !$tournoi->estEnCours()) {
            return;
        }
        $matchs = $this->rencontres->parTournoi($tournoiId);
        $occupes = [];          // postes pris
        $joueursOccupes = [];   // joueurs déjà sur un match (en poules, un joueur a plusieurs matchs prêts)
        foreach ($matchs as $match) {
            if (in_array($match->statut, [StatutMatch::EN_COURS, StatutMatch::SCORE_A_VALIDER, StatutMatch::EN_LITIGE], true)) {
                if ($match->poste !== null) {
                    $occupes[$match->poste] = true;
                }
                $joueursOccupes[$match->joueur1Id] = true;
                $joueursOccupes[$match->joueur2Id] = true;
            }
        }
        $pseudos = $this->utilisateurs->pseudos();
        $contexte = self::contexte($matchs);
        foreach ($matchs as $match) {
            if ($match->statut !== StatutMatch::A_VENIR || !$match->aDeuxJoueurs()
                || isset($joueursOccupes[$match->joueur1Id]) || isset($joueursOccupes[$match->joueur2Id])) {
                continue;
            }
            $poste = ($match->poste !== null && !isset($occupes[$match->poste])) ? $match->poste : $this->posteLibre($occupes);
            if ($poste === null) {
                break; // tous les postes sont pris
            }
            $occupes[$poste] = true;
            $joueursOccupes[$match->joueur1Id] = true;
            $joueursOccupes[$match->joueur2Id] = true;
            $this->rencontres->modifier($match->id, ['statut' => StatutMatch::EN_COURS->value, 'poste' => $poste]);
            $tour = self::nomTour($match, $contexte);
            $this->notifications->envoyer($match->joueur1Id, "{$tour} contre {$pseudos[$match->joueur2Id]} : c’est à vous, poste {$poste}.", '/match/' . $match->id);
            $this->notifications->envoyer($match->joueur2Id, "{$tour} contre {$pseudos[$match->joueur1Id]} : c’est à vous, poste {$poste}.", '/match/' . $match->id);
        }
    }

    private function posteLibre(array $occupes): ?int
    {
        for ($poste = 1; $poste <= NB_POSTES; $poste++) {
            if (!isset($occupes[$poste])) {
                return $poste;
            }
        }
        return null;
    }

    /** Quand tous les matchs sont terminés : résultats de chaque joueur et tournoi clôturé (cloturer()). */
    public function verifierFin(int $tournoiId): void
    {
        $tournoi = $this->tournois->trouver($tournoiId);
        if ($tournoi === null || !$tournoi->estEnCours()) {
            return;
        }
        $matchs = $this->rencontres->parTournoi($tournoiId);
        if ($matchs === []) {
            return;
        }
        foreach ($matchs as $match) {
            if (!$match->estTerminee()) {
                return;
            }
        }
        $resultats = $tournoi->format === FormatTournoi::POULES
            ? $this->resultatsPoules($matchs)
            : $this->resultatsElimination($matchs);
        foreach ($this->inscriptions->inscrits($tournoiId) as $inscription) {
            $resultat = $resultats[$inscription->joueurId] ?? null;
            if ($resultat === null) {
                continue;
            }
            $this->inscriptions->modifier($inscription->id, ['resultat' => $resultat]);
            $this->notifications->envoyer($inscription->joueurId, "{$tournoi->nom} est terminé. Votre résultat : {$resultat}.", '/tournoi/' . $tournoiId . '?onglet=resultats');
        }
        $this->tournois->modifier($tournoiId, ['statut' => StatutTournoi::TERMINE->value]);
    }

    private function resultatsElimination(array $matchs): array
    {
        $contexte = self::contexte($matchs);
        $resultats = [];
        // Du premier tour à la finale : la dernière défaite d'un joueur donne son résultat.
        foreach ($matchs as $match) {
            if ($match->exempt || $match->vainqueurId === null) {
                continue;
            }
            $resultats[$match->perdantId()] = ($match->phase === 'perdants' && $match->tour === $contexte['perdants'])
                ? '3e'
                : self::nomTour($match, $contexte);
        }
        $finale = self::matchFinal($matchs);
        if ($finale !== null && $finale->vainqueurId !== null) {
            $resultats[$finale->vainqueurId] = 'Vainqueur';
            if ($finale->perdantId() !== null) {
                $resultats[$finale->perdantId()] = 'Finaliste';
            }
        }
        return $resultats;
    }

    private function resultatsPoules(array $matchs): array
    {
        $resultats = [];
        $parPoule = self::organiser($matchs)['poule'];
        foreach ($parPoule as $groupe => $matchsPoule) {
            foreach (self::classementPoule($matchsPoule) as $index => $ligne) {
                $resultats[$ligne['joueurId']] = count($parPoule) === 1
                    ? ($index === 0 ? 'Vainqueur' : rang($index + 1))
                    : rang($index + 1) . ' de la poule ' . $groupe;
            }
        }
        return $resultats;
    }

    /* =================================================================
       4. Outils pour l'affichage
       ================================================================= */

    /** Range les matchs par phase et par tour (ou par poule) pour dessiner le tableau. */
    public static function organiser(array $matchs): array
    {
        $tableau = ['principal' => [], 'perdants' => [], 'finale' => [], 'poule' => []];
        foreach ($matchs as $match) {
            if ($match->phase === 'poule') {
                $tableau['poule'][$match->groupe][] = $match;
            } else {
                $tableau[$match->phase][$match->tour][] = $match;
            }
        }
        return $tableau;
    }

    /** Nombre de tours de chaque phase, utile pour nommer les tours. */
    public static function contexte(array $matchs): array
    {
        $contexte = ['principal' => 0, 'perdants' => 0, 'double' => false];
        foreach ($matchs as $match) {
            if ($match->phase === 'principal' || $match->phase === 'perdants') {
                $contexte[$match->phase] = max($contexte[$match->phase], $match->tour);
            }
            if ($match->phase === 'finale') {
                $contexte['double'] = true;
            }
        }
        return $contexte;
    }

    /** Nom d'un tour : « Demi-finale », « Quart de finale »… ($court = libellé de colonne : « Demies »). */
    public static function nomTour(Rencontre $match, array $contexte, bool $court = false): string
    {
        if ($match->phase === 'poule') {
            return 'Poule ' . $match->groupe;
        }
        if ($match->phase === 'finale') {
            return 'Grande finale';
        }
        if ($match->phase === 'perdants') {
            if ($match->tour === $contexte['perdants']) {
                return 'Finale des perdants';
            }
            return $court ? 'Perdants · tour ' . $match->tour : 'Tableau des perdants, tour ' . $match->tour;
        }
        $ecart = $contexte['principal'] - $match->tour;
        if ($contexte['double'] && $ecart === 0) {
            return $court ? 'Finale gagnants' : 'Finale du tableau principal';
        }
        $noms = $court
            ? ['Finale', 'Demies', 'Quarts', 'Huitièmes', 'Seizièmes']
            : ['Finale', 'Demi-finale', 'Quart de finale', 'Huitième de finale', 'Seizième de finale'];
        return $noms[$ecart] ?? ($court ? 'Tour ' . $match->tour : rang($match->tour) . ' tour');
    }

    /** Le match qui désigne le vainqueur du tournoi. */
    /**
     * Prépare tout ce qu'il faut pour AFFICHER un tableau (page publique, gestion) :
     * les contrôleurs l'appellent et les vues n'ont plus qu'à parcourir ces listes, sans rien calculer.
     * @param Rencontre[] $matchs
     */
    public static function preparerAffichage(array $matchs): array
    {
        $contexte = self::contexte($matchs);
        $noms = [];     // id du match → nom du tour, court (« Demies ») et long (« Demi-finale »)
        $parTour = [];  // nom long du tour → matchs (version liste du tableau)
        $enJeu = null;  // un match en train de se jouer (encart « En ce moment »)
        foreach ($matchs as $match) {
            $noms[$match->id] = ['court' => self::nomTour($match, $contexte, true), 'long' => self::nomTour($match, $contexte)];
            $parTour[$noms[$match->id]['long']][] = $match;
            if ($enJeu === null && $match->statut === StatutMatch::EN_COURS && $match->aDeuxJoueurs()) {
                $enJeu = $match;
            }
        }
        $structure = self::organiser($matchs);
        $classements = [];
        foreach ($structure['poule'] as $groupe => $matchsPoule) {
            $classements[$groupe] = self::classementPoule($matchsPoule);
        }
        $joues = array_filter($matchs, fn (Rencontre $m) => $m->estTerminee() && !$m->exempt && $m->vainqueurId !== null);
        return [
            'structure' => $structure,
            'double' => $contexte['double'],
            'noms' => $noms,
            'parTour' => $parTour,
            'classements' => $classements,
            'joues' => array_reverse(array_values($joues)), // le plus récent d'abord
            'prochain' => self::prochainMatch($matchs),
            'enJeu' => $enJeu,
            'finale' => self::matchFinal($matchs),
        ];
    }

    /** Prochain match à lancer (encart « Prochain match ») : à venir, deux joueurs connus, le plus tôt prévu. */
    public static function prochainMatch(array $matchs): ?Rencontre
    {
        $candidats = array_values(array_filter(
            $matchs,
            fn (Rencontre $m) => $m->statut === StatutMatch::A_VENIR && $m->aDeuxJoueurs()
        ));
        usort($candidats, fn (Rencontre $a, Rencontre $b) => [$a->heurePrevue ?? '99:99', $a->tour, $a->position]
            <=> [$b->heurePrevue ?? '99:99', $b->tour, $b->position]);
        return $candidats[0] ?? null;
    }

    public static function matchFinal(array $matchs): ?Rencontre
    {
        $final = null;
        foreach ($matchs as $match) {
            if ($match->phase === 'finale') {
                return $match;
            }
            if ($match->phase === 'principal' && ($final === null || $match->tour > $final->tour)) {
                $final = $match;
            }
        }
        return $final;
    }

    /** Classement d'une poule : victoires, puis différence de manches, puis manches gagnées. */
    public static function classementPoule(array $matchs): array
    {
        $lignes = [];
        foreach ($matchs as $match) {
            foreach ([$match->joueur1Id, $match->joueur2Id] as $joueur) {
                $lignes[$joueur] ??= ['joueurId' => $joueur, 'joues' => 0, 'victoires' => 0, 'defaites' => 0, 'pour' => 0, 'contre' => 0];
            }
            if (!$match->estTerminee() || $match->exempt) {
                continue;
            }
            foreach ([[$match->joueur1Id, $match->score1, $match->score2], [$match->joueur2Id, $match->score2, $match->score1]] as [$joueur, $pour, $contre]) {
                $lignes[$joueur]['joues']++;
                $lignes[$joueur]['pour'] += (int) $pour;
                $lignes[$joueur]['contre'] += (int) $contre;
                $lignes[$joueur][$match->vainqueurId === $joueur ? 'victoires' : 'defaites']++;
            }
        }
        $lignes = array_values($lignes);
        usort($lignes, fn ($a, $b) => [$b['victoires'], $b['pour'] - $b['contre'], $b['pour']]
            <=> [$a['victoires'], $a['pour'] - $a['contre'], $a['pour']]);
        return $lignes;
    }
}
