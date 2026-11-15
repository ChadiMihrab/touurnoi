<?php
/**
 * Création d'un tournoi, étape 3 : inscriptions et publication.
 * Variables : $dto, $erreurs, $etape, $etapeMax, $modification, $jeux, $jeuChoisi.
 */
$debut = $dto->date . 'T' . $dto->heure;
$debutCheckin = heure(date_objet($debut)->modify('-60 minutes')->format('Y-m-d\TH:i'));
$finCheckin = heure(date_objet($debut)->modify('-15 minutes')->format('Y-m-d\TH:i'));
?>
<div class="page">
<?php require __DIR__ . '/_haut.php'; ?>

<div class="corps-creation">
<form class="formulaire-creation" method="post" action="<?= e(url('/organiser/etape/3')) ?>" novalidate>
<?= csrf_champ() ?>
<?php /* Bouton invisible placé en premier : la touche Entrée valide le formulaire et ne revient pas en arrière. */ ?>
<button type="submit" class="visuellement-cache" tabindex="-1" aria-hidden="true">Valider</button>
<?php if ($erreurs !== []): ?>
<p class="message message--erreur" role="alert"><?= e(reset($erreurs)) ?></p>
<?php endif; ?>

<fieldset>
<legend class="legende">Publication</legend>
<div class="choix-format choix-format--deux">
<label>
<input type="radio" name="publication" value="publier"<?= $dto->publication !== 'brouillon' ? ' checked' : '' ?>>
<span class="choix-format__titre"><?= $modification ? 'Publié' : 'Publier maintenant' ?></span>
<span class="choix-format__aide">Les inscriptions s’ouvrent, le lien est partageable.</span>
</label>
<label>
<input type="radio" name="publication" value="brouillon"<?= $dto->publication === 'brouillon' ? ' checked' : '' ?>>
<span class="choix-format__titre">Brouillon</span>
<span class="choix-format__aide">Visible par vous seul, à publier plus tard.</span>
</label>
</div>
</fieldset>

<section class="bloc bloc--bord" aria-labelledby="titre-regles">
<h2 class="bloc__titre" id="titre-regles">Comment se passent les inscriptions</h2>
<ul class="regles">
<li><strong><?= $dto->nbPlaces ?> places.</strong> Au-delà, les joueurs passent sur une liste d’attente et prennent la place d’un désinscrit, dans l’ordre.</li>
<li><strong>Check-in de <?= e($debutCheckin) ?> à <?= e($finCheckin) ?>.</strong> Les joueurs confirment leur présence le jour J ; les absents ne sont pas placés dans le tableau.</li>
<li><strong>Scores saisis par les joueurs.</strong> L’adversaire confirme ; sans réponse, le score est validé au bout de 10 minutes. En cas de désaccord, vous tranchez.</li>
</ul>
</section>

<div class="actions-creation">
<button type="submit" name="retour_etape" value="1" class="btn btn-contour btn-retour">Retour</button>
<button type="submit" class="btn btn-primaire btn--m"><?= $modification ? 'Enregistrer les modifications' : 'Créer le tournoi' ?></button>
</div>
</form>

<?php require __DIR__ . '/_apercu.php'; ?>
</div>
</main>
</div>
