<?php
/**
 * Tournoi : classe centrale du diagramme de classes.
 */
class Tournoi
{
    public int $id;
    public string $nom;
    public int $jeuId;
    /** Variante facultative du jeu, ex. « Blitz » pour les échecs. */
    public ?string $variante;
    public string $dateDebut;
    public string $lieu;
    public string $ville;
    public int $nbPlaces;
    public FormatTournoi $format;
    /** Nombre de manches à gagner pour remporter un match (1, 2 ou 3). */
    public int $manchesGagnantes;
    /** « tirage » (tirage au sort) ou « tetes » (têtes de série). */
    public string $placement;
    public StatutTournoi $statut;
    public int $organisateurId;
    public bool $checkinOuvert;
    /** Masqué par un administrateur après un signalement. */
    public bool $masque;
    public string $description;

    /** Rempli par le dépôt (TournoiRepository). */
    public ?Jeu $jeu = null;

    public function __construct(array $ligne)
    {
        $this->id = (int) $ligne['id'];
        $this->nom = (string) $ligne['nom'];
        $this->jeuId = (int) $ligne['jeuId'];
        $this->variante = ($ligne['variante'] ?? '') !== '' ? (string) $ligne['variante'] : null;
        $this->dateDebut = (string) $ligne['dateDebut'];
        $this->lieu = (string) $ligne['lieu'];
        $this->ville = (string) $ligne['ville'];
        $this->nbPlaces = (int) $ligne['nbPlaces'];
        $this->format = FormatTournoi::from($ligne['format']);
        $this->manchesGagnantes = (int) $ligne['manchesGagnantes'];
        $this->placement = (string) $ligne['placement'];
        $this->statut = StatutTournoi::from($ligne['statut']);
        $this->organisateurId = (int) $ligne['organisateurId'];
        $this->checkinOuvert = (bool) ($ligne['checkinOuvert'] ?? false);
        $this->masque = (bool) ($ligne['masque'] ?? false);
        $this->description = (string) ($ligne['description'] ?? '');
    }

    /** « Street Fighter 6 » ou « Échecs · Blitz ». */
    public function libelleJeu(): string
    {
        $nom = $this->jeu?->nom ?? 'Jeu';
        return $this->variante !== null ? $nom . ' · ' . $this->variante : $nom;
    }

    public function estBrouillon(): bool
    {
        return $this->statut === StatutTournoi::BROUILLON;
    }

    public function estOuvert(): bool
    {
        return $this->statut === StatutTournoi::INSCRIPTIONS_OUVERTES;
    }

    public function estEnCours(): bool
    {
        return $this->statut === StatutTournoi::EN_COURS;
    }

    public function estTermine(): bool
    {
        return $this->statut === StatutTournoi::TERMINE;
    }

    /** Le tableau existe dès que le tournoi est lancé. */
    public function aUnTableau(): bool
    {
        return $this->estEnCours() || $this->estTermine();
    }

    /** Règle de gestion : le check-in ouvre 1 h avant le début… */
    /**
     * Règle du check-in, à un seul endroit : il ouvre 1 h avant le début et ferme 15 min avant.
     * @return array{0: string, 1: string} heures d'ouverture et de fermeture, ex. ['13h00', '13h45']
     */
    public static function horairesCheckin(string $dateDebut): array
    {
        $debut = date_objet($dateDebut);
        return [
            heure($debut->modify('-60 minutes')->format('Y-m-d H:i')),
            heure($debut->modify('-15 minutes')->format('Y-m-d H:i')),
        ];
    }

    public function debutCheckin(): string
    {
        return self::horairesCheckin($this->dateDebut)[0];
    }

    /** … et ferme 15 min avant. */
    public function finCheckin(): string
    {
        return self::horairesCheckin($this->dateDebut)[1];
    }

    /** « 2 manches » ou « 1 manche ». */
    public function libelleManches(): string
    {
        return pluriel($this->manchesGagnantes, 'manche');
    }
}
