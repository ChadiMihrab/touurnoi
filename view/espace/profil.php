<?php
/**
 * Profil : informations, mot de passe, historique et bilan (EF10), suppression du compte (RGPD).
 * Variables : $nbNonLues, $valeurs, $erreurs, $historique (inscriptions des tournois terminés).
 */
$titrePage = 'Mon profil';
?>
<div class="espace">
<?php $railActif = '/profil'; require __DIR__ . '/../partials/rail.php'; ?>

<main id="contenu" class="espace-contenu">
<?php require __DIR__ . '/../partials/espace_haut.php'; ?>
<p class="intro-espace"><?= e($utilisateur->libelleRole()) ?> · membre depuis <?= e(MOIS_LONGS[(int) date_objet($utilisateur->dateInscription)->format('n')] . ' ' . date_objet($utilisateur->dateInscription)->format('Y')) ?></p>

<?php if ($utilisateur instanceof Joueur): ?>
<section class="chiffres" aria-label="Mon bilan">
<div class="chiffre"><p class="chiffre__valeur"><?= count($historique) ?></p><p class="chiffre__libelle">Tournois terminés</p></div>
<div class="chiffre"><p class="chiffre__valeur chiffre__valeur--accent"><?= $utilisateur->nbVictoires ?></p><p class="chiffre__libelle">Victoires</p></div>
<div class="chiffre"><p class="chiffre__valeur"><?= $utilisateur->nbDefaites ?></p><p class="chiffre__libelle">Défaites</p></div>
</section>
<?php endif; ?>

<div class="profil-grille">
<section class="bloc" aria-labelledby="titre-infos">
<h2 class="bloc__titre" id="titre-infos">Mes informations</h2>
<form method="post" action="<?= e(url('/profil')) ?>" class="formulaire" novalidate>
<?= csrf_champ() ?>
<div class="groupe">
<label for="prenom" class="etiquette">PRÉNOM</label>
<input id="prenom" name="prenom" type="text" class="champ champ--gris" autocomplete="given-name" maxlength="40" required value="<?= e($valeurs['prenom']) ?>"<?= attributs_erreur($erreurs, 'prenom') ?>>
<?= message_erreur($erreurs, 'prenom') ?>
</div>
<div class="groupe">
<label for="pseudo" class="etiquette">PSEUDO</label>
<input id="pseudo" name="pseudo" type="text" class="champ champ--gris" autocomplete="username" maxlength="20" required value="<?= e($valeurs['pseudo']) ?>"<?= attributs_erreur($erreurs, 'pseudo') ?>>
<?= message_erreur($erreurs, 'pseudo') ?>
</div>
<div class="groupe">
<label for="email" class="etiquette">E-MAIL</label>
<input id="email" name="email" type="email" class="champ champ--gris" autocomplete="email" required value="<?= e($valeurs['email']) ?>"<?= attributs_erreur($erreurs, 'email') ?>>
<?= message_erreur($erreurs, 'email') ?>
</div>
<?php if ($utilisateur->estOrganisateur()): ?>
<div class="groupe">
<label for="association" class="etiquette">ASSOCIATION OU STRUCTURE</label>
<input id="association" name="association" type="text" class="champ champ--gris" autocomplete="organization" maxlength="60" required value="<?= e($valeurs['association']) ?>"<?= attributs_erreur($erreurs, 'association') ?>>
<?= message_erreur($erreurs, 'association') ?>
</div>
<?php endif; ?>
<div class="actions"><button type="submit" class="btn btn-primaire btn--s">Enregistrer</button></div>
</form>
</section>

<section class="bloc" aria-labelledby="titre-mdp">
<h2 class="bloc__titre" id="titre-mdp">Mot de passe</h2>
<form method="post" action="<?= e(url('/profil/mot-de-passe')) ?>" class="formulaire" novalidate>
<?= csrf_champ() ?>
<input type="text" name="identifiant" autocomplete="username" value="<?= e($utilisateur->email) ?>" hidden>
<div class="groupe">
<label for="actuel" class="etiquette">MOT DE PASSE ACTUEL</label>
<input id="actuel" name="actuel" type="password" class="champ champ--gris" autocomplete="current-password" required<?= attributs_erreur($erreurs, 'actuel') ?>>
<?= message_erreur($erreurs, 'actuel') ?>
</div>
<div class="groupe">
<label for="nouveau" class="etiquette">NOUVEAU MOT DE PASSE</label>
<input id="nouveau" name="nouveau" type="password" class="champ champ--gris" autocomplete="new-password" minlength="8" required placeholder="8 caractères minimum"<?= attributs_erreur($erreurs, 'nouveau') ?>>
<?= message_erreur($erreurs, 'nouveau') ?>
</div>
<div class="groupe">
<label for="confirmation" class="etiquette">CONFIRMATION</label>
<input id="confirmation" name="confirmation" type="password" class="champ champ--gris" autocomplete="new-password" required<?= attributs_erreur($erreurs, 'confirmation') ?>>
<?= message_erreur($erreurs, 'confirmation') ?>
</div>
<div class="actions"><button type="submit" class="btn btn-contour btn--s">Changer le mot de passe</button></div>
</form>
</section>

<?php if ($utilisateur->estJoueur()): ?>
<section class="bloc" aria-labelledby="titre-historique">
<h2 class="bloc__titre" id="titre-historique">Historique</h2>
<?php if ($historique === []): ?>
<p class="aide">Vos résultats apparaîtront ici après votre premier tournoi.</p>
<?php else: ?>
<ul class="historique">
<?php foreach ($historique as $inscription): ?>
<li><a href="<?= e(url('/tournoi/' . $inscription->tournoiId . '?onglet=resultats')) ?>"><strong><?= e($inscription->tournoi->nom) ?></strong></a><span class="ligne__detail"><?= e(date_courte($inscription->tournoi->dateDebut, false)) ?></span><span class="pastille pastille--<?= $inscription->resultat === 'Vainqueur' ? 'accent' : 'gris' ?>"><?= e($inscription->resultat ?? 'Participation') ?></span></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
</section>
<?php endif; ?>

<?php if (!$utilisateur->estAdmin()): ?>
<section class="bloc zone-danger" aria-labelledby="titre-suppression">
<h2 class="bloc__titre" id="titre-suppression">Supprimer mon compte</h2>
<p class="aide">Vos informations personnelles sont effacées et vos inscriptions à venir annulées. Les résultats déjà publiés restent, sous le nom « Compte supprimé ».</p>
<form method="post" action="<?= e(url('/profil/supprimer')) ?>" class="formulaire" data-confirmer="Supprimer définitivement votre compte ?">
<?= csrf_champ() ?>
<div class="groupe">
<label for="mdp-suppression" class="etiquette">MOT DE PASSE</label>
<input id="mdp-suppression" name="mot_de_passe" type="password" class="champ champ--gris" autocomplete="current-password" required<?= attributs_erreur($erreurs, 'suppression') ?>>
<?= message_erreur($erreurs, 'suppression') ?>
</div>
<div class="actions"><button type="submit" class="btn btn-danger btn--s">Supprimer mon compte</button></div>
</form>
</section>
<?php endif; ?>
</div>
</main>
</div>
