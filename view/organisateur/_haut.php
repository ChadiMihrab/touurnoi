<?php
/**
 * En-tête commun aux 3 étapes de l'assistant (maquette 5) : logo, bouton Fermer, titre et étapes.
 * Variables : $etape, $etapeMax, $modification.
 */
$noms = [1 => 'Infos', 2 => 'Format', 3 => 'Inscriptions'];
?>
<header class="entete entete--large">
<a href="<?= e(url('/')) ?>" class="logo"><?= icone('logo') ?><span class="logo__texte">TOUURNOI</span></a>
<form method="post" action="<?= e(url('/organiser/fermer')) ?>">
<?= csrf_champ() ?>
<button type="submit" class="bouton-fermer" aria-label="<?= $modification ? 'Fermer sans enregistrer' : 'Fermer et enregistrer le brouillon' ?>" title="<?= $modification ? 'Fermer sans enregistrer' : 'Fermer et enregistrer le brouillon' ?>"><?= icone('fermer') ?></button>
</form>
</header>

<main id="contenu" class="contenu-creation">
<div class="haut-creation">
<h1><?= $modification ? 'Modifier le tournoi' : 'Nouveau tournoi' ?></h1>
<ol class="etapes" aria-label="Étapes">
<?php foreach ($noms as $numero => $nomEtape): ?>
<?php if ($numero < $etape): ?>
<li class="etapes__faite"><a href="<?= e(url('/organiser/etape/' . $numero)) ?>">✓ <?= $nomEtape ?><span class="visuellement-cache"> (terminée, modifier)</span></a></li>
<?php elseif ($numero === $etape): ?>
<li class="etapes__courante" aria-current="step"><?= $numero ?> <?= $nomEtape ?></li>
<?php elseif ($numero <= $etapeMax): ?>
<li class="etapes__a-faire"><a href="<?= e(url('/organiser/etape/' . $numero)) ?>"><?= $numero ?> <?= $nomEtape ?></a></li>
<?php else: ?>
<li class="etapes__a-faire"><?= $numero ?> <?= $nomEtape ?></li>
<?php endif; ?>
<?php endforeach; ?>
</ol>
</div>
