<?php
/**
 * Signaler un tournoi à l'équipe (alimente la modération, EF16). Variables : $tournoi, $motif, $erreur.
 */
?>
<div class="page">
<?php $variante = 'simple'; require __DIR__ . '/partials/entete.php'; ?>

<main id="contenu" class="contenu-liste contenu-etroit">
<h1 class="titre-page">Signaler un tournoi</h1>
<p class="intro-page">« <?= e($tournoi->nom) ?> » sera examiné par l’équipe Touurnoi. L’organisateur ne voit pas qui l’a signalé.</p>
<form method="post" action="<?= e(url('/tournoi/' . $tournoi->id . '/signaler')) ?>" class="formulaire bloc" novalidate>
<?= csrf_champ() ?>
<?php if ($erreur): ?><p class="message message--erreur" role="alert"><?= e($erreur) ?></p><?php endif; ?>
<div class="groupe">
<label for="motif" class="etiquette">QUEL EST LE PROBLÈME ?</label>
<textarea id="motif" name="motif" class="champ champ--gris" required minlength="10" maxlength="500" aria-describedby="aide-motif"><?= e($motif) ?></textarea>
<p class="aide" id="aide-motif">Ex. : arnaque, contenu choquant, fausse adresse, organisateur injoignable.</p>
</div>
<div class="actions actions--entre">
<a href="<?= e(url('/tournoi/' . $tournoi->id)) ?>" class="btn btn-contour btn-retour">Annuler</a>
<button type="submit" class="btn btn-primaire btn--m">Envoyer le signalement</button>
</div>
</form>
</main>

<?php require __DIR__ . '/partials/pied.php'; ?>
</div>
