<?php
/**
 * Organisateur : personne ou association qui crée des tournois (hérite d'Utilisateur).
 */
class Organisateur extends Utilisateur
{
    public string $association;

    public function __construct(array $ligne)
    {
        parent::__construct($ligne);
        $this->association = (string) ($ligne['association'] ?? '');
    }

    public function libelleRole(): string
    {
        return 'Organisateur';
    }
}
