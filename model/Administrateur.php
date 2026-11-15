<?php
/**
 * Administrateur : membre de l'équipe Touurnoi (hérite d'Utilisateur).
 */
class Administrateur extends Utilisateur
{
    public int $niveauAcces;

    public function __construct(array $ligne)
    {
        parent::__construct($ligne);
        $this->niveauAcces = (int) ($ligne['niveauAcces'] ?? 1);
    }

    public function libelleRole(): string
    {
        return 'Administrateur';
    }
}
