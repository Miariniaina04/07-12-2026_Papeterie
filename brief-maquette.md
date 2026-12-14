# Brief de maquette dynamique — Neko Papeterie

## 1. Objectif

Concevoir une maquette interactive de l'application de gestion **Neko Papeterie**, utilisable sur ordinateur et téléphone. Elle doit montrer les parcours essentiels de gestion d'une papeterie : consulter l'activité, gérer les articles et les clients, suivre les commandes et accéder aux paramètres du compte.

La maquette représente à la fois :

- les écrans déjà présents dans l'application ;
- les écrans ou états à prévoir pour compléter les parcours et les prochaines étapes du projet.

Elle ne doit pas laisser croire qu'une fonction encore à construire est déjà disponible : les éléments « À prévoir » servent à montrer la cible fonctionnelle.

## 2. Utilisateurs et droits à représenter

| Profil | Besoin principal | Éléments visibles dans la maquette |
|---|---|---|
| Utilisateur | Consulter les informations et suivre l'activité | Tableau de bord, listes et détails accessibles selon ses droits, profil |
| Gestionnaire | Gérer les opérations quotidiennes | Création et modification des articles et clients, suivi des commandes et du stock |
| Administrateur | Administrer et effectuer les actions sensibles | Fonctions de gestion, archives et purge, journal d'audit et gestion des rôles si cette fonction est ajoutée |

Les contrôles de droits doivent être visibles dans le prototype : une action interdite est masquée ou désactivée avec une explication, et une tentative non autorisée affiche un refus explicite. La maquette ne remplace pas le contrôle des droits côté serveur.

## 3. Inventaire des pages

**Légende :** « Présent » désigne une page ou un parcours déjà représenté dans l'application ; « À compléter » désigne un parcours existant qui mérite des états ou détails supplémentaires ; « À prévoir » désigne une cible de maquette issue des besoins identifiés, qui peut nécessiter un développement.

| Priorité | Page / parcours | État | Contenu et interactions attendus |
|---|---|---|---|
| P0 | Connexion | Présent | E-mail, mot de passe, erreurs de validation, affichage/masquage facultatif du mot de passe et lien vers l'inscription. |
| P1 | Inscription | Présent | Nom, e-mail, mot de passe, erreurs de validation et confirmation de succès. |
| P1 | Tableau de bord | Présent, à compléter | Résumé de la période, commandes du jour, chiffre d'affaires, commandes en attente et graphique ; prévoir aussi alertes de stock et commandes en retard. |
| P0 | Liste des commandes | Présent | Recherche, tri, filtres, pagination, statut, date, client et total ; états « chargement », « aucun résultat » et erreur. |
| P0 | Détail d'une commande | Présent, à compléter | Client, lignes, quantités, prix unitaires, total, statut et actions permises. Prévoir l'historique chronologique des statuts. |
| P0 | Création d'une commande | À prévoir / à confirmer dans l'application | Choisir un client, ajouter plusieurs articles, régler les quantités, voir le total se recalculer et confirmer avant envoi. |
| P1 | Liste des articles | Présent | Recherche, catégorie, tri et pagination ; afficher prix et stock disponible ; prévoir une alerte textuelle de stock bas. |
| P1 | Détail d'un article | Présent, à compléter | Libellé, catégorie, prix, type article/pack, stock et actions selon le rôle ; prévoir l'accès à l'historique des mouvements de stock. |
| P1 | Création / modification d'un article | Présent | Libellé, catégorie, prix et données de stock selon le type ; erreurs par champ et confirmation de sauvegarde. |
| P1 | Ajustement de stock | À compléter | Article concerné, quantité ajoutée ou retirée, motif, stock avant/après et confirmation ; prévenir clairement si l'action est refusée. |
| P1 | Liste des clients | Présent | Recherche, tri, pagination, type de client, contact et état vide. |
| P1 | Détail d'un client | Présent | Coordonnées, commandes ou historique associé si disponible, et actions selon le rôle. |
| P1 | Création / modification d'un client | Présent | Nom, type, contact, erreurs par champ, saisie conservée en cas d'erreur et confirmation. |
| P1 | Confirmation d'archivage | Présent | Nom de l'élément concerné, explication que les références sont conservées et confirmation explicite. |
| P1 | Archives clients et articles | Présent, administrateur | Éléments archivés, date, nombre de références ; actions Restaurer et demander la purge. |
| P1 | Confirmation de purge | Présent, administrateur | Avertissement irréversible ; expliquer le blocage si des données liées empêchent la purge. |
| P1 | Profil | Présent | Consulter et modifier le nom ou l'e-mail, changer le mot de passe avec l'ancien mot de passe ; ne jamais proposer de modifier son rôle ici. |
| P2 | Mot de passe oublié / réinitialisation | À prévoir | Demande par e-mail, confirmation générique, saisie d'un nouveau mot de passe et états de lien expiré ou déjà utilisé. |
| P2 | Vérification de l'adresse e-mail | À prévoir | Confirmation d'envoi, résultat de vérification, lien expiré et possibilité de renvoi. |
| P2 | Journal d'audit | À prévoir, administrateur | Liste paginée des actions sensibles, filtres par action, utilisateur et date ; aucune donnée secrète affichée. |
| P2 | Préférences | À prévoir | Langue et notifications, état enregistré et rappel que les préférences suivent le compte. |
| P2 | Erreurs et perte de connexion | À prévoir comme états transversaux | Message compréhensible, données saisies conservées quand c'est sûr, bouton Réessayer et prévention d'un double envoi. |

### Ordre recommandé pour construire le prototype

1. **P0 — Parcours de commande :** connexion → tableau de bord → liste → détail → création d'une commande.
2. **P1 — Gestion quotidienne :** articles, stock, clients, formulaires, archivage et profil.
3. **P2 — Confort et sécurité :** réinitialisation, vérification d'e-mail, journal, préférences et erreurs réseau.

## 4. Navigation et structure

### Ordinateur

- Utiliser une navigation persistante, de préférence latérale, avec les entrées : Tableau de bord, Commandes, Articles, Clients.
- Placer le profil et la déconnexion dans une zone utilisateur toujours identifiable.
- Rendre les Archives et le Journal visibles uniquement dans la variante administrateur.
- Ajouter un fil d'Ariane sur les pages de détail, de formulaire et de confirmation.
- Garder les filtres et la recherche proches du tableau concerné.

### Téléphone

- Remplacer la navigation latérale par un menu compact ou une navigation inférieure avec les sections principales.
- Limiter la navigation inférieure à quatre entrées prioritaires ; placer les autres liens dans le menu.
- Présenter les lignes de tableau sous forme de cartes ou de lignes condensées lisibles, sans défilement horizontal obligatoire.
- Garder les actions principales accessibles au pouce ; placer les actions secondaires dans un menu.
- Utiliser des formulaires à une colonne, des champs assez grands et des libellés toujours visibles.
- Afficher les filtres dans un panneau repliable ; conserver un résumé des filtres actifs et une action « Effacer ».
- Faire occuper toute la largeur disponible aux dialogues de confirmation, avec une action principale clairement distinguée.

## 5. Comportement de la maquette dynamique

Les liens et boutons principaux doivent mener à un écran ou déclencher un état cohérent. Le prototype devrait au minimum permettre de :

- naviguer entre le tableau de bord, les listes et les détails ;
- ouvrir une fiche depuis une liste et revenir à la liste sans perdre les critères ;
- saisir une recherche, choisir un filtre et observer la liste correspondante ;
- trier les commandes et conserver les critères dans l'adresse ou l'état simulé ;
- remplir un formulaire, voir une erreur près du champ, corriger puis afficher un succès ;
- ajouter plusieurs lignes à une commande et voir le total changer ;
- simuler un changement de statut autorisé et afficher son historique ;
- afficher différemment les actions disponibles selon le rôle simulé ;
- archiver, restaurer et simuler le blocage d'une purge par des références ;
- afficher les états chargement, liste vide, erreur réseau et confirmation.

Les actions irréversibles ne doivent pas être déclenchées par un simple clic : prévoir une confirmation distincte et un retour de résultat. Les erreurs doivent être présentées en texte, jamais seulement par une couleur.

## 6. Direction visuelle proposée

- **Personnalité :** papeterie de quartier accueillante, soignée et légèrement rétro-mignonne, en cohérence avec la description du projet.
- **Équilibre :** interface de gestion d'abord lisible et pratique ; réserver les illustrations décoratives aux espaces qui ne gênent pas les tâches quotidiennes.
- **Couleurs :** palette claire et douce avec une couleur principale, une couleur d'accent et des couleurs d'état accompagnées de libellés ou d'icônes. Les couleurs exactes restent à valider par le binôme.
- **Typographie :** police simple et très lisible pour les données, avec une éventuelle police de titre plus expressive mais sobre.
- **Composants communs :** boutons (principal, secondaire, danger), champs, badges de statut, cartes d'indicateurs, tableaux/listes, pagination, alertes et dialogues.
- **Données :** montrer des exemples plausibles en ariary, dates et noms de clients ; utiliser des données fictives dans les maquettes.

## 7. Accessibilité et qualité d'affichage

- Contraste suffisant pour le texte, les contrôles et les états de statut.
- Libellés associés aux champs ; erreurs reliées au champ concerné.
- Navigation clavier et focus visibles sur les éléments interactifs.
- Zones tactiles confortables sur mobile et icônes accompagnées d'un libellé lorsque leur sens n'est pas évident.
- Graphique accompagné d'une valeur textuelle ou d'un tableau de données.
- Tester au minimum les formats téléphone étroit, tablette et ordinateur ; éviter que les actions ou totaux soient coupés.

## 8. Livrables de maquette souhaités

- Écrans ordinateur et téléphone pour les parcours P0 et P1.
- Variantes de rôle pour Utilisateur, Gestionnaire et Administrateur.
- États d'erreur, de succès, de chargement, de liste vide et de confirmation.
- Prototype cliquable reliant les écrans principaux.
- Une page de composants / mini-charte indiquant couleurs, typographies, espacements, boutons, champs, statuts et alertes.
- Vérification par le binôme sur téléphone et ordinateur, puis corrections avant intégration au dépôt.

## 9. Parcours de démonstration cible

1. Se connecter comme gestionnaire et consulter le tableau de bord.
2. Rechercher un article, ouvrir sa fiche et vérifier le stock.
3. Retrouver ou créer un client.
4. Créer une commande avec plusieurs articles, vérifier son total et la confirmer.
5. Ouvrir le détail de la commande et changer son statut si le rôle le permet.
6. Se connecter comme administrateur, ouvrir les archives et restaurer un élément.
7. Consulter les états d'erreur et la version mobile du même parcours.

## 10. Références de cadrage

- `Flightphp-Avancement-20261208.md` : fonctionnalités de niveau 2, état des étapes et design final attendu.
- `support_4041.md` : contexte métier de Neko Papeterie et notes de réalisation.
- `Avancement_binome_niveau3_partie1.md` : besoins futurs de sécurité et de traçabilité.
- `Avancement_binome_niveau3_partie2.md` : besoins futurs de corbeille, alertes, préférences et perte de connexion.
- `neko-papeterie/app/config/routes.php` et `neko-papeterie/app/views/` : parcours et écrans déjà présents dans l'application.
