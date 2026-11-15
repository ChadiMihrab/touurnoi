<?php
/**
 * Données de la création (ou modification) d'un tournoi, saisies en 3 étapes.
 * Entre deux étapes, elles sont gardées dans la session.
 */
class TournoiDTO
{
    // Étape 1 : informations
    public string $nom = '';
    public int $jeuId = 0;
    public string $variante = '';
    public string $date = '';
    public string $heure = '';
    public string $lieu = '';
    public string $ville = '';
    public string $description = '';

    // Étape 2 : format
    public string $format = 'ELIMINATION_SIMPLE';
    public int $nbPlaces = 16;
    public int $manchesGagnantes = 2;
    public string $placement = 'tirage';

    // Étape 3 : inscriptions
    public string $publication = 'publier';

    /** Recharge les données gardées en session. */
    public static function depuisTableau(array $donnees): self
    {
        $dto = new self();
        foreach ($donnees as $champ => $valeur) {
            if (property_exists($dto, $champ)) {
                $dto->$champ = $valeur;
            }
        }
        return $dto;
    }

    /** Pré-remplit l'assistant avec un tournoi existant (modification). */
    public static function depuisTournoi(Tournoi $tournoi): self
    {
        $date = date_objet($tournoi->dateDebut);
        return self::depuisTableau([
            'nom' => $tournoi->nom, 'jeuId' => $tournoi->jeuId, 'variante' => (string) $tournoi->variante,
            'date' => $date->format('Y-m-d'), 'heure' => $date->format('H:i'), 'lieu' => $tournoi->lieu,
            'ville' => $tournoi->ville, 'description' => $tournoi->description, 'format' => $tournoi->format->value,
            'nbPlaces' => $tournoi->nbPlaces, 'manchesGagnantes' => $tournoi->manchesGagnantes,
            'placement' => $tournoi->placement, 'publication' => $tournoi->estBrouillon() ? 'brouillon' : 'publier',
        ]);
    }

    public function versTableau(): array
    {
        return get_object_vars($this);
    }

    /** Lit le formulaire d'une étape. */
    public function remplirEtape(int $etape, array $donnees): void
    {
        if ($etape === 1) {
            $this->nom = trim((string) ($donnees['nom'] ?? ''));
            $this->jeuId = (int) ($donnees['jeu'] ?? 0);
            $this->variante = trim((string) ($donnees['variante'] ?? ''));
            $this->date = (string) ($donnees['date'] ?? '');
            $this->heure = (string) ($donnees['heure'] ?? '');
            $this->lieu = trim((string) ($donnees['lieu'] ?? ''));
            $this->ville = trim((string) ($donnees['ville'] ?? ''));
            $this->description = trim((string) ($donnees['description'] ?? ''));
        } elseif ($etape === 2) {
            $this->format = (string) ($donnees['format'] ?? '');
            $this->nbPlaces = (int) ($donnees['places'] ?? 0);
            $this->manchesGagnantes = (int) ($donnees['manches'] ?? 0);
            $this->placement = (string) ($donnees['placement'] ?? '');
        } else {
            $this->publication = (string) ($donnees['publication'] ?? 'publier');
        }
    }

    /** @return array<string, string> erreurs de l'étape demandée */
    public function erreurs(int $etape, int $inscritsActuels = 0): array
    {
        $erreurs = [];
        if ($etape === 1) {
            if (mb_strlen($this->nom) < 3 || mb_strlen($this->nom) > 60) {
                $erreurs['nom'] = 'Le nom fait entre 3 et 60 caractères.';
            }
            if ((new JeuRepository())->trouver($this->jeuId) === null) {
                $erreurs['jeu'] = 'Choisissez un jeu dans la liste.';
            }
            if (mb_strlen($this->variante) > 30) {
                $erreurs['variante'] = 'La variante fait 30 caractères maximum.';
            }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $this->date . ' ' . $this->heure);
            if ($date === false || $date->format('Y-m-d H:i') !== $this->date . ' ' . $this->heure) {
                $erreurs['date'] = 'Indiquez une date et une heure valides.';
            }
            if ($this->lieu === '' || mb_strlen($this->lieu) > 60) {
                $erreurs['lieu'] = 'Indiquez le lieu (60 caractères maximum).';
            }
            if ($this->ville === '' || mb_strlen($this->ville) > 40) {
                $erreurs['ville'] = 'Indiquez la ville (40 caractères maximum).';
            }
            if (mb_strlen($this->description) > 500) {
                $erreurs['description'] = 'La description fait 500 caractères maximum.';
            }
        } elseif ($etape === 2) {
            if (FormatTournoi::tryFrom($this->format) === null) {
                $erreurs['format'] = 'Choisissez un format.';
            }
            if ($this->nbPlaces < PLACES_MIN || $this->nbPlaces > PLACES_MAX) {
                $erreurs['places'] = 'Un tournoi compte entre ' . PLACES_MIN . ' et ' . PLACES_MAX . ' places.';
            } elseif ($this->nbPlaces < $inscritsActuels) {
                $erreurs['places'] = "Il y a déjà {$inscritsActuels} inscrits : impossible de descendre en dessous.";
            }
            if (!in_array($this->manchesGagnantes, [1, 2, 3], true)) {
                $erreurs['manches'] = 'Choisissez le nombre de manches gagnantes.';
            }
            if (!in_array($this->placement, ['tirage', 'tetes'], true)) {
                $erreurs['placement'] = 'Choisissez le placement des joueurs.';
            }
        } elseif (!in_array($this->publication, ['publier', 'brouillon'], true)) {
            $erreurs['publication'] = 'Choisissez si le tournoi est publié.';
        }
        return $erreurs;
    }

    /** Champs à enregistrer dans le tournoi. */
    public function champsTournoi(): array
    {
        return [
            'nom' => $this->nom, 'jeuId' => $this->jeuId, 'variante' => $this->variante !== '' ? $this->variante : null,
            'dateDebut' => $this->date . 'T' . $this->heure, 'lieu' => $this->lieu, 'ville' => $this->ville,
            'description' => $this->description, 'format' => $this->format, 'nbPlaces' => $this->nbPlaces,
            'manchesGagnantes' => $this->manchesGagnantes, 'placement' => $this->placement,
        ];
    }

    /** Aperçu : nombre de tours et de matchs selon le format et le nombre de places. */
    public function estimation(): array
    {
        return self::estimer($this->format, $this->nbPlaces);
    }

    public static function estimer(string $format, int $places): array
    {
        $places = max(2, $places);
        $tours = (int) ceil(log($places, 2));
        return match ($format) {
            'DOUBLE_ELIMINATION' => ['tours' => 2 * $tours, 'matchs' => 2 * $places - 2],
            'POULES' => self::estimerPoules($places),
            default => ['tours' => $tours, 'matchs' => $places - 1],
        };
    }

    private static function estimerPoules(int $places): array
    {
        $nbPoules = $places <= 6 ? 1 : (int) ceil($places / 4);
        $matchs = 0;
        $tours = 0;
        for ($i = 0; $i < $nbPoules; $i++) {
            $taille = intdiv($places, $nbPoules) + ($i < $places % $nbPoules ? 1 : 0);
            $matchs += intdiv($taille * ($taille - 1), 2);
            $tours = max($tours, $taille % 2 === 0 ? $taille - 1 : $taille);
        }
        return ['tours' => $tours, 'matchs' => $matchs];
    }
}
