<?php
/**
 * « Signaler un problème » pendant un match (même écran mobile que la maquette 6).
 * Variables : $match, $tournoi, $pseudos, $motif, $erreur.
 */
?>
<div class="ecran-mobile">
<header class="ecran-mobile__entete">
<a href="<?= e(url('/match/' . $match->id)) ?>" class="bouton-retour" aria-label="Retour au match"><?= icone('retour') ?></a>
<p class="ecran-mobile__titre"><?= e(pseudo($pseudos, $match->joueur1Id)) ?> vs <?= e(pseudo($pseudos, $match->joueur2Id, 'à déterminer')) ?></p>
</header>

<main id="contenu" class="ecran-mobile__principal">
<form class="saisie" method="post" action="<?= e(url('/match/' . $match->id . '/probleme')) ?>" novalidate>
<?= csrf_champ() ?>
<h1 class="saisie__titre">Signaler un problème</h1>
<p class="saisie__intro">L’organisateur de <?= e($tournoi->nom) ?> est prévenu tout de suite. Le match est mis en pause jusqu’à sa décision.</p>
<?php if ($erreur): ?>
<p class="message message--erreur" role="alert"><?= e($erreur) ?></p>
<?php endif; ?>
<div class="groupe">
<label for="motif" class="etiquette">QUE SE PASSE-T-IL ?</label>
<textarea id="motif" name="motif" class="champ" required minlength="5" maxlength="500" aria-describedby="aide-motif"><?= e($motif) ?></textarea>
<p class="aide" id="aide-motif">Ex. : adversaire absent, manette en panne, désaccord sur une manche.</p>
</div>
<div class="saisie__bas">
<button type="submit" class="btn btn-primaire bouton-envoyer">Prévenir l’organisateur</button>
<a href="<?= e(url('/match/' . $match->id)) ?>" class="saisie__lien">Annuler</a>
</div>
</form>
</main>
</div>
