<?php
/**
 * Énumération FormatTournoi du diagramme de classes.
 */
enum FormatTournoi: string
{
    case ELIMINATION_SIMPLE = 'ELIMINATION_SIMPLE';
    case DOUBLE_ELIMINATION = 'DOUBLE_ELIMINATION';
    case POULES = 'POULES';

    public function libelle(): string
    {
        return match ($this) {
            self::ELIMINATION_SIMPLE => 'Élimination simple',
            self::DOUBLE_ELIMINATION => 'Double élimination',
            self::POULES => 'Poules',
        };
    }

    /** Explication courte affichée sous le nom du format (création d'un tournoi). */
    public function aide(): string
    {
        return match ($this) {
            self::ELIMINATION_SIMPLE => 'Rapide',
            self::DOUBLE_ELIMINATION => 'Deux vies',
            self::POULES => 'Tout le monde joue',
        };
    }
}
