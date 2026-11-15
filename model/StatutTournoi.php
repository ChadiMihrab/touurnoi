<?php
/**
 * Énumération StatutTournoi du diagramme de classes.
 */
enum StatutTournoi: string
{
    case BROUILLON = 'BROUILLON';
    case INSCRIPTIONS_OUVERTES = 'INSCRIPTIONS_OUVERTES';
    case EN_COURS = 'EN_COURS';
    case TERMINE = 'TERMINE';

    public function libelle(): string
    {
        return match ($this) {
            self::BROUILLON => 'Brouillon',
            self::INSCRIPTIONS_OUVERTES => 'Inscriptions ouvertes',
            self::EN_COURS => 'En cours',
            self::TERMINE => 'Terminé',
        };
    }
}
