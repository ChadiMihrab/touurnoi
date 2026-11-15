<?php
/**
 * Création d'un tournoi, étape 1 : informations (EF11).
 * Variables : $dto, $erreurs, $etape, $etapeMax, $modification, $jeux, $jeuChoisi.
 */
?>
<div class="page">
<?php require __DIR__ . '/_haut.php'; ?>

<div class="corps-creation">
<form class="formulaire-creation" method="post" action="<?= e(url('/organiser/etape/1')) ?>" novalidate data-assistant>
<?= csrf_champ() ?>
<?php /* Bouton invisible placé en premier : la touche Entrée fait « Continuer » et non « Retour ». */ ?>
<button type="submit" class="visuellement-cache" tabindex="-1" aria-hidden="true">Continuer</button>
<?php if ($erreurs !== []): ?>
<p class="message message--erreur" role="alert">Vérifiez <?= count($erreurs) > 1 ? 'les champs indiqués' : 'le champ indiqué' ?> avant de continuer.</p>
<?php endif; ?>

<div class="groupe">
<label for="nom" class="etiquette etiquette--espacee">NOM DU TOURNOI</label>
<input id="nom" name="nom" type="text" class="champ" maxlength="60" required placeholder="Ex. : Jeudi soir" value="<?= e($dto->nom) ?>"<?= attributs_erreur($erreurs, 'nom') ?> data-apercu-source="nom">
<?= message_erreur($erreurs, 'nom') ?>
</div>

<div class="grille-2">
<div class="groupe">
<label for="jeu" class="etiquette etiquette--espacee">JEU</label>
<select id="jeu" name="jeu" class="champ" required<?= attributs_erreur($erreurs, 'jeu') ?> data-apercu-source="jeu">
<option value="">Choisir un jeu…</option>
<?php foreach ($jeux as $jeu): ?>
<option value="<?= $jeu->id ?>"<?= $jeu->id === $dto->jeuId ? ' selected' : '' ?>><?= e($jeu->nom) ?></option>
<?php endforeach; ?>
</select>
<?= message_erreur($erreurs, 'jeu') ?>
</div>
<div class="groupe">
<label for="variante" class="etiquette etiquette--espacee">VARIANTE <span class="etiquette__facultatif">(facultatif)</span></label>
<input id="variante" name="variante" type="text" class="champ" maxlength="30" placeholder="Ex. : Blitz, 150cc" value="<?= e($dto->variante) ?>"<?= attributs_erreur($erreurs, 'variante') ?> data-apercu-source="variante">
<?= message_erreur($erreurs, 'variante') ?>
</div>
</div>

<div class="grille-2">
<div class="groupe">
<label for="date" class="etiquette etiquette--espacee">DATE</label>
<input id="date" name="date" type="date" class="champ" required value="<?= e($dto->date) ?>"<?= attributs_erreur($erreurs, 'date') ?> data-apercu-source="date">
<?= message_erreur($erreurs, 'date') ?>
</div>
<div class="groupe">
<label for="heure" class="etiquette etiquette--espacee">HEURE DE DÉBUT</label>
<input id="heure" name="heure" type="time" class="champ" required value="<?= e($dto->heure) ?>" data-apercu-source="heure">
</div>
</div>

<div class="grille-2">
<div class="groupe">
<label for="lieu" class="etiquette etiquette--espacee">LIEU</label>
<input id="lieu" name="lieu" type="text" class="champ" maxlength="60" required placeholder="Ex. : Gymnase" value="<?= e($dto->lieu) ?>"<?= attributs_erreur($erreurs, 'lieu') ?> data-apercu-source="lieu">
<?= message_erreur($erreurs, 'lieu') ?>
</div>
<div class="groupe">
<label for="ville" class="etiquette etiquette--espacee">VILLE</label>
<input id="ville" name="ville" type="text" class="champ" maxlength="40" required placeholder="Ex. : Paris" value="<?= e($dto->ville) ?>"<?= attributs_erreur($erreurs, 'ville') ?>>
<?= message_erreur($erreurs, 'ville') ?>
</div>
</div>

<div class="groupe">
<label for="description" class="etiquette etiquette--espacee">DESCRIPTION <span class="etiquette__facultatif">(facultatif)</span></label>
<textarea id="description" name="description" class="champ" maxlength="500" placeholder="Règles, matériel à apporter, lots…"<?= attributs_erreur($erreurs, 'description') ?>><?= e($dto->description) ?></textarea>
<?= message_erreur($erreurs, 'description') ?>
</div>

<div class="actions-creation">
<a href="<?= e(url($modification ? '/mes-tournois' : '/tableau-de-bord')) ?>" class="btn btn-contour btn-retour">Annuler</a>
<button type="submit" class="btn btn-primaire btn--m">Continuer →</button>
</div>
</form>

<?php require __DIR__ . '/_apercu.php'; ?>
</div>
</main>
</div>
