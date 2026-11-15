<?php
/**
 * Catalogue des jeux proposés à la création d'un tournoi (EF15).
 * Variables : $nbNonLues, $jeux, $usage (id → nombre de tournois), $valeurs, $erreurs.
 */
$titrePage = 'Jeux';
?>
<div class="espace">
<?php $railActif = '/admin/jeux'; require __DIR__ . '/../partials/rail.php'; ?>

<main id="contenu" class="espace-contenu">
<?php require __DIR__ . '/../partials/espace_haut.php'; ?>

<section class="bloc" aria-labelledby="titre-ajout">
<h2 class="bloc__titre" id="titre-ajout">Ajouter un jeu</h2>
<form method="post" action="<?= e(url('/admin/jeux')) ?>" class="formulaire" novalidate>
<?= csrf_champ() ?>
<div class="grille-2">
<div class="groupe">
<label for="nom" class="etiquette">NOM</label>
<input id="nom" name="nom" type="text" class="champ champ--gris" maxlength="40" required placeholder="Ex. : Tekken 8" value="<?= e($valeurs['nom'] ?? '') ?>"<?= attributs_erreur($erreurs, 'nom') ?>>
<?= message_erreur($erreurs, 'nom') ?>
</div>
<div class="groupe">
<label for="plateforme" class="etiquette">PLATEFORME</label>
<input id="plateforme" name="plateforme" type="text" class="champ champ--gris" maxlength="30" placeholder="Ex. : PS5 · PC, Plateau" value="<?= e($valeurs['plateforme'] ?? '') ?>"<?= attributs_erreur($erreurs, 'plateforme') ?>>
<?= message_erreur($erreurs, 'plateforme') ?>
</div>
</div>
<div class="actions"><button type="submit" class="btn btn-primaire btn--s">Ajouter</button></div>
</form>
</section>

<div class="defilement">
<table class="tableau-donnees">
<caption class="visuellement-cache">Jeux disponibles</caption>
<thead><tr><th scope="col">Jeu</th><th scope="col">Plateforme</th><th scope="col" class="num">Tournois</th><th scope="col" class="num"><span class="visuellement-cache">Actions</span></th></tr></thead>
<tbody>
<?php foreach ($jeux as $jeu): $nombre = $usage[$jeu->id] ?? 0; ?>
<tr>
<td><strong><?= e($jeu->nom) ?></strong></td>
<td><?= e($jeu->plateforme !== '' ? $jeu->plateforme : '–') ?></td>
<td class="num"><?= $nombre ?></td>
<td class="num">
<?php if ($nombre === 0): ?>
<form method="post" action="<?= e(url('/admin/jeux/' . $jeu->id . '/supprimer')) ?>" class="formulaire-ligne" data-confirmer="Supprimer <?= e($jeu->nom) ?> de la liste ?">
<?= csrf_champ() ?>
<button type="submit" class="btn btn-texte btn--xs">Supprimer<span class="visuellement-cache"> <?= e($jeu->nom) ?></span></button>
</form>
<?php else: ?>
<span class="ligne__detail" title="Utilisé par des tournois">Utilisé</span>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</main>
</div>
