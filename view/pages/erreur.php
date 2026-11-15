<?php
/**
 * Page d'erreur (403, 404, 405, 419). Variables : $code, $titre, $message.
 */
?>
<div class="page">
<?php require __DIR__ . '/../partials/entete.php'; ?>

<main id="contenu" class="contenu-liste erreur-page">
<p class="erreur-page__code" aria-hidden="true"><?= (int) $code ?></p>
<h1 class="titre-page"><?= e($titre) ?></h1>
<p class="intro-page"><?= e($message) ?></p>
<div class="actions">
<a href="<?= e(url('/')) ?>" class="btn btn-primaire btn--m">Retour à l’accueil</a>
<a href="<?= e(url('/tournois')) ?>" class="btn btn-contour btn--m">Voir les tournois</a>
</div>
</main>

<?php require __DIR__ . '/../partials/pied.php'; ?>
</div>
