# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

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

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme |À faire | 07-12-2026 |
| 2 | Environnement installé | Terminé | 07-12-2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07-12-2026 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 07-12-2026 |
| 5 | Modèle de données et base SQLite | Terminé | 07-12-2026 |
| 6 | Première entité de bout en bout (clients) | Terminé | 07-12-2026 |
| 7 | Authentification et rôles | En cours | 07-12-2026 |
| 8 | Maquettes et retours visuels | À faire | 07-12-2026 |
| 9 | Jalon de fin de séance | À faire | 07-12-2026 |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [ ] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** 4041

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.2.4)
- [x] Composer installé (version : 2.9.7)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [ ] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : ~~minimal~~ / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**
> si le navigateur envoie une requete tel que `/hello` (public/index). 
> Il va d'abord voir le route.php qui va indiquer pour quel controller/function il faut utiliser.
> Puis cet controller/function execture la demande correspond a cette requete.

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter le catalogue public (articles, packs, listes scolaires) | oui | oui | oui | oui |
| Créer ou modifier des articles, catégories, packs ou listes | non | non | oui | oui |
| Saisir une vente / commande et enregistrer un paiement | non | oui | oui | non / supervision |
| Valider / suivre l'activité, les ventes et les soldes (reste à payer) | non | limitee | oui | lecture (audit) |
|Créer, modifier ou désactiver des comptes et gérer les rôles| non | non | non | oui|

**Pistes de recherche traitées :**

| Piste | Question | Réponse en 3 à 5 lignes | Source consultée |
|:---|:---|:---|:---:|
| Authentification | Comment stocker un mot de passe en sécurité ? | Consiste a socker les mdp dans les bd qui n'est pas chiffres (texte brut) , mdp haches (fonction de hachages : algorithmes de cryptographique speciaux qui brouilles les donnes et les transforment de facons previsible mais irrevesible en une chaine de bits d'une longueur deinie)| kaspersky.fr |
| Authentification | difference entre session et jetons | se deplace la confiance vers le serveur et le jeton la deplace vers le client : Session offre un controle immediat (Toute le donnees lie a un utilisateurs) tandis que le jeton offre une itesse et une independance (verification de la signature)| jream.com |
| Autorisation | Authentification et autorisation : quelle différence ? | Auth : Veritication d'identite et Autorisation : Attribution, de permision/droits| kaspersky.fr |
|Autorisation | Où vérifier les droits ?| cote serveur ou API ou le serveur web| Mr Rojo |
 Navigation | Que désigne une route ? | il designe pour nous montrer la voie ou on se situe |Google.com (Mode AI)|
| Navigation | Comment traiter une adresse inexistante ? | La page nous dit 404 ou que la page est inexisant et suggerer des pages existantes | Mr Rojo |
| Liste | Pagination côté client ou côté serveur ? | cote serveur | |
| Liste | Comment trier et filtrer sans tout charger ? | faire appelle aux ajax et numeroter le filtrage | Mr Rojo |
| Details | En quoi consiste le problème N+1 ? | il execute une requete principale suivie de plusieurs requete pour charger ses elements associes|Google.com (Mode AI)|
| Details |  Comment réagir à un identifiant inexistant ? | Code d'erreur 404 et stoper l'execution | Google(Mode AI)|
| Formulaire | Où valider les données ? | Cote Serveur | developer.mozilla.org |
| Formulaire | Comment éviter le double envoi ? | avoir une message unique et une cle unique | Mr Rojo |
| Suppression | Suppression logique ou définitive ? | Suppression Logique pour ne pas perdre les anciens activites | Mr Rojo |
| Suppression | Que devient une donnée liée ? | Les donnes liees reste car j'utilise la suppression Logique | Mr Rojo |
| Tableau de bord | Quels indicateurs pour ce métier ? | La Connexion , Chargement et les erreurs | Google (Mode AI) |
| Tableau de bord | Quel graphique pour quelle donnée ? | Barres radiales a metrique superposees | luzmo.com |
| Profil et paramètres | Quelles modifications demandent une vérification supplémentaire ? | Le mdp et le doublement d'une compte | kaspersky.fr et Google(Mode AI)| 
| Retour utilisateur | Quels états prévoir pour chaque écran ? | Par defaut , Vide , Chargement , Erreur | Google (Mode AI) |
| Retour utilisateur | Comment présenter une erreur sans détail technique ? | Donner un message precise pour expiquer les erreur et assurer l'utilisateur | Google (Mode AI) |  

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Le schéma SQLite de `Base/schema.sql` reprend les articles, catégories, packs, historique des prix, clients, vendeurs, caisses, ventes, paiements et listes scolaires définis dans les scripts `Base/2026-12-07_05_structure-complet.sql` et `Base/2026-12-07_06_donnees-test-complet.sql`. Il inclut aussi les rôles, utilisateurs et commandes de `Base/2026-12-07_04_structure-user-role.sql`. Les clés étrangères et contraintes de validation sont définies dans le schéma; les lignes de vente et de commande sont supprimées en cascade avec leur parent. Le diagramme est dans `neko-papeterie/modele-donnees.mmd`, les données de démonstration dans `Base/seed.sql` et la base créée dans `neko-papeterie/database.sqlite`.

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | Terminer | 07-12-2026 | les deux |
| Pagination | Terminer | 07-12-2026 | les deux |
| Détail | Terminer | 07-12-2026 |  |
| Page 404 pour un identifiant inexistant | Terminer | 07-12-2026 | les deux |
| Formulaire de création avec validation côté serveur | [client ] | 07-12-2026 | les deux |
| Modification | Terminer | 07-12-2026 | les deux |
| Suppression avec confirmation | Terminer | 07-12-2026 | les deux |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**
architecture MVC - 
…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | Terminer | 09-12-2026 | 4327 |
| Connexion avec mot de passe haché | terminer | 09-12-2026 | 4327 |
| Déconnexion | en cours | en cours | 4327 |
| Protection des pages selon le rôle | a fairer | 09-12-2026| 4327 |
| Contrôle des droits sur chaque route | a fairer | 09-12-2026 | 4327 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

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
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
