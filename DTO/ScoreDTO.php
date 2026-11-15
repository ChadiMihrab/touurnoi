<?php
/**
 * Score d'un match, saisi par un joueur ou corrigé par l'organisateur.
 * score1 / score2 suivent l'ordre des joueurs du match (joueur 1, joueur 2).
 */
class ScoreDTO
{
    public function __construct(
        public readonly ?int $score1,
        public readonly ?int $score2,
        public readonly int $manchesGagnantes,
    ) {
    }

    /** Saisie d'un joueur : le formulaire envoie « mon score » et « score de l'adversaire ». */
    public static function depuisSaisieJoueur(array $donnees, bool $estJoueur1, int $manchesGagnantes): self
    {
        $moi = self::entier($donnees['score_moi'] ?? null);
        $adversaire = self::entier($donnees['score_adversaire'] ?? null);
        return $estJoueur1
            ? new self($moi, $adversaire, $manchesGagnantes)
            : new self($adversaire, $moi, $manchesGagnantes);
    }

    /** Saisie de l'organisateur : score du joueur 1 et du joueur 2. */
    public static function depuisFormulaire(array $donnees, int $manchesGagnantes): self
    {
        return new self(self::entier($donnees['score1'] ?? null), self::entier($donnees['score2'] ?? null), $manchesGagnantes);
    }

    private static function entier(mixed $valeur): ?int
    {
        return is_numeric($valeur) && (string) (int) $valeur === trim((string) $valeur) ? (int) $valeur : null;
    }

    /** Un seul joueur doit atteindre le nombre de manches gagnantes. */
    public function erreur(): ?string
    {
        $max = $this->manchesGagnantes;
        if ($this->score1 === null || $this->score2 === null
            || $this->score1 < 0 || $this->score2 < 0 || $this->score1 > $max || $this->score2 > $max) {
            return "Chaque score doit être un nombre entre 0 et {$max}.";
        }
        if (($this->score1 === $max) === ($this->score2 === $max)) {
            return 'Le match n’est pas terminé : un seul joueur doit avoir ' . pluriel($max, 'manche gagnée', 'manches gagnées') . '.';
        }
        return null;
    }
}
