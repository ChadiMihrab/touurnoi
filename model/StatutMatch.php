<?php
/**
 * Énumération StatutMatch du diagramme de classes.
 */
enum StatutMatch: string
{
    case A_VENIR = 'A_VENIR';
    case EN_COURS = 'EN_COURS';
    case SCORE_A_VALIDER = 'SCORE_A_VALIDER';
    case TERMINE = 'TERMINE';
    case EN_LITIGE = 'EN_LITIGE';

    public function libelle(): string
    {
        return match ($this) {
            self::A_VENIR => 'À venir',
            self::EN_COURS => 'En cours',
            self::SCORE_A_VALIDER => 'Score à valider',
            self::TERMINE => 'Terminé',
            self::EN_LITIGE => 'Litige',
        };
    }
}
