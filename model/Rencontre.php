<?php
/**
 * Rencontre : la classe « Match » du diagramme de classes.
 * (« match » est un mot réservé en PHP 8, d'où ce nom.)
 *
 * source1 / source2 indiquent d'où viennent les joueurs : par exemple
 * ['type' => 'gagnant', 'rencontreId' => 5] = le vainqueur du match 5.
 * C'est l'association « match suivant » du diagramme, vue dans l'autre sens.
 */
class Rencontre
{
    public int $id;
    public int $tournoiId;
    /** « principal », « perdants » (double élimination), « finale » (grande finale) ou « poule ». */
    public string $phase;
    public int $tour;
    public int $position;
    public ?string $groupe;
    public ?int $joueur1Id;
    public ?int $joueur2Id;
    public ?int $score1;
    public ?int $score2;
    public StatutMatch $statut;
    public ?int $poste;
    public ?string $heurePrevue;
    public ?int $saisiPar;
    public ?int $saisiLe;
    public ?int $vainqueurId;
    /** Vrai si le joueur est passé au tour suivant sans jouer (« exempt »). */
    public bool $exempt;
    public ?array $source1;
    public ?array $source2;
    public int $majLe;

    public function __construct(array $ligne)
    {
        $this->id = (int) $ligne['id'];
        $this->tournoiId = (int) $ligne['tournoiId'];
        $this->phase = (string) $ligne['phase'];
        $this->tour = (int) $ligne['tour'];
        $this->position = (int) $ligne['position'];
        $this->groupe = $ligne['groupe'] ?? null;
        $this->joueur1Id = isset($ligne['joueur1Id']) ? (int) $ligne['joueur1Id'] : null;
        $this->joueur2Id = isset($ligne['joueur2Id']) ? (int) $ligne['joueur2Id'] : null;
        $this->score1 = isset($ligne['score1']) ? (int) $ligne['score1'] : null;
        $this->score2 = isset($ligne['score2']) ? (int) $ligne['score2'] : null;
        $this->statut = StatutMatch::from($ligne['statut']);
        $this->poste = isset($ligne['poste']) ? (int) $ligne['poste'] : null;
        $this->heurePrevue = $ligne['heurePrevue'] ?? null;
        $this->saisiPar = isset($ligne['saisiPar']) ? (int) $ligne['saisiPar'] : null;
        $this->saisiLe = isset($ligne['saisiLe']) ? (int) $ligne['saisiLe'] : null;
        $this->vainqueurId = isset($ligne['vainqueurId']) ? (int) $ligne['vainqueurId'] : null;
        $this->exempt = (bool) ($ligne['exempt'] ?? false);
        $this->source1 = $ligne['source1'] ?? null;
        $this->source2 = $ligne['source2'] ?? null;
        $this->majLe = (int) ($ligne['majLe'] ?? 0);
    }

    public function estTerminee(): bool
    {
        return $this->statut === StatutMatch::TERMINE;
    }

    public function aDeuxJoueurs(): bool
    {
        return $this->joueur1Id !== null && $this->joueur2Id !== null;
    }

    /** Les deux joueurs sont connus et le score n'a pas encore été saisi. */
    public function estJouable(): bool
    {
        return $this->aDeuxJoueurs() && in_array($this->statut, [StatutMatch::A_VENIR, StatutMatch::EN_COURS], true);
    }

    public function concerne(int $joueurId): bool
    {
        return $this->joueur1Id === $joueurId || $this->joueur2Id === $joueurId;
    }

    public function adversaireDe(int $joueurId): ?int
    {
        return $this->joueur1Id === $joueurId ? $this->joueur2Id : $this->joueur1Id;
    }

    public function perdantId(): ?int
    {
        if ($this->vainqueurId === null || $this->exempt) {
            return null;
        }
        return $this->vainqueurId === $this->joueur1Id ? $this->joueur2Id : $this->joueur1Id;
    }
}
