# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Miariniaina04 |
| ETU 1 (numéro étudiant du membre 1) | 4041 |
| Membre 2 (nom, prénom) | MiahajaRavelo |
| ETU 2 (numéro étudiant du membre 2) | 4327 |
| Contexte choisi (gargote, papeterie, autre) | papeterie |
| Nom du projet | Neko Papeterie |
| Adresse du dépôt Git | https://github.com/Miariniaina04/07-12-2026_Papeterie.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [ ] Inscription, connexion et déconnexion fonctionnent (mot de passe haché) (a faire)
- [ ] Les rôles et la protection des routes fonctionnent (a faire)
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [ ] Le `README` permet de lancer le projet (a faire)
- [ ] Inscription, connexion et déconnexion fonctionnent (mot de passe haché) (a faire)
- [ ] Les rôles et la protection des routes fonctionnent (a faire)
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [ ] Le `README` permet de lancer le projet (a faire)

**Points du niveau 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Bloqué | 08-12-2026 |
| 2 | Commandes et lignes de commande | À faire | 09-12-2026 |
| 3 | Tri, recherche et filtres | À faire | 09-12-2026 |
| 4 | Formulaires complets | À faire | 09-12-2026 |
| 5 | Suppression logique et suppression définitive | À faire | 09-12-2026 |
| 6 | Tableau de bord | À faire | 09-12-2026 |
| 7 | Profil et paramètres | À faire | 09-12-2026 |
| 8 | Navigation et retours à l'utilisateur | À faire | 09-12-2026 |
| 9 | Design finalisé | À faire | … |
| 10 | Jalon final et démonstration | À faire | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | `terminer` | 08-12-2026 | 4041 |
| Liste des produits avec leur catégorie | `terminer` | 08-12-2026 | 4041 |
| Détail d'un produit | `terminer` | 08-12-2026 | 4041 |
| Création et modification d'un produit (prix, stock, catégorie) | `Bloqué`| 08-12-2026 | 4041 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | `Bloqué` | 09-12-2026 | 4327 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

…

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | `terminer` | 08-12-2026 | 4041 |
| Création d'une commande avec plusieurs lignes | `terminer` | 08-12-2026 | 4041 |
| Prix unitaire copié dans la ligne (`unit_price`) | `terminer` | 08-12-2026 | 4041 |
| Total de la commande recalculé à chaque modification des lignes | en cours | 09-12-2026 | 4041 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | en cours | 09-12-2026 | 4041 |
| Liste et détail d'une commande avec le client et les lignes | en cours | 09-12-2026 | 4041 |
| Un utilisateur ne modifie que ses propres commandes | bloque | … | … |
| Annulation d'une commande par le gestionnaire | [ ] | … | … |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

…

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

…

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | terminé | 11-12-2026 | terminer |
| Recherche textuelle avec délai de déclenchement | terminé | 11-12-2026 | terminer |
| Filtres (statut, date, catégorie) | terminé | 11-12-2026 | terminer |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | terminé | 11-12-2026 | terminer |
| Message clair quand aucun résultat ne correspond | terminé | 11-12-2026 | terminer |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

…

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** …

---

## Étape 4 : Formulaires complets

- [ ] Message d'erreur affiché près du champ concerné
- [ ] Saisie conservée après une erreur
- [ ] Protection contre le double envoi (bouton désactivé ou jeton)
- [ ] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Inscription | Nom obligatoire, maximum 150 unités UTF-16 ; adresse e-mail valide, maximum 254 unités UTF-16 et unique sans distinction de casse ; mot de passe d'au moins 8 unités UTF-16 et maximum 72 octets ; jeton CSRF valide | Erreurs par champ ; nom et e-mail conservés après erreur, mot de passe non réaffiché. |
| Connexion | Adresse e-mail obligatoire et valide, maximum 254 unités UTF-16 ; mot de passe obligatoire ; identifiants correspondant à un compte actif ; jeton CSRF valide | Erreur près de l'e-mail ou du mot de passe ; e-mail conservé après erreur. Les identifiants incorrects et comptes désactivés ont un message générique. |
| Création / modification d'un client | Nom obligatoire, maximum 150 unités UTF-16 ; type parmi `PARENT`, `ECOLE`, `ETABLISSEMENT`, `AUTRE` ; contact facultatif, maximum 120 unités UTF-16 ; jeton CSRF valide | Erreurs par champ et récapitulatif ; les valeurs saisies sont réaffichées. |
| Création / modification d'un article | Libellé obligatoire, maximum 120 unités UTF-16 et unique ; prix entier positif ou nul ; stock entier positif ou nul pour un article ; catégorie existante ; type article/pack valide et immuable après création ; jeton CSRF valide | Erreurs par champ et récapitulatif ; les valeurs saisies sont réaffichées. |
| Changement de statut d'une commande | Jeton CSRF valide ; utilisateur actif ; transition autorisée selon le statut courant | Réponse globale 403 ou 409 si la requête est invalide ou la transition interdite. |
| Confirmation de suppression d'un client ou d'un article | Confirmation explicite sur une page dédiée ; jeton CSRF valide à l'envoi ; suppression refusée si des références empêchent l'opération | Message de blocage sur la page de confirmation si des références existent ; erreur HTTP si le jeton est invalide. |

**Protection contre le double envoi :** script partagé dans `layout.twig`, avec nonce CSP ; après validation HTML, une première soumission désactive tous les boutons d'envoi du formulaire. Ils sont réactivés si la page revient depuis le cache navigateur.

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les clients et les articles
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

L'archivage conserve les commandes, ventes, mouvements de stock et historiques associés afin de préserver les données comptables et l'historique. La purge définitive, réservée à l'administrateur, est bloquée tant qu'une référence existe ; une restauration d'archive est également disponible pour corriger une erreur.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 11-12-2026 | Les deux |
| Chiffre d'affaires | [x] | 11-12-2026 | Les deux |
| Commandes en attente | [x] | 11-12-2026 | Les deux |
| Choix de la période | [x] | 11-12-2026 | Les deux |
| Graphique d'évolution adapté à la donnée | [x] | 11-12-2026 | Les deux |
| Totaux identiques à ceux des listes | [x] | 11-12-2026 | Les deux |

**Architecture MVC :** `DashboardController` valide la période et prépare les indicateurs ; `DashboardModel` exécute les agrégations SQL ; `dashboard/index.twig` affiche les cartes, filtres, liens vers la liste des commandes et graphique. La route `/dashboard` est protégée par le middleware de rôles connecté.

**Type de graphique choisi et justification :** courbe SVG du chiffre d'affaires journalier, adaptée à l'évolution chronologique, sans dépendance externe ; les jours sans vente valent zéro et un tableau détaillé rend les valeurs accessibles.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT date(v.date_vente) AS jour,
       SUM(lv.quantite * lv.prix_unitaire_ariary) AS chiffre_affaires
FROM vente v
JOIN ligne_vente lv ON lv.id_vente = v.id_vente
WHERE date(v.date_vente) BETWEEN date(:date_debut) AND date(:date_fin)
GROUP BY date(v.date_vente)
ORDER BY jour ASC;
```

Le chiffre d'affaires correspond à la valeur des articles vendus (quantité × prix unitaire au moment de la vente), comptabilisée à la date de vente. Les commandes en attente sont les commandes `EN_COURS`. Les totaux de commandes sont filtrés sur les mêmes dates que les liens vers la liste ; ce rapprochement est couvert par un test automatisé.

---

## Étape 7 : Profil et paramètres

- [ ] Modification du nom et de l'e-mail
- [ ] Changement de mot de passe avec saisie de l'ancien
- [ ] Aucun champ « rôle » accepté dans une requête de profil
- [ ] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** …

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [ ] Message de succès et d'erreur après chaque action
- [ ] Indicateur de chargement ou retour visuel après une action
- [ ] État « liste vide » avec consigne
- [ ] Aucune trace technique affichée à l'utilisateur
- [ ] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** …

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

…

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| etape 1 | gemini | table article - categorie - stock | aucun | aucun |
| etape 2 | copilot | liste article detail article | aucun | aucun |
| etape 3 | copilot | Filtres des page | aucun | aucun |


**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
