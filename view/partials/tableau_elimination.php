<?php
/**
 * Tableau à élimination avec ses traits de liaison (maquette 4).
 * Variables : $tours (numéro de tour → liste de Rencontre), $tableau (noms des tours), $pseudos.
 *
 * Une colonne de 220 px par tour et une colonne de liaison de 48 px.
 * La hauteur réservée à un match double à chaque tour : 116 px, 232 px, 464 px…
 */
$numeros = array_keys($tours);
$nbTours = count($numeros);
$hauteurTotale = 116 * count($tours[$numeros[0]]);
$largeur = 220 * $nbTours + 48 * ($nbTours - 1);
?>
<div class="tableau-defile">
<div class="tableau" style="min-width: <?= $largeur ?>px">
<?php foreach ($numeros as $index => $numero): ?>
<?php $matchsDuTour = $tours[$numero]; $hauteur = 116 * 2 ** $index; ?>
<div class="tableau__tour">
<p class="tableau__titre"><?= e($tableau['noms'][$matchsDuTour[0]->id]['court']) ?></p>
<div class="tableau__cases">
<?php foreach ($matchsDuTour as $m): ?>
<div class="tableau__case" style="height: <?= $hauteur ?>px"><?php require __DIR__ . '/match.php'; ?></div>
<?php endforeach; ?>
</div>
</div>
<?php if ($index < $nbTours - 1): ?>
<div class="tableau__liens" aria-hidden="true" style="height: <?= $hauteurTotale ?>px">
<?php for ($paire = 0; $paire < intdiv(count($matchsDuTour), 2); $paire++): ?>
<div class="tableau__crochet" style="top: <?= $hauteur / 2 + $paire * 2 * $hauteur ?>px; height: <?= $hauteur ?>px"></div>
<div class="tableau__trait" style="top: <?= (2 * $paire + 1) * $hauteur - 1 ?>px"></div>
<?php endfor; ?>
</div>
<?php endif; ?>
<?php endforeach; ?>
</div>
</div>
