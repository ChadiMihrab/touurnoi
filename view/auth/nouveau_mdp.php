<?php
/**
 * Choix d'un nouveau mot de passe (lien reçu par e-mail). Variables : $jeton, $erreurs.
 */
?>
<div class="page-auth">
<header class="page-auth__entete">
<a href="<?= e(url('/')) ?>" class="logo logo--simple"><?= icone('logo') ?><span class="logo__texte">TOUURNOI</span></a>
</header>

<main id="contenu" class="page-auth__contenu">
<div class="carte-auth">
<h1>Nouveau mot de passe</h1>
<form class="formulaire-auth" method="post" action="<?= e(url('/nouveau-mot-de-passe')) ?>" novalidate>
<?= csrf_champ() ?>
<input type="hidden" name="jeton" value="<?= e($jeton) ?>">
<div class="groupe">
<label for="mot_de_passe" class="etiquette">NOUVEAU MOT DE PASSE</label>
<input id="mot_de_passe" name="mot_de_passe" type="password" class="champ champ--gris" placeholder="8 caractères minimum" autocomplete="new-password" minlength="8" required<?= attributs_erreur($erreurs, 'mot_de_passe') ?>>
<?= message_erreur($erreurs, 'mot_de_passe') ?>
</div>
<div class="groupe">
<label for="confirmation" class="etiquette">CONFIRMATION</label>
<input id="confirmation" name="confirmation" type="password" class="champ champ--gris" autocomplete="new-password" required<?= attributs_erreur($erreurs, 'confirmation') ?>>
<?= message_erreur($erreurs, 'confirmation') ?>
</div>
<button type="submit" class="btn btn-primaire bouton-auth">Enregistrer</button>
</form>
</div>
</main>

<p class="page-auth__pied"><a href="<?= e(url('/connexion')) ?>">Retour à la connexion</a></p>
</div>
