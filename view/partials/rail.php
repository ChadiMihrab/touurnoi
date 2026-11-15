<?php
/**
 * Menu vertical de l'espace connecté (maquette 3). Les entrées dépendent du rôle.
 * $railActif (facultatif) : chemin de l'entrée à mettre en avant.
 */
$liens = $utilisateur->estAdmin()
    ? [
        ['/admin', 'grille', 'Tableau de bord'],
        ['/admin/utilisateurs', 'utilisateurs', 'Utilisateurs'],
        ['/admin/jeux', 'manette', 'Jeux'],
        ['/admin/signalements', 'drapeau', 'Signalements'],
        ['/profil', 'profil', 'Mon profil'],
    ]
    : [
        ['/tableau-de-bord', 'grille', 'Tableau de bord'],
        ['/mes-tournois', 'tableau', 'Mes tournois'],
        ['/organiser', 'plus', 'Organiser un tournoi'],
        ['/profil', 'profil', 'Mon profil'],
    ];
$actif = $railActif ?? chemin_demande();
?>
<nav class="rail" aria-label="Menu">
<a href="<?= e(url('/')) ?>" class="rail__logo" aria-label="Accueil Touurnoi"><?= icone('logo') ?></a>
<?php foreach ($liens as [$chemin, $icone, $libelle]): ?>
<a href="<?= e(url($chemin)) ?>" class="rail__lien" aria-label="<?= e($libelle) ?>" title="<?= e($libelle) ?>"<?= $actif === $chemin ? ' aria-current="page"' : '' ?>><?= icone($icone) ?></a>
<?php endforeach; ?>
<div class="rail__bas">
<form method="post" action="<?= e(url('/deconnexion')) ?>">
<?= csrf_champ() ?>
<button type="submit" class="rail__lien" aria-label="Se déconnecter" title="Se déconnecter"><?= icone('deconnexion') ?></button>
</form>
</div>
</nav>
