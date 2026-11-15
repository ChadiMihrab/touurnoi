<?php
/**
 * Utilisateur : classe abstraite du diagramme de classes.
 * Joueur, Organisateur et Administrateur en héritent.
 */
abstract class Utilisateur
{
    public int $id;
    public string $prenom;
    public string $pseudo;
    public string $email;
    /** Empreinte du mot de passe (password_hash), jamais le mot de passe lui-même. */
    public string $motDePasse;
    public string $role;
    public string $dateInscription;
    public bool $banni;
    public bool $supprime;

    public function __construct(array $ligne)
    {
        $this->id = (int) $ligne['id'];
        $this->prenom = (string) ($ligne['prenom'] ?? '');
        $this->pseudo = (string) $ligne['pseudo'];
        $this->email = (string) $ligne['email'];
        $this->motDePasse = (string) $ligne['motDePasse'];
        $this->role = (string) $ligne['role'];
        $this->dateInscription = (string) $ligne['dateInscription'];
        $this->banni = (bool) ($ligne['banni'] ?? false);
        $this->supprime = (bool) ($ligne['supprime'] ?? false);
    }

    /** Crée le bon type d'utilisateur selon son rôle (Joueur, Organisateur ou Administrateur). */
    public static function depuisTableau(array $ligne): self
    {
        return match ($ligne['role']) {
            'organisateur' => new Organisateur($ligne),
            'admin' => new Administrateur($ligne),
            default => new Joueur($ligne),
        };
    }

    /** seConnecter() du diagramme : vérifie le mot de passe saisi. */
    public function verifierMotDePasse(string $motDePasse): bool
    {
        return password_verify($motDePasse, $this->motDePasse);
    }

    /** Prénom pour saluer l'utilisateur (« Salut Noa »), sinon son pseudo. */
    public function prenomOuPseudo(): string
    {
        return $this->prenom !== '' ? $this->prenom : $this->pseudo;
    }

    public function estJoueur(): bool
    {
        return $this->role === 'joueur';
    }

    public function estOrganisateur(): bool
    {
        return $this->role === 'organisateur';
    }

    public function estAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Page d'accueil de l'espace connecté selon le rôle. */
    public function accueil(): string
    {
        return $this->estAdmin() ? '/admin' : '/tableau-de-bord';
    }

    abstract public function libelleRole(): string;
}
