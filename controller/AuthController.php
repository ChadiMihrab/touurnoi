<?php
/**
 * Connexion, création de compte, mot de passe oublié, déconnexion (EF03, EF04).
 * Reprend l'AuthController du cours, complété et sécurisé.
 */
class AuthController extends Controller
{
    private UtilisateurRepository $utilisateurs;

    public function __construct()
    {
        $this->utilisateurs = new UtilisateurRepository();
    }

    /* ---------- Connexion (maquette 2) ---------- */

    public function connexion(): void
    {
        if ($utilisateur = utilisateur()) {
            rediriger($utilisateur->accueil());
        }
        $this->afficher('auth/connexion', [
            'titre' => 'Connexion',
            'retour' => chemin_interne($_GET['retour'] ?? null, ''),
            'valeurs' => [],
            'erreurs' => [],
        ]);
    }

    public function connecter(): void
    {
        $dto = LoginDTO::depuisFormulaire($_POST);
        $retour = chemin_interne($_POST['retour'] ?? null, '');
        $erreurs = $dto->erreurs();

        if ($erreurs === []) {
            $utilisateur = $this->utilisateurs->trouverParEmail($dto->email);
            if ($utilisateur === null || !$utilisateur->verifierMotDePasse($dto->motDePasse)) {
                // Même message dans les deux cas : on ne révèle pas si l'adresse existe.
                $erreurs['general'] = 'E-mail ou mot de passe incorrect.';
            } elseif ($utilisateur->banni) {
                $erreurs['general'] = 'Ce compte a été suspendu par un administrateur.';
            } else {
                session_regenerate_id(true); // nouvel identifiant de session à chaque connexion
                $_SESSION['utilisateur_id'] = $utilisateur->id;
                flash('Bonjour ' . $utilisateur->prenomOuPseudo() . ' !');
                rediriger($retour !== '' ? $retour : $utilisateur->accueil());
            }
        }

        $this->afficher('auth/connexion', [
            'titre' => 'Connexion',
            'retour' => $retour,
            'valeurs' => ['email' => $dto->email],
            'erreurs' => $erreurs,
        ], 422);
    }

    /* ---------- Création de compte ---------- */

    public function inscription(): void
    {
        if ($utilisateur = utilisateur()) {
            rediriger($utilisateur->accueil());
        }
        $this->afficher('auth/inscription', ['titre' => 'Créer un compte', 'valeurs' => ['role' => 'joueur'], 'erreurs' => []]);
    }

    public function inscrire(): void
    {
        $dto = RegisterDTO::depuisFormulaire($_POST);
        $erreurs = $dto->erreurs($this->utilisateurs);
        if ($erreurs !== []) {
            $valeurs = $_POST;
            unset($valeurs['mot_de_passe'], $valeurs['confirmation']); // on ne renvoie jamais un mot de passe
            $this->afficher('auth/inscription', ['titre' => 'Créer un compte', 'valeurs' => $valeurs, 'erreurs' => $erreurs], 422);
            return;
        }
        $utilisateur = $this->utilisateurs->creer($dto);
        (new NotificationRepository())->envoyer($utilisateur->id, 'Bienvenue sur Touurnoi ! Trouvez un tournoi près de chez vous.', '/tournois');
        session_regenerate_id(true);
        $_SESSION['utilisateur_id'] = $utilisateur->id;
        flash('Compte créé. Bienvenue ' . $utilisateur->prenomOuPseudo() . ' !');
        rediriger($utilisateur->accueil());
    }

    /* ---------- Mot de passe oublié (simulation de l'e-mail) ---------- */

    public function motDePasseOublie(): void
    {
        $this->afficher('auth/oubli', ['titre' => 'Mot de passe oublié', 'valeurs' => [], 'erreurs' => [], 'lienDemo' => null]);
    }

    public function envoyerLien(): void
    {
        $email = $this->champ('email');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->afficher('auth/oubli', [
                'titre' => 'Mot de passe oublié', 'valeurs' => ['email' => $email],
                'erreurs' => ['email' => 'Saisissez une adresse e-mail valide.'], 'lienDemo' => null,
            ], 422);
            return;
        }
        $lienDemo = null;
        $utilisateur = $this->utilisateurs->trouverParEmail($email);
        if ($utilisateur !== null) {
            // En vrai, ce lien partirait par e-mail. Ici, on l'affiche pour la démonstration.
            $jeton = bin2hex(random_bytes(16));
            $_SESSION['reinitialisation'] = ['jeton' => $jeton, 'utilisateur' => $utilisateur->id, 'expire' => time() + 3600];
            $lienDemo = '/nouveau-mot-de-passe?jeton=' . $jeton;
        }
        $this->afficher('auth/oubli', [
            'titre' => 'Mot de passe oublié', 'valeurs' => ['email' => $email], 'erreurs' => [],
            'envoye' => true, 'lienDemo' => $lienDemo,
        ]);
    }

    public function nouveauMotDePasse(): void
    {
        $jeton = (string) ($_GET['jeton'] ?? '');
        if (!$this->jetonValide($jeton)) {
            flash('Ce lien n’est plus valable. Recommencez.', 'erreur');
            rediriger('/mot-de-passe-oublie');
        }
        $this->afficher('auth/nouveau_mdp', ['titre' => 'Nouveau mot de passe', 'jeton' => $jeton, 'erreurs' => []]);
    }

    public function enregistrerMotDePasse(): void
    {
        $jeton = $this->champ('jeton');
        if (!$this->jetonValide($jeton)) {
            flash('Ce lien n’est plus valable. Recommencez.', 'erreur');
            rediriger('/mot-de-passe-oublie');
        }
        $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
        $erreurs = [];
        if (mb_strlen($motDePasse) < 8) {
            $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($motDePasse !== ($_POST['confirmation'] ?? '')) {
            $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
        }
        if ($erreurs !== []) {
            $this->afficher('auth/nouveau_mdp', ['titre' => 'Nouveau mot de passe', 'jeton' => $jeton, 'erreurs' => $erreurs], 422);
            return;
        }
        $this->utilisateurs->changerMotDePasse($_SESSION['reinitialisation']['utilisateur'], $motDePasse);
        unset($_SESSION['reinitialisation']);
        flash('Mot de passe modifié. Vous pouvez vous connecter.');
        rediriger('/connexion');
    }

    private function jetonValide(string $jeton): bool
    {
        $demande = $_SESSION['reinitialisation'] ?? null;
        return $demande !== null && $jeton !== '' && hash_equals($demande['jeton'], $jeton) && $demande['expire'] > time();
    }

    /* ---------- Déconnexion ---------- */

    public function deconnecter(): void
    {
        unset($_SESSION['utilisateur_id']);
        session_regenerate_id(true);
        flash('Vous êtes déconnecté. À bientôt !');
        rediriger('/');
    }
}
