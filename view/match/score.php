<?php
/**
 * Saisie du score sur téléphone (maquette 6) et ses écrans d'état.
 * Variables : $match, $tournoi, $etat, $erreur, $nomTour, $moi, $adversaire,
 *             $scoreMoi, $scoreAdversaire, $litige.
 * $etat : saisie | envoye | a_confirmer | litige | termine | attente
 */
$nomAdversaire = $adversaire?->pseudo ?? 'votre adversaire';
$max = $tournoi->manchesGagnantes;
$lienTableau = url('/tournoi/' . $tournoi->id);
$pseudos = (new UtilisateurRepository())->pseudos();
?>
<div class="ecran-mobile">
<header class="ecran-mobile__entete">
<a href="<?= e(url('/tableau-de-bord')) ?>" class="bouton-retour" aria-label="Retour"><?= icone('retour') ?></a>
<p class="ecran-mobile__titre"><?= e($nomTour) ?> · <?= e($tournoi->libelleManches()) ?></p>
</header>

<?php if ($etat === 'saisie'): ?>
<?php /* Formulaire : les boutons − et + modifient les champs (JavaScript) ; sans JavaScript, on tape les chiffres. */ ?>
<main id="contenu" class="ecran-mobile__principal">
<form class="saisie" method="post" action="<?= e(url('/match/' . $match->id . '/score')) ?>"
      data-saisie-score data-manches="<?= $max ?>" data-moi="<?= e($moi->pseudo) ?>" data-adversaire="<?= e($nomAdversaire) ?>">
<?= csrf_champ() ?>
<?php if ($erreur): ?>
<p class="message message--erreur" role="alert"><?= e($erreur) ?></p>
<?php endif; ?>
<?php foreach ([['moi', $moi->pseudo, 'Vous', $scoreMoi], ['adversaire', $nomAdversaire, 'Adversaire', $scoreAdversaire]] as [$cle, $pseudo, $role, $valeur]): ?>
<?php if ($cle === 'adversaire'): ?><p class="saisie__vs" aria-hidden="true">VS</p><?php endif; ?>
<div class="joueur-score">
<div>
<p class="joueur-score__nom" id="nom-<?= $cle ?>"><?= e($pseudo) ?></p>
<p class="joueur-score__role"><?= $role ?></p>
</div>
<div class="compteur">
<button type="button" class="compteur__moins" aria-label="Retirer une manche à <?= e($pseudo) ?>" data-moins="score_<?= $cle ?>">−</button>
<input class="compteur__valeur" type="number" name="score_<?= $cle ?>" id="score_<?= $cle ?>" value="<?= (int) $valeur ?>" min="0" max="<?= $max ?>" inputmode="numeric" aria-labelledby="nom-<?= $cle ?>" aria-describedby="resultat-saisie">
<button type="button" class="compteur__plus" aria-label="Ajouter une manche à <?= e($pseudo) ?>" data-plus="score_<?= $cle ?>">+</button>
</div>
</div>
<?php endforeach; ?>

<p class="saisie__resultat" id="resultat-saisie" aria-live="polite" data-resultat>
<?php if ($scoreMoi === $max && $scoreAdversaire < $max): ?>Vainqueur : <?= e($moi->pseudo) ?>
<?php elseif ($scoreAdversaire === $max && $scoreMoi < $max): ?>Vainqueur : <?= e($nomAdversaire) ?>
<?php else: ?>Il faut <?= pluriel($max, 'manche gagnée', 'manches gagnées') ?> pour l’emporter<?php endif; ?>
</p>

<div class="saisie__bas">
<button type="submit" class="btn btn-primaire bouton-envoyer" data-envoyer>Envoyer</button>
<p class="saisie__note"><?= e($nomAdversaire) ?> confirmera le score.</p>
<a href="<?= e(url('/match/' . $match->id . '/probleme')) ?>" class="saisie__lien">Signaler un problème</a>
</div>
</form>
</main>

<?php elseif ($etat === 'envoye'): ?>
<main id="contenu" class="etat-score">
<span class="etat-score__icone" aria-hidden="true"><?= icone('coche') ?></span>
<h2>Envoyé</h2>
<p class="etat-score__score"><?= $scoreMoi ?> – <?= $scoreAdversaire ?></p>
<p class="etat-score__texte">En attente de <?= e($nomAdversaire) ?>.</p>
<a href="<?= e($lienTableau) ?>" class="btn btn-sombre">Voir le tableau</a>
<form method="post" action="<?= e(url('/match/' . $match->id . '/corriger')) ?>">
<?= csrf_champ() ?>
<button type="submit" class="btn btn-texte">Corriger</button>
</form>
</main>

<?php elseif ($etat === 'a_confirmer'): ?>
<?php $expiration = date('G\hi', (int) $match->saisiLe + DELAI_VALIDATION_SCORE); ?>
<main id="contenu" class="etat-score">
<span class="etat-score__icone etat-score__icone--attente" aria-hidden="true"><?= icone('horloge') ?></span>
<h2>À confirmer</h2>
<p class="etat-score__score"><?= e($pseudos[$match->joueur1Id] ?? '?') ?> <?= (int) $match->score1 ?> – <?= (int) $match->score2 ?> <?= e($pseudos[$match->joueur2Id] ?? '?') ?></p>
<p class="etat-score__texte"><?= e($nomAdversaire) ?> a saisi ce score. Sans réponse de votre part, il sera validé automatiquement à <?= e($expiration) ?>.</p>
<div class="etat-score__boutons">
<form method="post" action="<?= e(url('/match/' . $match->id . '/confirmer')) ?>">
<?= csrf_champ() ?>
<button type="submit" class="btn btn-primaire bouton-envoyer btn--bloc">Confirmer le score</button>
</form>
<details>
<summary>Ce n’est pas le bon score</summary>
<form method="post" action="<?= e(url('/match/' . $match->id . '/contester')) ?>" class="formulaire">
<?= csrf_champ() ?>
<div class="groupe">
<label for="motif" class="etiquette">QUE S’EST-IL PASSÉ ?</label>
<textarea id="motif" name="motif" class="champ" required minlength="5" maxlength="500" placeholder="Ex. : j’ai gagné la 2e manche, le score est 1 – 2."></textarea>
</div>
<button type="submit" class="btn btn-danger btn--m btn--bloc">Contester : l’organisateur tranchera</button>
</form>
</details>
</div>
</main>

<?php elseif ($etat === 'litige'): ?>
<main id="contenu" class="etat-score">
<span class="etat-score__icone etat-score__icone--alerte" aria-hidden="true"><?= icone('alerte') ?></span>
<h2>Litige en cours</h2>
<p class="etat-score__texte">L’organisateur a été prévenu et va trancher. Le match est en pause d’ici là.</p>
<?php if ($litige !== null): ?>
<p class="etat-score__citation">« <?= e($litige->motif) ?> »</p>
<?php endif; ?>
<a href="<?= e($lienTableau) ?>" class="btn btn-sombre">Voir le tableau</a>
</main>

<?php elseif ($etat === 'termine'): ?>
<main id="contenu" class="etat-score">
<span class="etat-score__icone" aria-hidden="true"><?= icone('coche') ?></span>
<h2>Match terminé</h2>
<p class="etat-score__score"><?= $scoreMoi ?> – <?= $scoreAdversaire ?></p>
<p class="etat-score__texte"><?= $match->vainqueurId === $moi->id ? 'Bravo, vous passez au tour suivant !' : 'Victoire de ' . e($nomAdversaire) . '. Merci d’avoir joué !' ?></p>
<a href="<?= e($lienTableau) ?>" class="btn btn-sombre">Voir le tableau</a>
</main>

<?php else: /* attente : l'adversaire n'est pas encore connu */ ?>
<main id="contenu" class="etat-score">
<span class="etat-score__icone etat-score__icone--attente" aria-hidden="true"><?= icone('horloge') ?></span>
<h2>Patience</h2>
<p class="etat-score__texte">Votre adversaire n’est pas encore connu. Vous recevrez une notification dès que le match pourra commencer.</p>
<a href="<?= e($lienTableau) ?>" class="btn btn-sombre">Voir le tableau</a>
</main>
<?php endif; ?>
</div>
