<?php
/**
 * Jeu sur lequel se joue un tournoi (Street Fighter 6, Échecs, Ping-pong…).
 */
class Jeu
{
    public int $id;
    public string $nom;
    public string $plateforme;

    public function __construct(array $ligne)
    {
        $this->id = (int) $ligne['id'];
        $this->nom = (string) $ligne['nom'];
        $this->plateforme = (string) ($ligne['plateforme'] ?? '');
    }
}
