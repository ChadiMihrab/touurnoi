"""Tests de bout en bout des parcours Touurnoi (navigateur Chromium piloté par Playwright).

Chaque parcours tourne dans un contexte de navigateur neuf = une session neuve = des données neuves.
Dans un parcours, on change de compte en se déconnectant : les données restent (même session).

Prérequis : pip install playwright && playwright install chromium
Usage : php -S 127.0.0.1:8000 index.php   (dans un autre terminal)
        python3 tests/parcours.py [http://127.0.0.1:8000]
"""
import re
import sys

from playwright.sync_api import sync_playwright, expect

BASE = sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8000'
erreurs_js = []
resultats = []


def ok(nom):
    resultats.append(nom)
    print('  ✓', nom)


def nouvelle_page(navigateur, largeur=1280, hauteur=900):
    ctx = navigateur.new_context(viewport={'width': largeur, 'height': hauteur}, locale='fr-FR')
    page = ctx.new_page()
    page.on('dialog', lambda d: d.accept())               # « Confirmer ? » → oui
    page.on('pageerror', lambda e: erreurs_js.append(str(e)))
    return page


def connexion(page, email):
    page.goto(BASE + '/connexion')
    page.fill('input[name=email]', email)
    page.fill('input[name=mot_de_passe]', 'touurnoi')
    page.click('.formulaire-auth button[type=submit]')
    page.wait_for_load_state('networkidle')


def deconnexion(page):
    page.goto(BASE + '/profil')
    page.click('.rail__bas button')
    page.wait_for_load_state('networkidle')


def toast(page):
    t = page.locator('[data-toast]')
    return t.inner_text() if t.count() else ''


def saisir_score(page, match_id, moi, adversaire):
    page.goto(f'{BASE}/match/{match_id}')
    page.fill('[name=score_moi]', str(moi))
    page.fill('[name=score_adversaire]', str(adversaire))
    page.click('[data-envoyer]')
    page.wait_for_load_state('networkidle')


def confirmer(page, match_id):
    page.goto(f'{BASE}/match/{match_id}')
    page.click('text=Confirmer le score')
    page.wait_for_load_state('networkidle')


with sync_playwright() as p:
    nav = p.chromium.launch()

    # ------------------------------------------------------------------
    print('Parcours 1 : du score de la demi-finale jusqu’au vainqueur (EF07, EF08, EF09, EF14)')
    page = nouvelle_page(nav, 390, 844)
    connexion(page, 'noa@touurnoi.fr')
    expect(page.locator('.carte-match')).to_contain_text('C’est à vous · poste 2')
    ok('Noa voit sa demi-finale sur le tableau de bord')

    page.goto(BASE + '/match/5')
    expect(page.locator('[data-envoyer]')).to_be_disabled()  # 1–1 : pas de vainqueur
    page.click('[data-plus=score_moi]')
    expect(page.locator('[data-resultat]')).to_have_text(re.compile('Vainqueur : Noa_K'))
    page.click('[data-plus=score_moi]')                       # 3 impossible : reste à 2
    expect(page.locator('[name=score_moi]')).to_have_value('2')
    page.click('[data-envoyer]')
    page.wait_for_load_state('networkidle')
    expect(page.locator('h2')).to_have_text('Envoyé')
    ok('Compteurs bornés, score 2–1 envoyé')

    page.click('text=Corriger')
    page.wait_for_load_state('networkidle')
    expect(page.locator('[data-saisie-score]')).to_be_visible()
    saisir_score(page, 5, 2, 1)
    ok('« Corriger » rouvre la saisie')

    deconnexion(page)
    connexion(page, 'lina@touurnoi.fr')
    expect(page.locator('.carte-match')).to_contain_text('Score à confirmer')
    page.goto(BASE + '/notifications')
    expect(page.locator('.notification--non-lue').first).to_contain_text('Noa_K a saisi le score')
    ok('Lina est notifiée et voit « Score à confirmer »')

    confirmer(page, 5)
    expect(page.locator('h2')).to_have_text('Match terminé')
    page.goto(BASE + '/tournoi/1')
    expect(page.locator('.tableau__tour').nth(2)).to_contain_text('Noa_K')
    expect(page.locator('.tableau__tour').nth(1)).to_contain_text('En cours')  # Tom_R–Yanis lancé
    ok('Score confirmé : Noa en finale, l’autre demie démarre sur un poste libre')

    # Tom saisit, Yanis conteste, l'organisateur tranche
    deconnexion(page)
    connexion(page, 'tom@touurnoi.fr')
    saisir_score(page, 6, 2, 0)
    deconnexion(page)
    connexion(page, 'yanis@touurnoi.fr')
    page.goto(BASE + '/match/6')
    page.click('text=Ce n’est pas le bon score')
    page.fill('#motif', 'J’ai gagné la deuxième manche, c’est 1–2.')
    page.click('text=Contester : l’organisateur tranchera')
    page.wait_for_load_state('networkidle')
    expect(page.locator('h2')).to_have_text('Litige en cours')
    ok('Yanis conteste : litige ouvert')

    deconnexion(page)
    page.set_viewport_size({'width': 1280, 'height': 900})
    connexion(page, 'bde@touurnoi.fr')
    expect(page.locator('.bandeau').first).to_contain_text('Litige')
    page.goto(BASE + '/organiser/tournoi/1?onglet=litiges')
    litige = page.locator('article.litige').first
    litige.locator('[name=score1]').fill('1')
    litige.locator('[name=score2]').fill('2')
    litige.locator('[name=decision]').fill('Vidéo vérifiée : victoire de Yanis 2–1.')
    litige.locator('button:has-text("Trancher")').click()
    page.wait_for_load_state('networkidle')
    expect(page.locator('article.litige').first).to_contain_text('Résolu')
    ok('L’organisateur tranche le litige')

    # Finale : saisie par l'organisateur (correction directe)
    page.goto(BASE + '/organiser/tournoi/1?onglet=matchs')
    finale = page.locator('section[aria-label=Finale] li')
    expect(finale).to_contain_text('Noa_K')
    expect(finale).to_contain_text('Yanis')
    finale.locator('[name=score1]').fill('2')
    finale.locator('[name=score2]').fill('1')
    finale.locator('button[type=submit]').click()
    page.wait_for_load_state('networkidle')
    page.goto(BASE + '/tournoi/1?onglet=resultats')
    expect(page.locator('.podium')).to_contain_text('Noa_K')
    expect(page.locator('.encart:not(.encart--blanc)')).to_contain_text('Vainqueur')
    ok('Finale validée : tournoi terminé, podium affiché')

    deconnexion(page)
    connexion(page, 'noa@touurnoi.fr')
    page.goto(BASE + '/profil')
    expect(page.locator('.historique')).to_contain_text('Coupe du BDE')
    expect(page.locator('.historique')).to_contain_text('Vainqueur')
    ok('Historique de Noa à jour (EF10)')
    page.context.close()

    # ------------------------------------------------------------------
    print('Parcours 2 : créer, remplir et lancer un tournoi en double élimination (EF11, EF12, EF13)')
    page = nouvelle_page(nav)
    connexion(page, 'bde@touurnoi.fr')
    page.goto(BASE + '/organiser')
    page.click('.actions-creation .btn-primaire')
    page.wait_for_load_state('networkidle')
    expect(page.locator('.erreur-champ').first).to_be_visible()
    ok('Étape 1 vide : erreurs affichées sous les champs')

    page.fill('#nom', 'Rocket du jeudi')
    page.select_option('#jeu', label='Rocket League')
    page.fill('#date', '2026-11-26')
    page.fill('#heure', '18:30')
    page.fill('#lieu', 'Salle B12')
    page.fill('#ville', 'Paris')
    page.press('#ville', 'Enter')  # Entrée = « Continuer », pas « Retour »
    page.wait_for_load_state('networkidle')
    expect(page.locator('.etapes__courante')).to_contain_text('Format')
    page.check('input[value=DOUBLE_ELIMINATION]')
    page.fill('#places', '8')
    expect(page.locator('[data-apercu-tours]')).to_have_text('6')
    expect(page.locator('[data-apercu-matchs]')).to_have_text('14')
    ok('Aperçu recalculé en direct (8 places, double élimination : 6 tours, 14 matchs)')

    page.click('.actions-creation .btn-primaire')
    page.wait_for_load_state('networkidle')
    page.click('button:has-text("Créer le tournoi")')
    page.wait_for_load_state('networkidle')
    expect(page.locator('h1')).to_have_text('Rocket du jeudi')
    url_gestion = page.url
    ok('Tournoi créé et publié')

    page.click('text=+ Joueurs de démo')
    page.wait_for_load_state('networkidle')
    expect(page.locator('.tableau-donnees tbody tr')).to_have_count(8)
    page.click('button:has-text("Ouvrir le check-in")')
    page.wait_for_load_state('networkidle')
    page.click('button:has-text("Lancer le tournoi")')
    page.wait_for_load_state('networkidle')
    expect(page.locator('[data-toast]')).to_contain_text('Tournoi lancé avec 8 joueurs')
    ok('8 joueurs de démo, lancement : ' + toast(page))

    # On joue tous les matchs depuis l'espace organisateur, jusqu'à la fin
    for tour in range(20):
        page.goto(url_gestion.split('?')[0] + '?onglet=matchs')
        formulaires = page.locator('form.formulaire-ligne:has(button:has-text("Valider"))')
        if formulaires.count() == 0:
            break
        f = formulaires.first
        f.locator('[name=score1]').fill('2')
        f.locator('[name=score2]').fill('0')
        f.locator('button').click()
        page.wait_for_load_state('networkidle')
    tournoi_id = re.search(r'/tournoi/(\d+)', url_gestion).group(1)
    page.goto(f'{BASE}/tournoi/{tournoi_id}')
    expect(page.locator('.sous-titre-tableau')).to_have_count(3)
    expect(page.locator('.encart:not(.encart--blanc)')).to_contain_text('Vainqueur')
    ok(f'Double élimination jouée jusqu’au bout ({tour} matchs saisis) : vainqueur affiché')
    page.goto(f'{BASE}/tournoi/{tournoi_id}?vue=liste')
    expect(page.locator('.liste-tours')).to_contain_text('Grande finale')
    ok('Version liste du tableau')
    page.context.close()

    # ------------------------------------------------------------------
    print('Parcours 3 : poules (Mario Kart Cup, organisé par LePixel)')
    page = nouvelle_page(nav)
    connexion(page, 'pixel@touurnoi.fr')
    page.goto(BASE + '/organiser/tournoi/5')
    page.click('button:has-text("Lancer le tournoi")')
    page.wait_for_load_state('networkidle')
    page.goto(BASE + '/tournoi/5')
    nb_poules = page.locator('.poule').count()
    assert nb_poules >= 2, nb_poules
    ok(f'Tableau en {nb_poules} poules généré')
    for i in range(40):
        page.goto(BASE + '/organiser/tournoi/5?onglet=matchs')
        formulaires = page.locator('form.formulaire-ligne:has(button:has-text("Valider"))')
        if formulaires.count() == 0:
            break
        f = formulaires.first
        f.locator('[name=score1]').fill('1' if i % 2 else '0')
        f.locator('[name=score2]').fill('0' if i % 2 else '1')
        f.locator('button').click()
        page.wait_for_load_state('networkidle')
    page.goto(BASE + '/tournoi/5?onglet=resultats')
    expect(page.locator('.encart:not(.encart--blanc)')).to_contain_text(re.compile('Vainqueur|Tournoi terminé'))
    ok(f'Poules jouées ({i} matchs) : tournoi terminé')
    page.context.close()

    # ------------------------------------------------------------------
    print('Parcours 4 : compte, inscription, liste d’attente (EF03, EF04, EF05, EF06)')
    page = nouvelle_page(nav)
    page.goto(BASE + '/inscription')
    page.fill('#prenom', 'Zoé')
    page.fill('#pseudo', 'Noa_K')  # déjà pris
    page.fill('#email', 'zoe@exemple.fr')
    page.fill('#mot_de_passe', 'motdepasse')
    page.fill('#confirmation', 'motdepasse')
    page.check('input[name=conditions]')
    page.click('text=Créer mon compte')
    page.wait_for_load_state('networkidle')
    expect(page.locator('#erreur-pseudo')).to_contain_text('déjà pris')
    page.fill('#pseudo', 'Zoe_Z')
    page.fill('#mot_de_passe', 'motdepasse')
    page.fill('#confirmation', 'motdepasse')
    page.click('text=Créer mon compte')
    page.wait_for_load_state('networkidle')
    expect(page.locator('h1')).to_have_text('Salut Zoé')
    ok('Création de compte (pseudo déjà pris refusé, puis accepté)')

    page.goto(BASE + '/tournoi/3')
    page.click('.encart button:has-text("S’inscrire")')
    page.wait_for_load_state('networkidle')
    expect(page.locator('.encart:not(.encart--blanc)')).to_contain_text('Vous êtes inscrit')
    page.goto(BASE + '/tournoi/4')
    page.click('.encart button:has-text("liste d’attente")')
    page.wait_for_load_state('networkidle')
    expect(page.locator('.encart:not(.encart--blanc)')).to_contain_text('n°4')
    ok('Inscription à « Jeudi soir », liste d’attente du « Smash du Pixel » (n°4)')

    deconnexion(page)
    connexion(page, 'noa@touurnoi.fr')
    page.goto(BASE + '/tournoi/2')
    page.click('text=Confirmer ma présence')
    page.wait_for_load_state('networkidle')
    expect(page.locator('.encart:not(.encart--blanc)')).to_contain_text('Présence confirmée')
    ok('Check-in de Noa à l’Open d’échecs')
    page.goto(BASE + '/tournoi/2')
    page.click('.encart button:has-text("Se désinscrire")')
    page.wait_for_load_state('networkidle')
    page.goto(BASE + '/tournoi/2?onglet=joueurs')
    expect(page.locator('.liste-joueurs--attente li')).to_have_count(2)
    ok('Désinscription : le premier de la liste d’attente prend la place')
    page.context.close()

    # ------------------------------------------------------------------
    print('Parcours 5 : administration (EF15, EF16) et sécurité')
    page = nouvelle_page(nav)
    connexion(page, 'lina@touurnoi.fr')
    page.goto(BASE + '/tournoi/11/signaler')
    page.fill('#motif', 'Demande un virement pour s’inscrire.')
    page.click('text=Envoyer le signalement')
    page.wait_for_load_state('networkidle')
    deconnexion(page)
    connexion(page, 'admin@touurnoi.fr')
    expect(page).to_have_url(BASE + '/admin')
    page.goto(BASE + '/admin/signalements')
    expect(page.locator('h2').first).to_contain_text('À traiter (3)')
    page.locator('article.litige').first.locator('text=Masquer le tournoi').click()
    page.wait_for_load_state('networkidle')
    ok('Signalement reçu puis tournoi masqué')

    page.goto(BASE + '/admin/utilisateurs?q=lina')
    page.click('button:has-text("Suspendre")')
    page.wait_for_load_state('networkidle')
    page.goto(BASE + '/admin/jeux')
    page.fill('#nom', 'Pétanque')
    page.fill('#plateforme', 'Boulodrome')
    page.click('button:has-text("Ajouter")')
    page.wait_for_load_state('networkidle')
    expect(page.locator('table')).to_contain_text('Pétanque')
    page.locator('tr:has-text("Pétanque") button').click()
    page.wait_for_load_state('networkidle')
    expect(page.locator('table')).not_to_contain_text('Pétanque')
    ok('Compte de Lina suspendu ; jeu ajouté puis supprimé')

    deconnexion(page)
    connexion(page, 'lina@touurnoi.fr')
    expect(page.locator('.message--erreur')).to_contain_text('suspendu')
    r = page.goto(BASE + '/tournoi/11')
    assert r.status == 404, r.status
    ok('Compte suspendu refusé ; tournoi masqué invisible (404)')

    connexion(page, 'noa@touurnoi.fr')
    r = page.goto(BASE + '/admin')
    assert r.status == 403, r.status
    r = page.goto(BASE + '/organiser/tournoi/1')
    assert r.status == 403, r.status
    r = page.request.post(BASE + '/tournoi/3/inscription', form={'_csrf': 'faux'})
    assert r.status == 403 and 'Page expirée' in r.text(), r.status
    page.goto(BASE + '/tournois?jeu=<script>alert(1)</script>')
    expect(page.locator('.compteur-resultats')).to_contain_text('<script>')
    ok('Droits (403), jeton CSRF refusé et échappement HTML vérifiés')
    page.context.close()

    nav.close()

print()
print(f'{len(resultats)} vérifications réussies. Erreurs JavaScript : {erreurs_js or "aucune"}')
