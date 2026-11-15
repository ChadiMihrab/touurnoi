<?php
/**
 * Création d'un tournoi, étape 2 : format (maquette 5).
 * Variables : $dto, $erreurs, $etape, $etapeMax, $modification, $jeux, $jeuChoisi.
 */
?>
<div class="page">
<?php require __DIR__ . '/_haut.php'; ?>

<div class="corps-creation">
<form class="formulaire-creation" method="post" action="<?= e(url('/organiser/etape/2')) ?>" novalidate data-assistant>
<?= csrf_champ() ?>
<?php /* Bouton invisible placé en premier : la touche Entrée fait « Continuer » et non « Retour ». */ ?>
<button type="submit" class="visuellement-cache" tabindex="-1" aria-hidden="true">Continuer</button>
<?php if ($erreurs !== []): ?>
<p class="message message--erreur" role="alert">Vérifiez <?= count($erreurs) > 1 ? 'les champs indiqués' : 'le champ indiqué' ?> avant de continuer.</p>
<?php endif; ?>

<fieldset>
<legend class="legende">Format</legend>
<div class="choix-format">
<?php foreach (FormatTournoi::cases() as $format): ?>
<label>
<input type="radio" name="format" value="<?= $format->value ?>"<?= $dto->format === $format->value ? ' checked' : '' ?> data-apercu-source="format">
<span class="choix-format__titre"><?= e($format->libelle()) ?></span>
<span class="choix-format__aide"><?= e($format->aide()) ?></span>
</label>
<?php endforeach; ?>
</div>
<?= message_erreur($erreurs, 'format') ?>
</fieldset>

<div class="grille-2">
<div class="groupe">
<label for="places" class="etiquette etiquette--espacee">PLACES</label>
<input id="places" name="places" type="number" class="champ" value="<?= $dto->nbPlaces ?>" min="<?= PLACES_MIN ?>" max="<?= PLACES_MAX ?>"<?= attributs_erreur($erreurs, 'places') ?> data-apercu-source="places">
<?= message_erreur($erreurs, 'places') ?>
</div>
<div class="groupe">
<label for="manches" class="etiquette etiquette--espacee">MATCH GAGNÉ EN</label>
<select id="manches" name="manches" class="champ"<?= attributs_erreur($erreurs, 'manches') ?>>
<?php foreach ([1, 2, 3] as $nombre): ?>
<option value="<?= $nombre ?>"<?= $dto->manchesGagnantes === $nombre ? ' selected' : '' ?>><?= pluriel($nombre, 'manche') ?></option>
<?php endforeach; ?>
</select>
<?= message_erreur($erreurs, 'manches') ?>
</div>
</div>

<fieldset class="placement">
<legend class="legende">Placement</legend>
<div class="placement__choix">
<label><input type="radio" name="placement" value="tirage"<?= $dto->placement !== 'tetes' ? ' checked' : '' ?>>Tirage au sort</label>
<label><input type="radio" name="placement" value="tetes"<?= $dto->placement === 'tetes' ? ' checked' : '' ?>>Têtes de série</label>
</div>
<?= message_erreur($erreurs, 'placement') ?>
</fieldset>

<div class="actions-creation">
<button type="submit" name="retour_etape" value="1" class="btn btn-contour btn-retour">Retour</button>
<button type="submit" class="btn btn-primaire btn--m">Continuer →</button>
</div>
</form>

<?php require __DIR__ . '/_apercu.php'; ?>
</div>
</main>
</div>
