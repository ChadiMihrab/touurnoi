<?php
/**
 * Litige : ouvert quand un score est contesté ou qu'un problème est signalé.
 * L'organisateur le tranche.
 */
class Litige
{
    public int $id;
    public int $rencontreId;
    public string $motif;
    public string $dateOuverture;
    public ?string $decision;
    /** « OUVERT » ou « RESOLU ». */
    public string $statut;
    public int $ouvertPar;

    public function __construct(array $ligne)
    {
        $this->id = (int) $ligne['id'];
        $this->rencontreId = (int) $ligne['rencontreId'];
        $this->motif = (string) $ligne['motif'];
        $this->dateOuverture = (string) $ligne['dateOuverture'];
        $this->decision = $ligne['decision'] ?? null;
        $this->statut = (string) $ligne['statut'];
        $this->ouvertPar = (int) $ligne['ouvertPar'];
    }

    public function estOuvert(): bool
    {
        return $this->statut === 'OUVERT';
    }
}
