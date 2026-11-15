<?php
/**
 * Profil : informations, mot de passe, historique (EF10) et suppression du compte (RGPD).
 */
class ProfilController extends Controller
{
    private UtilisateurRepository $utilisateurs;

    public function __construct()
    {
        $this->utilisateurs = new UtilisateurRepository();
    }

    public function index(): void
    {
        $utilisateur = $this->exigerConnexion();
        $this->afficherProfil($utilisateur);
    }

    /** modifierProfil() du diagramme. */
    public function modifier(): void
    {
        $utilisateur = $this->exigerConnexion();
        $valeurs = [
            'prenom' => $this->champ('prenom'),
            'pseudo' => $this->champ('pseudo'),
            'email' => $this->champ('email'),
            'association' => $this->champ('association'),
        ];
        $erreurs = [];
        if ($valeurs['prenom'] === '' || mb_strlen($valeurs['prenom']) > 40) {
            $erreurs['prenom'] = 'Saisissez votre prénom (40 caractères maximum).';
        }
        if (!preg_match('/^[\p{L}\p{N}_.\-]{3,20}$/u', $valeurs['pseudo'])) {
            $erreurs['pseudo'] = 'Le pseudo fait de 3 à 20 caractères : lettres, chiffres, « _ », « . » ou « - ».';
        } elseif ($this->utilisateurs->pseudoPris($valeurs['pseudo'], $utilisateur->id)) {
            $erreurs['pseudo'] = 'Ce pseudo est déjà pris.';
        }
        if (!filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'Saisissez une adresse e-mail valide.';
        } elseif ($this->utilisateurs->emailPris($valeurs['email'], $utilisateur->id)) {
            $erreurs['email'] = 'Un autre compte utilise déjà cette adresse.';
        }
        if ($utilisateur->estOrganisateur() && $valeurs['association'] === '') {
            $erreurs['association'] = 'Indiquez le nom de votre association ou de votre structure.';
        }
        if ($erreurs !== []) {
            $this->afficherProfil($utilisateur, $valeurs, $erreurs, 422);
            return;
        }
        $champs = ['prenom' => $valeurs['prenom'], 'pseudo' => $valeurs['pseudo'], 'email' => $valeurs['email']];
        if ($utilisateur->estOrganisateur()) {
            $champs['association'] = $valeurs['association'];
        }
        $this->utilisateurs->modifier($utilisateur->id, $champs);
        flash('Profil enregistré.');
        rediriger('/profil');
    }

    public function changerMotDePasse(): void
    {
        $utilisateur = $this->exigerConnexion();
        $actuel = (string) ($_POST['actuel'] ?? '');
        $nouveau = (string) ($_POST['nouveau'] ?? '');
        $erreurs = [];
        if (!$utilisateur->verifierMotDePasse($actuel)) {
            $erreurs['actuel'] = 'Le mot de passe actuel est incorrect.';
        }
        if (mb_strlen($nouveau) < 8) {
            $erreurs['nouveau'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        } elseif ($nouveau !== ($_POST['confirmation'] ?? '')) {
            $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
        }
        if ($erreurs !== []) {
            $this->afficherProfil($utilisateur, [], $erreurs, 422);
            return;
        }
        $this->utilisateurs->changerMotDePasse($utilisateur->id, $nouveau);
        flash('Mot de passe modifié.');
        rediriger('/profil');
    }

    /** Droit à l'effacement (RGPD) : données personnelles supprimées, inscriptions à venir annulées. */
    public function supprimer(): void
    {
        $utilisateur = $this->exigerConnexion();
        if ($utilisateur->estAdmin()) {
            flash('Un compte administrateur ne peut pas être supprimé depuis cette page.', 'erreur');
            rediriger('/profil');
        }
        if (!$utilisateur->verifierMotDePasse((string) ($_POST['mot_de_passe'] ?? ''))) {
            $this->afficherProfil($utilisateur, [], ['suppression' => 'Mot de passe incorrect : le compte n’a pas été supprimé.'], 422);
            return;
        }
        (new InscriptionRepository())->annulerPourJoueur($utilisateur->id);
        $this->utilisateurs->anonymiser($utilisateur->id);
        unset($_SESSION['utilisateur_id']);
        session_regenerate_id(true);
        flash('Votre compte a été supprimé.');
        rediriger('/');
    }

    private function afficherProfil(Utilisateur $utilisateur, array $valeurs = [], array $erreurs = [], int $code = 200): void
    {
        $historique = [];
        if ($utilisateur->estJoueur()) {
            foreach ((new InscriptionRepository())->parJoueur($utilisateur->id) as $inscription) {
                if ($inscription->tournoi->estTermine()) {
                    $historique[] = $inscription;
                }
            }
            usort($historique, fn ($a, $b) => strcmp($b->tournoi->dateDebut, $a->tournoi->dateDebut)); // le plus récent d'abord
        }
        $this->afficher('espace/profil', [
            'titre' => 'Mon profil',
            'nbNonLues' => (new NotificationRepository())->nombreNonLues($utilisateur->id),
            'valeurs' => $valeurs + [
                'prenom' => $utilisateur->prenom,
                'pseudo' => $utilisateur->pseudo,
                'email' => $utilisateur->email,
                'association' => $utilisateur instanceof Organisateur ? $utilisateur->association : '',
            ],
            'erreurs' => $erreurs,
            'historique' => $historique,
        ], $code);
    }
}
