<?php
/**
 * Administration : comptes et rôles (EF15), liste des jeux (EF15), tournois signalés (EF16).
 */
class AdminController extends Controller
{
    private UtilisateurRepository $utilisateurs;

    public function __construct()
    {
        $this->utilisateurs = new UtilisateurRepository();
    }

    public function index(): void
    {
        $admin = $this->exigerRole('admin');
        $tournois = (new TournoiRepository())->tous();
        $signalements = (new SignalementRepository())->enAttente();
        // Six derniers tournois publiés, du plus récent au plus ancien
        $recents = array_values(array_filter($tournois, fn (Tournoi $t) => !$t->estBrouillon()));
        usort($recents, fn ($a, $b) => strcmp($b->dateDebut, $a->dateDebut));
        // Signalement le plus récent (carte « À traiter »)
        $dernier = null;
        foreach ($signalements as $signalement) {
            if ($dernier === null || $signalement->date > $dernier->date) {
                $dernier = $signalement;
            }
        }
        $this->afficher('admin/index', [
            'titre' => 'Administration',
            'nbNonLues' => (new NotificationRepository())->nombreNonLues($admin->id),
            'nbUtilisateurs' => $this->utilisateurs->nombre(),
            'nbTournois' => count(array_filter($tournois, fn (Tournoi $t) => !$t->estBrouillon())),
            'signalements' => $signalements,
            'dernier' => $dernier,
            'recents' => array_slice($recents, 0, 6),
            'tournois' => $this->indexTournois($tournois),
            'pseudos' => $this->utilisateurs->pseudos(),
        ]);
    }

    /* ---------- Comptes ---------- */

    public function utilisateurs(): void
    {
        $admin = $this->exigerRole('admin');
        $recherche = trim((string) ($_GET['q'] ?? ''));
        $this->afficher('admin/utilisateurs', [
            'titre' => 'Utilisateurs',
            'nbNonLues' => (new NotificationRepository())->nombreNonLues($admin->id),
            'recherche' => $recherche,
            'liste' => $this->utilisateurs->tous($recherche),
        ]);
    }

    public function changerRole(int $id): void
    {
        $admin = $this->exigerRole('admin');
        $cible = $this->utilisateurs->trouver($id);
        $role = $this->champ('role');
        if ($cible === null || $cible->id === $admin->id || !in_array($role, ['joueur', 'organisateur', 'admin'], true)) {
            flash('Ce rôle ne peut pas être modifié.', 'erreur');
        } else {
            $this->utilisateurs->modifier($id, ['role' => $role]);
            (new NotificationRepository())->envoyer($id, 'Votre compte est désormais : ' . ['joueur' => 'joueur', 'organisateur' => 'organisateur', 'admin' => 'administrateur'][$role] . '.');
            flash("Rôle de {$cible->pseudo} modifié.");
        }
        rediriger('/admin/utilisateurs');
    }

    public function basculerBannissement(int $id): void
    {
        $admin = $this->exigerRole('admin');
        $cible = $this->utilisateurs->trouver($id);
        if ($cible === null || $cible->id === $admin->id) {
            flash('Ce compte ne peut pas être suspendu.', 'erreur');
        } else {
            $this->utilisateurs->modifier($id, ['banni' => !$cible->banni]);
            flash($cible->banni ? "Le compte de {$cible->pseudo} est réactivé." : "Le compte de {$cible->pseudo} est suspendu.");
        }
        rediriger('/admin/utilisateurs');
    }

    /* ---------- Jeux ---------- */

    public function jeux(): void
    {
        $admin = $this->exigerRole('admin');
        $this->afficherJeux($admin);
    }

    public function ajouterJeu(): void
    {
        $admin = $this->exigerRole('admin');
        $jeux = new JeuRepository();
        $nom = $this->champ('nom');
        $plateforme = $this->champ('plateforme');
        $erreurs = [];
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 40) {
            $erreurs['nom'] = 'Le nom du jeu fait entre 2 et 40 caractères.';
        } elseif ($jeux->existe($nom)) {
            $erreurs['nom'] = 'Ce jeu est déjà dans la liste.';
        }
        if (mb_strlen($plateforme) > 30) {
            $erreurs['plateforme'] = 'La plateforme fait 30 caractères maximum.';
        }
        if ($erreurs !== []) {
            $this->afficherJeux($admin, ['nom' => $nom, 'plateforme' => $plateforme], $erreurs, 422);
            return;
        }
        $jeux->creer($nom, $plateforme);
        flash("{$nom} a été ajouté à la liste des jeux.");
        rediriger('/admin/jeux');
    }

    public function supprimerJeu(int $id): void
    {
        $this->exigerRole('admin');
        $jeux = new JeuRepository();
        $jeu = $jeux->trouver($id);
        if ($jeu === null) {
            $this->introuvable();
        }
        if ($jeux->nombreTournois($id) > 0) {
            flash("{$jeu->nom} est utilisé par des tournois : il ne peut pas être supprimé.", 'erreur');
        } else {
            $jeux->supprimer($id);
            flash("{$jeu->nom} a été supprimé.");
        }
        rediriger('/admin/jeux');
    }

    private function afficherJeux(Utilisateur $admin, array $valeurs = [], array $erreurs = [], int $code = 200): void
    {
        $jeux = new JeuRepository();
        $liste = $jeux->tous();
        $usage = [];
        foreach ($liste as $jeu) {
            $usage[$jeu->id] = $jeux->nombreTournois($jeu->id);
        }
        $this->afficher('admin/jeux', [
            'titre' => 'Jeux',
            'nbNonLues' => (new NotificationRepository())->nombreNonLues($admin->id),
            'jeux' => $liste,
            'usage' => $usage,
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
        ], $code);
    }

    /* ---------- Signalements ---------- */

    public function signalements(): void
    {
        $admin = $this->exigerRole('admin');
        $tous = (new SignalementRepository())->tous();
        $this->afficher('admin/signalements', [
            'titre' => 'Signalements',
            'nbNonLues' => (new NotificationRepository())->nombreNonLues($admin->id),
            // À traiter d'abord ; les signalements déjà traités, du plus récent au plus ancien
            'enAttente' => array_values(array_filter($tous, fn (Signalement $s) => $s->estEnAttente())),
            'traites' => array_reverse(array_values(array_filter($tous, fn (Signalement $s) => !$s->estEnAttente()))),
            'tournois' => $this->indexTournois((new TournoiRepository())->tous()),
            'pseudos' => $this->utilisateurs->pseudos(),
        ]);
    }

    /** modererTournoi() du diagramme : le tournoi n'est plus visible du public. */
    public function masquer(int $id): void
    {
        $this->exigerRole('admin');
        $signalements = new SignalementRepository();
        $signalement = $signalements->trouver($id);
        $tournoi = $signalement ? (new TournoiRepository())->trouver($signalement->tournoiId) : null;
        if ($signalement === null || $tournoi === null) {
            $this->introuvable();
        }
        (new TournoiRepository())->modifier($tournoi->id, ['masque' => true]);
        // Tous les signalements de ce tournoi sont traités en même temps.
        foreach ($signalements->enAttente() as $autre) {
            if ($autre->tournoiId === $tournoi->id) {
                $signalements->traiter($autre->id, 'Tournoi masqué.');
            }
        }
        (new NotificationRepository())->envoyer($tournoi->organisateurId, "Votre tournoi {$tournoi->nom} a été masqué par l’équipe Touurnoi après un signalement.");
        flash("{$tournoi->nom} est masqué : il n’apparaît plus sur le site.");
        rediriger('/admin/signalements');
    }

    public function ignorer(int $id): void
    {
        $this->exigerRole('admin');
        $signalements = new SignalementRepository();
        if ($signalements->trouver($id) === null) {
            $this->introuvable();
        }
        $signalements->traiter($id, 'Aucune action : le tournoi respecte les règles.');
        flash('Signalement classé sans suite.');
        rediriger('/admin/signalements');
    }

    /** @return array<int, Tournoi> */
    private function indexTournois(array $tournois): array
    {
        $index = [];
        foreach ($tournois as $tournoi) {
            $index[$tournoi->id] = $tournoi;
        }
        return $index;
    }
}
