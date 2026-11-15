<?php
/**
 * Carte d'un tournoi (accueil et liste). Variables : $tournoi, $nbInscrits.
 */
$complet = $nbInscrits >= $tournoi->nbPlaces;
$pourcentage = $tournoi->estTermine() ? 100 : min(100, (int) round($nbInscrits / max(1, $tournoi->nbPlaces) * 100));
$etat = match (true) {
    $tournoi->estTermine() => 'Terminé',
    $complet => 'Complet',
    default => $nbInscrits . '/' . $tournoi->nbPlaces,
};
?>
<a href="<?= e(url('/tournoi/' . $tournoi->id)) ?>" class="carte-tournoi">
<span class="surtitre"><?= e($tournoi->libelleJeu()) ?></span>
<span class="carte-tournoi__nom"><?= e($tournoi->nom) ?></span>
<span class="carte-tournoi__infos"><?= e(date_courte($tournoi->dateDebut)) ?> · <?= e($tournoi->lieu) ?></span>
<div class="remplissage"><div class="remplissage__piste"><div class="remplissage__barre" style="width: <?= $pourcentage ?>%"></div></div><span class="remplissage__texte"><?= e($etat) ?></span></div>
</a>
