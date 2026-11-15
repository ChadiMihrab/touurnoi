<?php
/**
 * Données du formulaire de création de compte.
 */
class RegisterDTO
{
    public function __construct(
        public readonly string $prenom,
        public readonly string $pseudo,
        public readonly string $email,
        public readonly string $motDePasse,
        public readonly string $confirmation,
        public readonly string $role,
        public readonly string $association,
        public readonly bool $conditions,
    ) {
    }

    public static function depuisFormulaire(array $donnees): self
    {
        return new self(
            trim((string) ($donnees['prenom'] ?? '')),
            trim((string) ($donnees['pseudo'] ?? '')),
            trim((string) ($donnees['email'] ?? '')),
            (string) ($donnees['mot_de_passe'] ?? ''),
            (string) ($donnees['confirmation'] ?? ''),
            (string) ($donnees['role'] ?? 'joueur'),
            trim((string) ($donnees['association'] ?? '')),
            isset($donnees['conditions']),
        );
    }

    /** @return array<string, string> erreurs par champ */
    public function erreurs(UtilisateurRepository $utilisateurs): array
    {
        $erreurs = [];
        if ($this->prenom === '' || mb_strlen($this->prenom) > 40) {
            $erreurs['prenom'] = 'Saisissez votre prénom (40 caractères maximum).';
        }
        if (!preg_match('/^[\p{L}\p{N}_.\-]{3,20}$/u', $this->pseudo)) {
            $erreurs['pseudo'] = 'Le pseudo fait de 3 à 20 caractères : lettres, chiffres, « _ », « . » ou « - ».';
        } elseif ($utilisateurs->pseudoPris($this->pseudo)) {
            $erreurs['pseudo'] = 'Ce pseudo est déjà pris.';
        }
        if (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'Saisissez une adresse e-mail valide.';
        } elseif ($utilisateurs->emailPris($this->email)) {
            $erreurs['email'] = 'Un compte existe déjà avec cette adresse.';
        }
        if (mb_strlen($this->motDePasse) < 8) {
            $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($this->motDePasse !== $this->confirmation) {
            $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
        }
        if (!in_array($this->role, ['joueur', 'organisateur'], true)) {
            $erreurs['role'] = 'Choisissez un type de compte.';
        } elseif ($this->role === 'organisateur' && $this->association === '') {
            $erreurs['association'] = 'Indiquez le nom de votre association ou de votre structure.';
        }
        if (!$this->conditions) {
            $erreurs['conditions'] = 'Vous devez accepter les conditions d’utilisation.';
        }
        return $erreurs;
    }
}
