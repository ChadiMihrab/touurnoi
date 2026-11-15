<?php
/**
 * Gestion des comptes (EF15) : recherche, changement de rôle, suspension.
 * Variables : $nbNonLues, $recherche, $liste (Utilisateur[]).
 */
$titrePage = 'Utilisateurs';
?>
<div class="espace">
<?php $railActif = '/admin/utilisateurs'; require __DIR__ . '/../partials/rail.php'; ?>

<main id="contenu" class="espace-contenu">
<?php require __DIR__ . '/../partials/espace_haut.php'; ?>

<form method="get" action="<?= e(url('/admin/utilisateurs')) ?>" class="recherche recherche--compacte" role="search">
<div class="recherche__groupe">
<label for="recherche-utilisateur" class="recherche__etiquette">CHERCHER</label>
<input id="recherche-utilisateur" name="q" type="search" class="recherche__champ recherche__champ--jeu" placeholder="Pseudo, prénom ou e-mail" value="<?= e($recherche) ?>">
</div>
<button type="submit" class="btn btn-primaire btn--m">Rechercher</button>
</form>
<p class="compteur-resultats" role="status"><?= pluriel(count($liste), 'compte') ?><?= $recherche !== '' ? ' pour « ' . e($recherche) . ' »' : '' ?></p>

<?php if ($liste !== []): ?>
<div class="defilement">
<table class="tableau-donnees">
<caption class="visuellement-cache">Comptes utilisateurs</caption>
<thead><tr><th scope="col">Compte</th><th scope="col">E-mail</th><th scope="col">Rôle</th><th scope="col" class="num">Accès</th></tr></thead>
<tbody>
<?php foreach ($liste as $compte): $estMoi = $compte->id === $utilisateur->id; ?>
<tr>
<td><strong><?= e($compte->pseudo) ?></strong><?= $compte->prenom !== '' ? ' <span class="ligne__detail">' . e($compte->prenom) . '</span>' : '' ?></td>
<td><?= e($compte->email) ?></td>
<td>
<?php if ($estMoi || $compte->supprime): ?>
<?= e($compte->libelleRole()) ?>
<?php else: ?>
<form method="post" action="<?= e(url('/admin/utilisateurs/' . $compte->id . '/role')) ?>" class="formulaire-ligne">
<?= csrf_champ() ?>
<label class="visuellement-cache" for="role-<?= $compte->id ?>">Rôle de <?= e($compte->pseudo) ?></label>
<select id="role-<?= $compte->id ?>" name="role" class="champ champ--petit">
<?php foreach (['joueur' => 'Joueur', 'organisateur' => 'Organisateur', 'admin' => 'Administrateur'] as $valeur => $libelle): ?>
<option value="<?= $valeur ?>"<?= $compte->role === $valeur ? ' selected' : '' ?>><?= $libelle ?></option>
<?php endforeach; ?>
</select>
<button type="submit" class="btn btn-contour btn--xs">Changer<span class="visuellement-cache"> le rôle de <?= e($compte->pseudo) ?></span></button>
</form>
<?php endif; ?>
</td>
<td class="num">
<?php if ($compte->supprime): ?>
<span class="pastille pastille--gris">Supprimé</span>
<?php elseif ($estMoi): ?>
<span class="pastille pastille--accent">Vous</span>
<?php else: ?>
<form method="post" action="<?= e(url('/admin/utilisateurs/' . $compte->id . '/bannir')) ?>" class="formulaire-ligne"<?= $compte->banni ? '' : ' data-confirmer="Suspendre le compte de ' . e($compte->pseudo) . ' ? Il ne pourra plus se connecter."' ?>>
<?= csrf_champ() ?>
<?php if ($compte->banni): ?><span class="pastille pastille--direct">Suspendu</span><?php endif; ?>
<button type="submit" class="btn <?= $compte->banni ? 'btn-contour' : 'btn-danger' ?> btn--xs"><?= $compte->banni ? 'Réactiver' : 'Suspendre' ?><span class="visuellement-cache"> <?= e($compte->pseudo) ?></span></button>
</form>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php endif; ?>
</main>
</div>
