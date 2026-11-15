"""Génère les fichiers JSON de démonstration de Touurnoi (dossier data/).

Les données reprennent celles des maquettes (Coupe du BDE, Noa_K contre Lina_…),
rendues cohérentes entre elles. Mot de passe de tous les comptes : « touurnoi ».

Usage, depuis la racine du projet :
    python3 outils/generer_donnees.py data "$(php -r 'echo password_hash("touurnoi", PASSWORD_DEFAULT);')"
"""
import json
import sys

DOSSIER = sys.argv[1]
HASH = sys.argv[2]

# ------------------------------------------------------------------ utilisateurs
joueurs = [
    ("Noa_K", "Noa", "noa@touurnoi.fr", 12, 18, 9),
    ("Lina_", "Lina", "lina@touurnoi.fr", 9, 21, 11),
    ("Tom_R", "Tom", "tom@touurnoi.fr", 15, 14, 10),
    ("Yanis", "Yanis", "yanis@touurnoi.fr", 7, 25, 8),
    ("Sami", "Sami", "sami@touurnoi.fr", 22, 9, 12),
    ("Hugo.B", "Hugo", "hugo@touurnoi.fr", 18, 11, 11),
    ("Maëlys", "Maëlys", "maelys@touurnoi.fr", 20, 10, 9),
    ("Inès", "Inès", "ines@touurnoi.fr", 26, 6, 10),
    ("Jules_", "Jules", "jules@touurnoi.fr", 30, 4, 9),
    ("Léa.M", "Léa", "lea@touurnoi.fr", 28, 5, 8),
    ("Adam", "Adam", "adam@touurnoi.fr", 33, 3, 7),
    ("Chloé_P", "Chloé", "chloe@touurnoi.fr", 31, 4, 6),
]
autres = [
    ("Zugzwang", "Lucas"), ("Mat_en_3", "Emma"), ("Tour_Blanche", "Louise"), ("Cavalier8", "Gabriel"),
    ("Fou_du_roi", "Arthur"), ("Gambit_Dame", "Alice"), ("Pion_Passe", "Raphaël"), ("Roque_Long", "Jade"),
    ("Sicilienne", "Léna"), ("Caro_Kann", "Mathis"), ("Blitz_Lucas", "Lucas"), ("Nina.R", "Nina"),
    ("Theo_K", "Théo"), ("Emma_L", "Emma"), ("Rayan", "Rayan"), ("Manon.D", "Manon"), ("Enzo", "Enzo"),
    ("Sarah_B", "Sarah"), ("Lucas_V", "Lucas"), ("Jade", "Jade"), ("Nathan.P", "Nathan"), ("Louise_", "Louise"),
    ("Hugo_R", "Hugo"), ("Camille_T", "Camille"), ("Mathis", "Mathis"), ("Zoe.G", "Zoé"), ("Ethan_", "Ethan"),
    ("Lilou", "Lilou"), ("Kylian_M", "Kylian"), ("Anais_", "Anaïs"), ("Ibrahim", "Ibrahim"), ("Sofia.B", "Sofia"),
    ("Malo", "Malo"),
]

utilisateurs = []
for i, (pseudo, prenom, email, classement, v, d) in enumerate(joueurs, start=1):
    utilisateurs.append({
        "id": i, "role": "joueur", "prenom": prenom, "pseudo": pseudo, "email": email, "motDePasse": HASH,
        "dateInscription": f"2025-{(i % 9) + 1:02d}-{(i * 3) % 27 + 1:02d}T10:00:00", "banni": False,
        "classement": classement, "nbVictoires": v, "nbDefaites": d,
    })
for k, (pseudo, prenom) in enumerate(autres):
    i = 13 + k
    utilisateurs.append({
        "id": i, "role": "joueur", "prenom": prenom, "pseudo": pseudo,
        "email": pseudo.lower().replace(".", "").replace("_", "") + "@exemple.fr", "motDePasse": HASH,
        "dateInscription": f"2026-{(k % 8) + 1:02d}-{(k * 5) % 27 + 1:02d}T18:30:00", "banni": False,
        "classement": 34 + k, "nbVictoires": (k * 7) % 13, "nbDefaites": (k * 5) % 11,
    })
organisateurs = [
    (46, "BDE_Campus", "Camille", "bde@touurnoi.fr", "BDE Campus"),
    (47, "Club11", "Paul", "club11@touurnoi.fr", "Club d’échecs du 11e"),
    (48, "LePixel", "Malik", "pixel@touurnoi.fr", "Bar Le Pixel"),
    (49, "CashGaming", "Kevin", "cash@touurnoi.fr", "CashGaming"),
]
for i, pseudo, prenom, email, asso in organisateurs:
    utilisateurs.append({
        "id": i, "role": "organisateur", "prenom": prenom, "pseudo": pseudo, "email": email, "motDePasse": HASH,
        "dateInscription": "2025-09-01T09:00:00", "banni": False, "association": asso,
    })
utilisateurs.append({
    "id": 50, "role": "admin", "prenom": "Sarah", "pseudo": "Equipe_Touurnoi", "email": "admin@touurnoi.fr",
    "motDePasse": HASH, "dateInscription": "2025-06-01T09:00:00", "banni": False, "niveauAcces": 1,
})

# ------------------------------------------------------------------ jeux
jeux = [
    {"id": 1, "nom": "Street Fighter 6", "plateforme": "PS5 · PC"},
    {"id": 2, "nom": "Échecs", "plateforme": "Plateau"},
    {"id": 3, "nom": "Ping-pong", "plateforme": "Table"},
    {"id": 4, "nom": "Super Smash Bros. Ultimate", "plateforme": "Switch"},
    {"id": 5, "nom": "Mario Kart 8 Deluxe", "plateforme": "Switch"},
    {"id": 6, "nom": "Baby-foot", "plateforme": "Table"},
    {"id": 7, "nom": "EA Sports FC 26", "plateforme": "PS5 · PC"},
    {"id": 8, "nom": "Rocket League", "plateforme": "PC · consoles"},
    {"id": 9, "nom": "Tekken 8", "plateforme": "PS5 · PC"},
]

# ------------------------------------------------------------------ tournois
def tournoi(id, nom, jeu, variante, date, lieu, ville, places, fmt, manches, placement, statut, org, checkin=False, desc=""):
    return {"id": id, "nom": nom, "jeuId": jeu, "variante": variante, "dateDebut": date, "lieu": lieu, "ville": ville,
            "nbPlaces": places, "format": fmt, "manchesGagnantes": manches, "placement": placement, "statut": statut,
            "organisateurId": org, "checkinOuvert": checkin, "masque": False, "description": desc}

SE = "ELIMINATION_SIMPLE"
tournois = [
    tournoi(1, "Coupe du BDE", 1, None, "2026-10-17T14:00", "Foyer étudiant", "Paris", 16, SE, 2, "tetes", "EN_COURS", 46,
            desc="Tournoi en 1 contre 1 sur Street Fighter 6, ouvert à tous les étudiants. Matchs en 2 manches gagnantes, finale comprise."),
    tournoi(2, "Open d’échecs", 2, "Blitz", "2026-10-18T14:00", "Club du 11e", "Paris", 32, SE, 1, "tetes", "INSCRIPTIONS_OUVERTES", 47, True,
            desc="Parties de 5 minutes plus 3 secondes par coup. Têtes de série selon le classement du club."),
    tournoi(3, "Jeudi soir", 3, None, "2026-10-22T19:00", "Gymnase", "Paris", 16, SE, 2, "tirage", "INSCRIPTIONS_OUVERTES", 46,
            desc="Ping-pong détente au gymnase du campus. Raquettes prêtées sur place."),
    tournoi(4, "Smash du Pixel", 4, None, "2026-10-22T20:00", "Bar Le Pixel", "Paris", 16, SE, 2, "tirage", "INSCRIPTIONS_OUVERTES", 48,
            desc="Règles compétitives : 3 vies, 7 minutes, objets désactivés."),
    tournoi(5, "Mario Kart Cup", 5, "150cc", "2026-11-07T15:00", "Médiathèque Lacassagne", "Lyon", 32, "POULES", 1, "tirage", "INSCRIPTIONS_OUVERTES", 48,
            desc="Phase de poules en 150cc. Venez avec votre bonne humeur, les manettes sont fournies."),
    tournoi(6, "Baby-foot de rentrée", 6, None, "2026-09-25T18:00", "Foyer étudiant", "Paris", 8, SE, 2, "tirage", "TERMINE", 46,
            desc="Le tournoi de la rentrée, en 1 contre 1."),
    tournoi(7, "Coupe de printemps", 1, None, "2026-04-11T14:00", "Foyer étudiant", "Paris", 16, SE, 2, "tetes", "TERMINE", 46),
    tournoi(8, "Tournoi d’été", 3, None, "2026-06-20T17:00", "Gymnase", "Paris", 16, SE, 2, "tirage", "TERMINE", 46),
    tournoi(9, "Blitz du dimanche", 2, "Blitz", "2026-03-15T14:00", "Club du 11e", "Paris", 32, SE, 1, "tetes", "TERMINE", 47),
    tournoi(10, "Tournoi FC du campus", 7, None, "2026-11-14T14:00", "Foyer étudiant", "Paris", 16, SE, 1, "tirage", "BROUILLON", 46,
            desc="Brouillon : à publier après validation du foyer."),
    tournoi(11, "GROS CASH PRIZE 1000€ !!!", 7, None, "2026-10-30T20:00", "En ligne", "En ligne", 64, SE, 1, "tirage", "INSCRIPTIONS_OUVERTES", 49,
            desc="1000€ à gagner !!! Frais d’inscription de 20€ à payer par virement avant le tournoi, contactez-moi en privé."),
]

# ------------------------------------------------------------------ inscriptions
inscriptions = []


def inscrire(tournoi_id, joueur, date, tete=None, checkin=False, statut="INSCRIT", resultat=None):
    inscriptions.append({"id": len(inscriptions) + 1, "joueurId": joueur, "tournoiId": tournoi_id,
                         "dateInscription": date, "teteDeSerie": tete, "checkIn": checkin,
                         "statut": statut, "resultat": resultat})


# T1 Coupe du BDE : 12 inscrits, 8 présents au check-in
tetes_t1 = {1: 1, 4: 2, 3: 3, 2: 4, 6: 5, 7: 6, 8: 7, 5: 8}
for j in range(1, 13):
    inscrire(1, j, f"2026-10-{(j % 9) + 1:02d}T12:{j:02d}:00", tetes_t1.get(j), j <= 8)

# T2 Open d'échecs : 32 inscrits (dont Noa_K), check-in ouvert, liste d'attente de 3
inscrire(2, 1, "2026-10-09T18:30:00", 11)
for k, j in enumerate(range(13, 44)):
    tete = {13: 1, 14: 2, 15: 3, 16: 4, 17: 5, 18: 6, 19: 7, 20: 8}.get(j)
    inscrire(2, j, f"2026-10-0{(k % 8) + 1}T09:{k:02d}:00", tete, 13 <= j <= 30)
inscrire(2, 44, "2026-10-12T08:00:00", statut="LISTE_ATTENTE")
inscrire(2, 45, "2026-10-13T08:00:00", statut="LISTE_ATTENTE")
inscrire(2, 2, "2026-10-14T21:00:00", statut="LISTE_ATTENTE")

# T3 Jeudi soir : 5 inscrits
for k, j in enumerate([2, 3, 6, 5, 11]):
    inscrire(3, j, f"2026-10-1{k}T19:00:00")

# T4 Smash du Pixel : complet, Noa_K n°2 sur la liste d'attente
for k, j in enumerate(range(3, 19)):
    inscrire(4, j, f"2026-10-0{(k % 9) + 1}T20:{k:02d}:00")
inscrire(4, 19, "2026-10-10T09:00:00", statut="LISTE_ATTENTE")
inscrire(4, 1, "2026-10-12T10:04:00", statut="LISTE_ATTENTE")
inscrire(4, 20, "2026-10-13T11:00:00", statut="LISTE_ATTENTE")

# T5 Mario Kart Cup : 9 inscrits
for k, j in enumerate(range(21, 30)):
    inscrire(5, j, f"2026-10-1{k % 6}T14:00:00")

# T6 Baby-foot (terminé, tableau complet)
res_t6 = {1: "Finaliste", 2: "Demi-finale", 3: "Demi-finale", 4: "Vainqueur", 5: "Quart de finale",
          9: "Quart de finale", 10: "Quart de finale", 12: "Quart de finale"}
for j, r in res_t6.items():
    inscrire(6, j, "2026-09-20T12:00:00", checkin=True, resultat=r)

# T7 Coupe de printemps (archivé)
res_t7 = {1: "Vainqueur", 4: "Finaliste", 2: "Demi-finale", 3: "Demi-finale"}
for j in [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16]:
    r = res_t7.get(j, "Quart de finale" if j <= 8 else "Huitième de finale")
    inscrire(7, j, "2026-04-01T12:00:00", checkin=True, resultat=r)

# T8 Tournoi d'été (archivé)
res_t8 = {2: "Vainqueur", 6: "Finaliste", 3: "Demi-finale", 9: "Demi-finale", 1: "Quart de finale",
          5: "Quart de finale", 10: "Quart de finale", 11: "Quart de finale"}
for j in [1, 2, 3, 5, 6, 9, 10, 11, 13, 14, 15, 16, 17, 18, 19, 20]:
    inscrire(8, j, "2026-06-10T12:00:00", checkin=True, resultat=res_t8.get(j, "Huitième de finale"))

# T9 Blitz du dimanche (archivé)
res_t9 = {13: "Vainqueur", 14: "Finaliste", 15: "Demi-finale", 17: "Demi-finale"}
for j in [1] + list(range(13, 44)):
    if j in res_t9:
        r = res_t9[j]
    elif j in (16, 18, 19, 20):
        r = "Quart de finale"
    elif j in (1, 21, 22, 23, 24, 25, 26, 27):
        r = "Huitième de finale"
    else:
        r = "Seizième de finale"
    inscrire(9, j, "2026-03-01T12:00:00", checkin=True, resultat=r)

# T11 tournoi signalé
inscrire(11, 30, "2026-10-15T22:00:00")
inscrire(11, 31, "2026-10-16T08:00:00")

# ------------------------------------------------------------------ matchs
rencontres = []


def match(tid, tour, pos, j1, j2, s1, s2, statut, poste, heure, sources=(None, None), vainqueur=None, maj=1760702400):
    rencontres.append({
        "id": len(rencontres) + 1, "tournoiId": tid, "phase": "principal", "tour": tour, "position": pos,
        "groupe": None, "joueur1Id": j1, "joueur2Id": j2, "score1": s1, "score2": s2, "statut": statut,
        "poste": poste, "heurePrevue": heure, "saisiPar": None, "saisiLe": None, "vainqueurId": vainqueur,
        "exempt": False,
        "source1": {"type": "gagnant", "rencontreId": sources[0]} if sources[0] else None,
        "source2": {"type": "gagnant", "rencontreId": sources[1]} if sources[1] else None,
        "majLe": maj,
    })


# Coupe du BDE : quarts terminés, demi-finale 1 en cours (1-1), demi-finale 2 à venir, finale inconnue
match(1, 1, 0, 1, 5, 2, 1, "TERMINE", 1, "14:00", vainqueur=1)
match(1, 1, 1, 2, 6, 2, 0, "TERMINE", 2, "14:00", vainqueur=2)
match(1, 1, 2, 7, 3, 1, 2, "TERMINE", 3, "14:00", vainqueur=3)
match(1, 1, 3, 4, 8, 2, 0, "TERMINE", 4, "14:00", vainqueur=4)
match(1, 2, 0, 1, 2, 1, 1, "EN_COURS", 2, "14:40", (1, 2))
match(1, 2, 1, 3, 4, None, None, "A_VENIR", 1, "15:10", (3, 4))
match(1, 3, 0, None, None, None, None, "A_VENIR", 1, "15:40", (5, 6))

# Baby-foot de rentrée : tableau terminé
match(6, 1, 0, 1, 12, 2, 0, "TERMINE", 1, "18:00", vainqueur=1)
match(6, 1, 1, 3, 9, 2, 1, "TERMINE", 2, "18:00", vainqueur=3)
match(6, 1, 2, 2, 5, 2, 1, "TERMINE", 3, "18:00", vainqueur=2)
match(6, 1, 3, 4, 10, 2, 0, "TERMINE", 4, "18:00", vainqueur=4)
match(6, 2, 0, 1, 3, 2, 1, "TERMINE", 1, "18:30", (8, 9), vainqueur=1)
match(6, 2, 1, 4, 2, 2, 0, "TERMINE", 2, "18:30", (10, 11), vainqueur=4)
match(6, 3, 0, 1, 4, 1, 2, "TERMINE", 1, "19:00", (12, 13), vainqueur=4)

# ------------------------------------------------------------------ litiges
litiges = [{
    "id": 1, "rencontreId": 3,
    "motif": "Ma manette s’est déconnectée pendant la dernière manche, je demande qu’elle soit rejouée.",
    "dateOuverture": "2026-10-17T14:31:00",
    "decision": "Manche maintenue : la déconnexion vient d’un geste de la joueuse. Victoire de Tom_R 2–1.",
    "statut": "RESOLU", "ouvertPar": 7,
}]

# ------------------------------------------------------------------ notifications
notifications = []


def notifier(uid, message, date, lue, lien=None):
    notifications.append({"id": len(notifications) + 1, "utilisateurId": uid, "message": message,
                          "dateEnvoi": date, "lue": lue, "lien": lien})


notifier(1, "Demi-finale contre Lina_ : c’est à vous, poste 2.", "2026-10-17T14:41:00", False, "/match/5")
notifier(1, "Le check-in de Open d’échecs est ouvert : confirmez votre présence avant 13h45.", "2026-10-17T12:00:00", False, "/tableau-de-bord")
notifier(1, "Score validé : Noa_K 2–1 Sami.", "2026-10-17T14:36:00", True, "/tournoi/1")
notifier(1, "Coupe du BDE commence : le tableau est en ligne.", "2026-10-17T13:52:00", True, "/tournoi/1")
notifier(1, "Vous êtes sur la liste d’attente de Smash du Pixel (n°2).", "2026-10-12T10:04:00", True, "/tournoi/4")
notifier(1, "Inscription confirmée : Open d’échecs.", "2026-10-09T18:30:00", True, "/tournoi/2")
notifier(1, "Baby-foot de rentrée est terminé. Votre résultat : Finaliste.", "2026-09-25T21:10:00", True, "/tournoi/6?onglet=resultats")
notifier(2, "Demi-finale contre Noa_K : c’est à vous, poste 2.", "2026-10-17T14:41:00", False, "/match/5")
notifier(2, "Vous êtes sur la liste d’attente de Open d’échecs (n°3).", "2026-10-14T21:00:00", True, "/tournoi/2")
notifier(3, "Score validé : Maëlys 1–2 Tom_R.", "2026-10-17T14:38:00", True, "/tournoi/1")
notifier(46, "Nouvelle inscription à Jeudi soir : Adam.", "2026-10-16T20:12:00", False, "/organiser/tournoi/3")
notifier(46, "Litige ouvert par Maëlys dans Coupe du BDE.", "2026-10-17T14:31:00", True, "/organiser/tournoi/1?onglet=litiges")
notifier(50, "Nouveau signalement : GROS CASH PRIZE 1000€ !!!.", "2026-10-16T21:10:00", False, "/admin/signalements")
notifier(50, "Nouveau signalement : Mario Kart Cup.", "2026-10-15T09:20:00", False, "/admin/signalements")

# ------------------------------------------------------------------ signalements
signalements = [
    {"id": 1, "tournoiId": 11, "auteurId": 2, "date": "2026-10-16T21:10:00", "statut": "EN_ATTENTE", "decision": None,
     "motif": "Promet 1 000 € de gain contre des frais à payer par virement en dehors du site : ça ressemble à une arnaque."},
    {"id": 2, "tournoiId": 5, "auteurId": 21, "date": "2026-10-15T09:20:00", "statut": "EN_ATTENTE", "decision": None,
     "motif": "L’adresse indiquée ne correspond pas à la bonne médiathèque."},
    {"id": 3, "tournoiId": 1, "auteurId": 9, "date": "2026-10-17T14:05:00", "statut": "TRAITE",
     "decision": "Aucune action : le tournoi respecte les règles.",
     "motif": "J’ai été retiré du tableau alors que j’avais 5 minutes de retard au check-in."},
]

for nom, contenu in [("utilisateurs", utilisateurs), ("jeux", jeux), ("tournois", tournois),
                     ("inscriptions", inscriptions), ("rencontres", rencontres), ("litiges", litiges),
                     ("notifications", notifications), ("signalements", signalements)]:
    with open(f"{DOSSIER}/{nom}.json", "w", encoding="utf-8") as f:
        json.dump(contenu, f, ensure_ascii=False, indent=2)
        f.write("\n")
    print(nom, len(contenu))
