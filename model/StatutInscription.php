<?php
/**
 * Énumération StatutInscription du diagramme de classes.
 */
enum StatutInscription: string
{
    case INSCRIT = 'INSCRIT';
    case LISTE_ATTENTE = 'LISTE_ATTENTE';
    case ANNULE = 'ANNULE';
}
