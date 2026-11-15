<?php
/**
 * Données du formulaire de connexion (DTO = objet qui transporte des données).
 * Le contrôleur ne lit plus $_POST directement : il passe par ce DTO, qui vérifie la saisie.
 */
class LoginDTO
{
    public function __construct(
        public readonly string $email,
        public readonly string $motDePasse,
    ) {
    }

    public static function depuisFormulaire(array $donnees): self
    {
        return new self(
            trim((string) ($donnees['email'] ?? '')),
            (string) ($donnees['mot_de_passe'] ?? ''),
        );
    }

    /** @return array<string, string> erreurs par champ (tableau vide si la saisie est correcte) */
    public function erreurs(): array
    {
        $erreurs = [];
        if (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'Saisissez une adresse e-mail valide.';
        }
        if ($this->motDePasse === '') {
            $erreurs['mot_de_passe'] = 'Saisissez votre mot de passe.';
        }
        return $erreurs;
    }
}
