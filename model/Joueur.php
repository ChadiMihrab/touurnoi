<?php
/**
 * Joueur : participant aux tournois (hérite d'Utilisateur).
 */
class Joueur extends Utilisateur
{
    public int $classement;
    public int $nbVictoires;
    public int $nbDefaites;

    public function __construct(array $ligne)
    {
        parent::__construct($ligne);
        $this->classement = (int) ($ligne['classement'] ?? 0);
        $this->nbVictoires = (int) ($ligne['nbVictoires'] ?? 0);
        $this->nbDefaites = (int) ($ligne['nbDefaites'] ?? 0);
    }

    public function libelleRole(): string
    {
        return 'Joueur';
    }
}
