<?php
/**
 * Aperçu du tournoi à droite du formulaire (maquette 5).
 * Mis à jour en direct par le JavaScript pendant la saisie (attributs data-apercu-…).
 * Variables : $dto, $jeuChoisi.
 */
$estimation = $dto->estimation();
$dateValide = $dto->date !== '' && $dto->heure !== '';
$infos = $dateValide ? date_courte($dto->date . 'T' . $dto->heure) . ' · ' . heure($dto->date . 'T' . $dto->heure) : '';
if ($dto->lieu !== '') {
    $infos .= ($infos !== '' ? ' · ' : '') . $dto->lieu;
}
$jeu = $jeuChoisi ? $jeuChoisi->nom . ($dto->variante !== '' ? ' · ' . $dto->variante : '') : '';
?>
<aside class="apercu" aria-labelledby="titre-apercu" data-apercu>
<h2 id="titre-apercu">Aperçu</h2>
<span class="surtitre<?= $jeu === '' ? ' apercu__vide' : '' ?>" data-apercu-jeu><?= e($jeu !== '' ? $jeu : 'Jeu') ?></span>
<p class="apercu__nom<?= $dto->nom === '' ? ' apercu__vide' : '' ?>" data-apercu-nom><?= e($dto->nom !== '' ? $dto->nom : 'Nom du tournoi') ?></p>
<p class="apercu__infos" data-apercu-infos><?= e($infos !== '' ? $infos : 'Date · heure · lieu') ?></p>
<div class="apercu__chiffres">
<div class="apercu__chiffre"><p data-apercu-tours><?= $estimation['tours'] ?></p><p><?= $estimation['tours'] > 1 ? 'tours' : 'tour' ?></p></div>
<div class="apercu__chiffre"><p data-apercu-matchs><?= $estimation['matchs'] ?></p><p><?= $estimation['matchs'] > 1 ? 'matchs' : 'match' ?></p></div>
</div>
</aside>
