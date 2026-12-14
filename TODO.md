# Preparation
- [ ] Decider du context
- [x] Creer 1er structure de la base de donnee simple (script)
- [x] Creer 1er donnee test pour ce structure de DB (script)
- [x] Ajout de table role, utilisateur, commande (script)
- [x] Ajout de table DB complet + donnee test + reintialisation c

- [x] ecrire gitignore (4041)
- [ ] 
# 08-12-2026
## preparer le git
> remettre la branche sur les modification devrais etre sur tout le crud etap6 de client.
> separer le crud et etape 6 de l'article

- [x] envoye les fichier utile flightphp
- [x] envoye les modification pour client
- [x] separer et envoye features/articles sur 1 autre branche
- [x] revenir sur la branche principale

## reperage
- [x] voir les choses a modifier dans le schemas
- [x] modifier le schema si necessaire selon la demande du sujet (pas besoin de modifier: liste, detail, crud)
- [x] merger les 2 branch
- [ ] ajout de modele 
  - [ ] client
  - [ ] article
- [ ] faire la gestion des stock pour article
  - [x] base
  - [ ] route
  - [ ] constroller
  - [ ] page

---

Je regarde la structure de votre projet pour adapter le topo.

# Topo : intégrer le design Neko dans le projet

## Ce que j'ai constaté

- Le projet est en **Flight PHP + Twig**. Les vues sont dans `app/views/`, avec un seul `layout.twig` partagé par toutes les pages.
- `public/` ne contient que `index.php`. Il n'y a **aucun dossier `assets/`** (CSS, JS, images). Le style actuel est donc probablement écrit dans `layout.twig`, à vérifier.
- Les captures montrent que la structure existe déjà : sidebar sombre, cartes, badges, tableaux. Il s'agit surtout de **normaliser** le design avec votre palette, pas de tout refaire.
- Quelques défauts visibles à corriger :
  - titres presque illisibles (contraste trop faible) ;
  - titres en double (« Mon profil » deux fois, « Commandes » puis « Toutes les commandes ») ;
  - placeholders trop pâles ;
  - barre du haut en noir pur, hors palette ;
  - sélecteur « Gestionnaire » qui semble être un faux sélecteur de démo.

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Fichiers concernés |
|---|---|---|---|
| 0 | État des lieux (lire `layout.twig` et les vues) | en cours | `app/views/layout.twig` |
| 1 | Charte : variables CSS, typographie, espacements | en cours | `public/assets/css/neko.css` (nouveau) |
| 2 | Layout : sidebar, barre du haut, fil d'Ariane, mobile | À faire | `layout.twig` |
| 3 | Composants réutilisables | À faire | `app/views/partials/` (nouveau) |
| 4 | Pages P0 : connexion, tableau de bord, commandes | À faire | `auth/`, `dashboard/`, `commandes/` |
| 5 | Pages P1 : articles, clients, formulaires, archives, profil | À faire | `articles/`, `clients/`, `archived/`, `profil/` |
| 6 | États (vide, erreur, chargement) et pages « À prévoir » | À faire | partials + nouvelles vues |
| 7 | Accessibilité, responsive et tests | À faire | `tests/`, `README.md` |

---

## Étape 0 : État des lieux

- [x] Lire `layout.twig` : où est le CSS actuel, comment le menu est construit
> css dans le fichier `layout.twig` -> a separer
- [x] Repérer comment le **rôle** arrive dans les vues (session, `RoleMiddleware`)
> affichage selon la distribution des role? (ce que je comprend) [a verifier]
- [x] Lister les styles dupliqués d'une vue à l'autre
> uniquement dans `layout.twig` les autres vue n'ont pas de css.

## Étape 1 : Charte (palette en variables CSS)

| Couleur | Rôle proposé |
|---|---|
| `#0f1b19` | Sidebar, barre du haut, texte principal |
| `#4b3022` | Titres, texte fort, survol des boutons |
| `#ac6641` | Couleur principale : boutons, liens, barres actives |
| `#d0ae9a` | Accent doux : bordures, barres secondaires, fonds de badges |
| `#ffffff` | Cartes, champs |

- [x] Creer le fichier `neko.css` vide
- [x] Créer `neko.css` avec ces variables (`--neko-bg`, `--neko-primary`…)
- [x] Définir la typographie (une police lisible pour les données, une police de titre sobre)
- [x] Définir espacements, rayons, ombres
- [ ] Valider les couleurs dérivées et le choix du bouton (binôme)
- 
**Choix à valider :**

- La palette n'a **pas de fond de page ni de couleurs d'état** (succès, erreur, avertissement). Il faut en dériver, par exemple un beige très clair pour le fond et un vert et un rouge sobres. Les états auront toujours un **libellé ou une icône**, jamais la couleur seule (exigence du brief).
- Le moodboard sert d'inspiration pour la **structure** (cartes, graphiques, sidebar), pas pour ses couleurs.

## Étape 2 : Layout

- [x] Charger `neko.css` depuis `layout.twig`
- [x] Sidebar : Tableau de bord, Commandes, Articles, Clients ; Archives visibles uniquement pour l'administrateur (Journal : à l'étape 6)
- [x] Barre du haut : fil d'Ariane, date, zone utilisateur avec profil et déconnexion
- [ ] Remplacer le faux sélecteur « Gestionnaire » par le rôle réel (écrit, mais dépend des globals `current_role` / `current_user_name`)
- [x] Version téléphone : navigation basse à 4 entrées, menu dans l'avatar
- [ ] Test sur téléphone, tablette et ordinateur (binôme)

## Étape 3 : Composants réutilisables

| Composant | Fait |
|---|---|
| Boutons (principal, secondaire, danger) | [x] |
| Champs de formulaire avec libellé et erreur sous le champ | [x] |
| Badges de statut (avec texte) | [x] |
| Cartes d'indicateurs (KPI) | [x] |
| Tableau qui devient cartes sur téléphone | [x] |
| Pagination | [x] |
| Alertes (succès, erreur, info) | [x] |
| Dialogue de confirmation | [x] |
- [ ] Vérifier les statuts réels et le seuil de stock (point 1 et 2)
- [ ] Page de charte : décider si on ajoute une route `/charte` (réservée au développement)

Chaque composant sera un petit fichier Twig appelé par les pages (`{% include %}` ou macros), pour ne pas recopier le HTML partout.

## Étape 4 : Pages P0

- [ ] Connexion : champs, erreurs, afficher/masquer le mot de passe
- [ ] Tableau de bord : KPI, graphique **avec valeurs en texte**, alertes de stock
- [ ] Liste des commandes : recherche, filtres, tri, pagination
- [ ] Détail d'une commande : lignes, total, statut
- [ ] Création d'une commande : à confirmer s'il faut la construire côté code ou seulement la maquetter

## Étape 5 : Pages P1

- [ ] Articles : liste, détail, formulaire, alerte textuelle de stock bas
- [ ] Clients : liste, détail, formulaire
- [ ] Archivage et purge : confirmations distinctes, réservées à l'administrateur
- [ ] Profil : doublon de titre à supprimer, rôle non modifiable

## Étape 6 : États et pages « À prévoir »

- [ ] Liste vide, aucun résultat, erreur et bouton Réessayer
- [ ] Pages du niveau 3 (mot de passe oublié, vérification e-mail, journal, préférences) : on prépare **seulement le design**, sans les marquer comme disponibles tant qu'elles ne sont pas codées

## Étape 7 : Qualité

- [ ] Contraste vérifié (titres, placeholders, badges)
- [ ] Navigation au clavier, focus visible
- [ ] Test sur téléphone, tablette et ordinateur
- [ ] Les tests PHPUnit existants passent toujours
- [ ] `README.md` : section « Charte graphique »

---

## Ordre proposé

**0 → 1 → 2 → 3** d'abord, parce que tout le reste en dépend. Ensuite **4 → 5** page par page, puis **6 → 7**.

Si ça vous convient, je démarre par les étapes 0 et 1 : j'ai besoin que vous me donniez le contenu de `layout.twig` (ou que vous l'uploadiez) pour voir où se trouve le CSS actuel.