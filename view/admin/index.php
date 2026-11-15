<?php
/**
 * Tableau de bord de l'administration (EF15, EF16).
 * Variables : $nbNonLues, $nbUtilisateurs, $nbTournois, $signalements (en attente), $tournois (id → Tournoi), $pseudos.
 */
$titrePage = 'Salut ' . $utilisateur->prenomOuPseudo();
$recents = array_filter($tournois, fn (Tournoi $t) => !$t->estBrouillon());
usort($recents, fn ($a, $b) => strcmp($b->dateDebut, $a->dateDebut));
$recents = array_slice($recents, 0, 6);
// Signalement le plus récent (pour la carte « À traiter »)
$dernier = null;
foreach ($signalements as $signalement) {
    if ($dernier === null || $signalement->date > $dernier->date) {
        $dernier = $signalement;
    }
}
?>
<div class="espace">
<?php $railActif = '/admin'; require __DIR__ . '/../partials/rail.php'; ?>

<main id="contenu" class="espace-contenu">
<?php require __DIR__ . '/../partials/espace_haut.php'; ?>

<?php if ($signalements !== []): ?>
<section class="carte-match carte-match--alerte" aria-label="Signalements à traiter">
<div class="carte-match__texte">
<span class="carte-match__surtitre">À traiter</span>
<p class="carte-match__titre"><?= pluriel(count($signalements), 'signalement') ?></p>
<p class="carte-match__sous-titre">Le plus récent : <?= e($tournois[$dernier->tournoiId]->nom ?? 'tournoi supprimé') ?></p>
</div>
<a href="<?= e(url('/admin/signalements')) ?>" class="btn btn-clair">Examiner</a>
</section>
<?php endif; ?>

<section class="chiffres" aria-label="Chiffres du site">
<div class="chiffre"><p class="chiffre__valeur"><?= $nbUtilisateurs ?></p><p class="chiffre__libelle">Utilisateurs</p></div>
<div class="chiffre"><p class="chiffre__valeur chiffre__valeur--accent"><?= $nbTournois ?></p><p class="chiffre__libelle">Tournois publiés</p></div>
<div class="chiffre"><p class="chiffre__valeur"><?= count($signalements) ?></p><p class="chiffre__libelle">Signalements en attente</p></div>
</section>

<section class="liste-section" aria-labelledby="titre-recents">
<h2 id="titre-recents">Derniers tournois</h2>
<ul class="liste-lignes">
<?php foreach ($recents as $tournoi): ?>
<?php [$texte, $style] = match (true) {
    $tournoi->masque => ['Masqué', 'gris'],
    $tournoi->estEnCours() => ['En cours', 'direct'],
    $tournoi->estTermine() => ['Terminé', 'gris'],
    default => ['Inscriptions', 'accent'],
}; ?>
<li><a href="<?= e(url('/tournoi/' . $tournoi->id)) ?>" class="ligne"><span><strong><?= e($tournoi->nom) ?></strong> <span class="ligne__detail">· <?= e($pseudos[$tournoi->organisateurId] ?? '?') ?> · <?= e(date_relative($tournoi->dateDebut)) ?></span></span><span class="pastille pastille--<?= $style ?>"><?= $texte ?></span></a></li>
<?php endforeach; ?>
</ul>
</section>
</main>
</div>
