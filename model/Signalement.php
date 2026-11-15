<?php
/**
 * Signalement d'un tournoi par un utilisateur, traité par un administrateur (EF16).
 */
class Signalement
{
    public int $id;
    public int $tournoiId;
    public int $auteurId;
    public string $motif;
    public string $date;
    /** « EN_ATTENTE » ou « TRAITE ». */
    public string $statut;
    public ?string $decision;

    public function __construct(array $ligne)
    {
        $this->id = (int) $ligne['id'];
        $this->tournoiId = (int) $ligne['tournoiId'];
        $this->auteurId = (int) $ligne['auteurId'];
        $this->motif = (string) $ligne['motif'];
        $this->date = (string) $ligne['date'];
        $this->statut = (string) $ligne['statut'];
        $this->decision = $ligne['decision'] ?? null;
    }

    public function estEnAttente(): bool
    {
        return $this->statut === 'EN_ATTENTE';
    }
}
