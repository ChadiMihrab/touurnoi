<?php
/**
 * Inscription : relie un joueur à un tournoi.
 * Porte ce qui dépend des deux : la tête de série et le check-in.
 */
class Inscription
{
    public int $id;
    public int $joueurId;
    public int $tournoiId;
    public string $dateInscription;
    public ?int $teteDeSerie;
    public bool $checkIn;
    public StatutInscription $statut;
    /** Résultat final une fois le tournoi terminé (« Vainqueur », « Demi-finale »…). */
    public ?string $resultat;

    /** Remplis par le dépôt quand on en a besoin. */
    public ?Utilisateur $joueur = null;
    public ?Tournoi $tournoi = null;
    /** Position dans la liste d'attente (calculée pour l'affichage). */
    public int $positionAttente = 0;

    public function __construct(array $ligne)
    {
        $this->id = (int) $ligne['id'];
        $this->joueurId = (int) $ligne['joueurId'];
        $this->tournoiId = (int) $ligne['tournoiId'];
        $this->dateInscription = (string) $ligne['dateInscription'];
        $this->teteDeSerie = isset($ligne['teteDeSerie']) ? (int) $ligne['teteDeSerie'] : null;
        $this->checkIn = (bool) ($ligne['checkIn'] ?? false);
        $this->statut = StatutInscription::from($ligne['statut']);
        $this->resultat = $ligne['resultat'] ?? null;
    }

    public function estInscrit(): bool
    {
        return $this->statut === StatutInscription::INSCRIT;
    }

    public function estEnAttente(): bool
    {
        return $this->statut === StatutInscription::LISTE_ATTENTE;
    }
}
