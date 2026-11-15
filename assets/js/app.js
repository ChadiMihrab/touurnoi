/*
 * Touurnoi : le seul fichier JavaScript du site.
 *
 * Le site marche sans lui (formulaires classiques envoyés au serveur PHP).
 * Ce script ajoute seulement du confort, en 8 petites parties indépendantes :
 *   1. menu mobile          5. bouton « Partager »
 *   2. messages temporaires 6. mise à jour en direct de la page d'un tournoi
 *   3. confirmations        7. aperçu de l'assistant de création
 *   4. compteurs du score   8. mode grand écran
 *
 * Pas de bibliothèque : uniquement les fonctions de base du navigateur
 * (querySelector, addEventListener, fetch).
 * Quand un bouton peut être remplacé par la mise à jour en direct, on écoute
 * les clics sur tout le document (evenement.target.closest) plutôt que sur le bouton.
 */
'use strict';

document.addEventListener('DOMContentLoaded', function () {
  menuMobile();
  messagesTemporaires();
  confirmations();
  compteursScore();
  boutonsPartager();
  miseAJourEnDirect();
  apercuCreation();
  grandEcran();
});

/* ------------------------------------------------------------------
   Petit outil : affiche un message en bas de l'écran (même style que
   les messages envoyés par le serveur).
   ------------------------------------------------------------------ */
function afficherMessage(texte) {
  var toast = document.createElement('p');
  toast.className = 'toast';
  toast.setAttribute('role', 'status');
  toast.textContent = texte;
  document.body.appendChild(toast);
  cacherPlusTard(toast);
}

function cacherPlusTard(toast) {
  setTimeout(function () {
    toast.classList.add('toast--cache');
  }, 4000);
}

/* ------------------------------------------------------------------
   1. Menu mobile : le bouton ☰ ouvre ou ferme la navigation.
   ------------------------------------------------------------------ */
function menuMobile() {
  var bouton = document.querySelector('[data-bouton-menu]');
  var entete = document.querySelector('[data-entete]');
  if (!bouton || !entete) return;

  bouton.addEventListener('click', function () {
    var ouvert = entete.classList.toggle('entete--ouvert');
    bouton.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
  });
}

/* ------------------------------------------------------------------
   2. Messages temporaires (« Score confirmé ») : disparaissent seuls,
   ou au clic.
   ------------------------------------------------------------------ */
function messagesTemporaires() {
  document.querySelectorAll('[data-toast]').forEach(function (toast) {
    cacherPlusTard(toast);
    toast.addEventListener('click', function () {
      toast.classList.add('toast--cache');
    });
  });
}

/* ------------------------------------------------------------------
   3. Confirmations : un formulaire ou un bouton avec data-confirmer="…"
   demande une confirmation avant d'agir (suppression, lancement…).
   ------------------------------------------------------------------ */
function confirmations() {
  // Une seule écoute pour toute la page : elle marche aussi pour les boutons
  // ajoutés plus tard par la mise à jour en direct.
  document.addEventListener('click', function (evenement) {
    var bouton = evenement.target.closest('button[data-confirmer]');
    if (bouton && !window.confirm(bouton.dataset.confirmer)) {
      evenement.preventDefault();
    }
  });
  document.addEventListener('submit', function (evenement) {
    var formulaire = evenement.target;
    if (formulaire.dataset.confirmer && !window.confirm(formulaire.dataset.confirmer)) {
      evenement.preventDefault();
    }
  });
}

/* ------------------------------------------------------------------
   4. Saisie du score (maquette 6) : les boutons − et + changent les
   chiffres, puis on affiche le vainqueur. « Envoyer » reste grisé tant
   que le score n'est pas possible (un seul joueur doit atteindre le
   nombre de manches gagnantes). Le serveur vérifie de toute façon.
   ------------------------------------------------------------------ */
function compteursScore() {
  var formulaire = document.querySelector('[data-saisie-score]');
  if (!formulaire) return;

  var max = Number(formulaire.dataset.manches);
  var champMoi = formulaire.querySelector('[name="score_moi"]');
  var champAdversaire = formulaire.querySelector('[name="score_adversaire"]');
  var resultat = formulaire.querySelector('[data-resultat]');
  var boutonEnvoyer = formulaire.querySelector('[data-envoyer]');

  // Garde un nombre entre 0 et max
  function borner(valeur) {
    var nombre = parseInt(valeur, 10);
    if (isNaN(nombre)) nombre = 0;
    return Math.min(max, Math.max(0, nombre));
  }

  function mettreAJour() {
    var moi = borner(champMoi.value);
    var adversaire = borner(champAdversaire.value);
    var texte;
    if (moi === max && adversaire < max) {
      texte = 'Vainqueur : ' + formulaire.dataset.moi;
    } else if (adversaire === max && moi < max) {
      texte = 'Vainqueur : ' + formulaire.dataset.adversaire;
    } else {
      texte = 'Il faut ' + max + (max > 1 ? ' manches gagnées' : ' manche gagnée') + ' pour l’emporter';
    }
    resultat.textContent = texte;
    boutonEnvoyer.disabled = texte.indexOf('Vainqueur') !== 0;
  }

  // Un clic sur − ou + modifie le champ dont le nom est dans data-moins / data-plus
  formulaire.querySelectorAll('[data-moins], [data-plus]').forEach(function (bouton) {
    bouton.addEventListener('click', function () {
      var nom = bouton.dataset.moins || bouton.dataset.plus;
      var champ = formulaire.querySelector('[name="' + nom + '"]');
      var pas = bouton.dataset.moins ? -1 : 1;
      champ.value = borner(Number(champ.value) + pas);
      mettreAJour();
    });
  });

  // Le joueur peut aussi taper le chiffre directement
  [champMoi, champAdversaire].forEach(function (champ) {
    champ.addEventListener('input', mettreAJour);
    champ.addEventListener('change', function () {
      champ.value = borner(champ.value);
      mettreAJour();
    });
  });

  mettreAJour();
}

/* ------------------------------------------------------------------
   5. « Partager » : menu de partage du téléphone s'il existe,
   sinon copie du lien dans le presse-papiers.
   ------------------------------------------------------------------ */
function boutonsPartager() {
  document.addEventListener('click', function (evenement) {
    var bouton = evenement.target.closest('[data-partager]');
    if (!bouton) return;
    var adresse = new URL(bouton.dataset.partager, window.location.href).href;

    if (navigator.share) {
      navigator.share({ title: bouton.dataset.titre, url: adresse }).catch(function () {
        // l'utilisateur a fermé le menu de partage : rien à faire
      });
    } else if (navigator.clipboard) {
      navigator.clipboard.writeText(adresse).then(
        function () { afficherMessage('Lien copié : collez-le dans votre groupe.'); },
        function () { afficherMessage('Lien du tournoi : ' + adresse); }
      );
    } else {
      afficherMessage('Lien du tournoi : ' + adresse);
    }
  });
}

/* ------------------------------------------------------------------
   6. Page d'un tournoi en direct : toutes les 10 secondes, on demande
   à l'API (/api/tournois/{id}) la date du dernier changement. Si elle
   a changé, on recharge la page en arrière-plan et on remplace les zones
   marquées data-direct-zone (titre et tableau), sans faire défiler.
   ------------------------------------------------------------------ */
function miseAJourEnDirect() {
  var page = document.querySelector('[data-direct]');
  if (!page) return;

  var adresseApi = page.dataset.direct;
  var derniereMaj = page.dataset.maj;

  function verifier() {
    if (document.hidden) return; // onglet en arrière-plan : on ne fait rien

    fetch(adresseApi, { headers: { Accept: 'application/json' } })
      .then(function (reponse) { return reponse.ok ? reponse.json() : null; })
      .then(function (donnees) {
        if (!donnees || String(donnees.derniereMaj) === String(derniereMaj)) return;
        derniereMaj = donnees.derniereMaj;
        return rechargerZones();
      })
      .catch(function () {
        // réseau coupé : on réessaiera au prochain tour
      });
  }

  function rechargerZones() {
    return fetch(window.location.href)
      .then(function (reponse) { return reponse.text(); })
      .then(function (html) {
        var nouvellePage = new DOMParser().parseFromString(html, 'text/html');
        document.querySelectorAll('[data-direct-zone]').forEach(function (zone) {
          var nouvelle = nouvellePage.querySelector('[data-direct-zone="' + zone.dataset.directZone + '"]');
          if (nouvelle) zone.innerHTML = nouvelle.innerHTML;
        });
        afficherMessage('Tableau mis à jour');
      });
  }

  setInterval(verifier, 10000);
}

/* ------------------------------------------------------------------
   7. Assistant de création (maquette 5) : l'aperçu à droite suit la
   saisie. Le calcul des tours et des matchs est le même qu'en PHP
   (TournoiDTO::estimer).
   ------------------------------------------------------------------ */
var JOURS = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
var MOIS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

function estimer(format, places) {
  places = Math.max(2, places || 0);
  var tours = Math.ceil(Math.log2(places));
  if (format === 'DOUBLE_ELIMINATION') {
    return { tours: 2 * tours, matchs: 2 * places - 2 };
  }
  if (format === 'POULES') {
    // Poules de 4 environ (une seule poule jusqu'à 6 joueurs) ; chacun joue contre tous
    var nbPoules = places <= 6 ? 1 : Math.ceil(places / 4);
    var matchs = 0;
    var toursPoules = 0;
    for (var i = 0; i < nbPoules; i++) {
      var taille = Math.floor(places / nbPoules) + (i < places % nbPoules ? 1 : 0);
      matchs += taille * (taille - 1) / 2;
      toursPoules = Math.max(toursPoules, taille % 2 === 0 ? taille - 1 : taille);
    }
    return { tours: toursPoules, matchs: matchs };
  }
  return { tours: tours, matchs: places - 1 };
}

function apercuCreation() {
  var formulaire = document.querySelector('[data-assistant]');
  var apercu = document.querySelector('[data-apercu]');
  if (!formulaire || !apercu) return;

  // Valeur d'un champ du formulaire (ou null s'il n'est pas sur cette étape)
  function valeur(nom) {
    var champ = formulaire.querySelector('[data-apercu-source="' + nom + '"]:checked')
      || formulaire.querySelector('[data-apercu-source="' + nom + '"]:not([type="radio"])');
    return champ ? champ.value.trim() : null;
  }

  // Écrit un texte dans l'aperçu ; texte vide = texte d'exemple en gris
  function ecrire(cle, texte, exemple) {
    var element = apercu.querySelector('[data-apercu-' + cle + ']');
    if (!element) return;
    element.textContent = texte || exemple;
    element.classList.toggle('apercu__vide', !texte);
  }

  function mettreAJour() {
    // Étape 1 : nom, jeu, date et lieu
    if (valeur('nom') !== null) {
      ecrire('nom', valeur('nom'), 'Nom du tournoi');

      var select = formulaire.querySelector('[data-apercu-source="jeu"]');
      var jeu = select.value ? select.options[select.selectedIndex].text : '';
      if (jeu && valeur('variante')) jeu += ' · ' + valeur('variante');
      ecrire('jeu', jeu, 'Jeu');

      var morceaux = [];
      if (valeur('date') && valeur('heure')) {
        var d = new Date(valeur('date') + 'T' + valeur('heure'));
        var jour = JOURS[d.getDay()];
        morceaux.push(jour.charAt(0).toUpperCase() + jour.slice(1) + ' ' + d.getDate() + ' ' + MOIS[d.getMonth()]);
        morceaux.push(valeur('heure').replace(':', 'h'));
      }
      if (valeur('lieu')) morceaux.push(valeur('lieu'));
      ecrire('infos', morceaux.join(' · '), 'Date · heure · lieu');
    }

    // Étape 2 : format et nombre de places
    if (valeur('format') !== null) {
      var resultat = estimer(valeur('format'), parseInt(valeur('places'), 10));
      var tours = apercu.querySelector('[data-apercu-tours]');
      var matchs = apercu.querySelector('[data-apercu-matchs]');
      tours.textContent = resultat.tours;
      tours.nextElementSibling.textContent = resultat.tours > 1 ? 'tours' : 'tour';
      matchs.textContent = resultat.matchs;
      matchs.nextElementSibling.textContent = resultat.matchs > 1 ? 'matchs' : 'match';
    }
  }

  formulaire.addEventListener('input', mettreAJour);
  formulaire.addEventListener('change', mettreAJour);
}

/* ------------------------------------------------------------------
   8. Mode grand écran : le tableau occupe tout l'écran (pratique sur
   la télévision de la salle). Échap pour sortir.
   ------------------------------------------------------------------ */
function grandEcran() {
  document.addEventListener('click', function (evenement) {
    var bouton = evenement.target.closest('[data-plein-ecran]');
    if (!bouton) return;

    var zone = document.querySelector('.corps-tournoi');
    if (document.fullscreenElement) {
      document.exitFullscreen();
    } else if (zone && zone.requestFullscreen) {
      zone.requestFullscreen().catch(function () {
        afficherMessage('Le mode grand écran n’est pas disponible sur cet appareil.');
      });
    }
  });
}
