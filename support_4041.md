# Projet Flight
## Etape 1
- **Nom du projet choisis :** Neko Papeterie
- **Contexte :** c'est une petite boutique de quatier melant founitures scolaires classiques articles de bureau et petits objets illustres d'inspiration retro-mignone, ou l'on suit les ventes, les Articles reguliers et les commandes quotidiennes sans se perdre dans les carnets.

## Etape 2
### Regles de travail Git (binome)
- **Branches** : `main` reste fonctionnelle
- **commit** : court avec indication de la tache actuelle
- **Fichier ignores** : 
    - neko-papeterie/vendor
    - neko-papeterie/.env
    - neko-papeterie/.env.local
    - neko-papeterie/app/config/config.php
    - neko-papeterie/.log
    - neko-papeterie/.cache
    - neko-papeterie/temp/
    - neko-papeterie/tmp/
    - neko-papeterie/log/

### Etape 3
- **installer Flight**
```bash
composer create-project flightphp/skeleton neko-papeterie/
cd neko-papeterie/
composer start
```

## Envoye les Flightphp .md  (terminer)
```bash
cd ..
git status --short
git add Flightphp-Avancement-20260712.md \
    Flightphp-Avancement-20261208.md
git commit -m "prepa 1 : flightphp .md"
git push -u origin main
```

## preparer la branch main sans feature/articles (a faire)
Depuis la racine du dépôt, vérifier que la branche active est `main` et lire
tout l'état Git. Ne pas faire `git add .`.
```bash
git status --short
git branch --show-current
```

Ajouter seulement les hunks concernant les Articles dans les fichiers partagés.
Quand `git add -p` le demande, choisir les hunks Articles et laisser les hunks
articles non indexés. Si un hunk mélange les deux fonctionnalités, utiliser
l'option `s` pour le découper. Ne pas faire ensuite `git add` de ces deux fichiers en entier.
```bash
git add -p neko-papeterie/app/config/routes.php
git add -p neko-papeterie/app/views/layout.twig
git add neko-papeterie/app/Controller/ArticleController.php \
  neko-papeterie/app/views/Articles/ \
  neko-papeterie/tests/Unit/ArticleControllerTest.php
```

Ajouter aussi, un par un, les autres fichiers non liés aux articles que l'on veut
inclure dans `main` (par exemple les scripts SQL et les fichiers d'avancement).
Ne pas ajouter `ArticleController.php`, `app/views/articles/` ni
`ArticleControllerTest.php`.
Vérifier soigneusement l'index avant de créer le commit :
```bash
git diff --cached --stat
git diff --cached
```
```bash
git commit -m "Complete non-article project updates"
git push origin main
```

## feature/articles
Après le commit de `main`, les hunks articles laissés non indexés sont toujours
dans le répertoire de travail. Créer la branche depuis ce `main` :
```bash
git switch -c feature/articles
```

Ajouter les nouveaux fichiers articles puis uniquement les hunks articles
restants dans les fichiers partagés :
```bash
git add neko-papeterie/app/Controller/ArticleController.php \
  neko-papeterie/app/views/articles/ \
  neko-papeterie/tests/Unit/ArticleControllerTest.php
git add -p neko-papeterie/app/config/routes.php
git add -p neko-papeterie/app/views/layout.twig

git diff --cached
git commit -m "Add article CRUD"
git push -u origin feature/articles
```

Pour revenir sur `main` sans les changements articles, vérifier d'abord que le
commit articles est bien créé et que l'index est vide, puis changer de branche.
Ne pas utiliser `git pull` pour cela : `git switch` suffit.
```bash
git status --short
git switch main
```

# Etape 1
> couvre le categorie & produit -> de liste, detail et crud sans gestion de stock
```bash
# prendre les modification de main
git pull origin main
```

```bash
# fusionner avec la branche main
git merge feature/articles
```

```bash
# envoye le resultat
git push origin main
```

```bash
# supprimer la branche
git branch -d feature/articles
```
```bash
git restore --staged .
git add \
  neko-papeterie/app/Controller/ArticleController.php \
  neko-papeterie/app/Model/ArticleModel.php \
  neko-papeterie/tests/Unit/ArticleControllerTest.php \
```
```bash
git status
git diff --cached --stat
```

---
# 11-12-2026
## Flightphp 2 : merge main -> feature/articles/main
```bash
git fetch origin/main
git merge origin/main
## regler les conflict et les merge

git add .
git commit -m "fusion 1 : ajout authentification"
git push origin feature/articles/stock
```

## Etape 3 : recherche, filtres et tri des listes
1. La vue envoie les critères par formulaire `GET` ; la recherche se déclenche après 350 ms et les critères restent visibles dans l’adresse.
2. Le contrôleur valide et normalise les valeurs, puis transmet les filtres et le tri demandé au modèle MVC.
3. Le modèle construit les conditions SQL avec paramètres liés et trie via une liste blanche, avant d’appliquer la pagination ; les liens conservent les critères.

## Etape 4 : Formulaire

Pour compléter l’étape 4 sans réécrire ce qui fonctionne déjà, voici les fichiers que je prévois de toucher :

| Fichiers | Modifications prévues |
|---|---|
| `AuthController.php` | Validation par champ, conservation du nom et de l’adresse e-mail en cas d’erreur, règles serveur cohérentes avec celles des formulaires. |
| `login.twig` et `register.twig` | Affichage des erreurs près des champs, contraintes HTML alignées sur la validation serveur et restitution des valeurs non sensibles. |
| `layout.twig` | Désactivation du bouton après la première soumission d’un formulaire POST, afin de limiter les doubles clics dans l’application. |
| `AuthControllerTest.php` | Nouveau fichier de tests pour l’inscription, la connexion et les erreurs de validation. |
| `ArticleControllerTest.php`, `ClientControllerTest.php` et `CommandeControllerTest.php` | Vérifier les validations existantes et la protection contre les doubles soumissions sur les formulaires concernés. |
| `Flightphp-Avancement-20261208.md` | Mettre à jour la checklist et compléter le tableau des règles de validation après vérification par les tests. |

Les formulaires Articles et Clients ont déjà des erreurs par champ, conservent leurs saisies et valident côté serveur. Je les préserverai ; la protection partagée dans `layout.twig` couvrira aussi les formulaires de suppression et de changement de statut.

## Etape 5 : 
Ask User
Completed with input: {
  "message": "Tu veux probablement passer à l’étape 5. Avant de modifier le schéma et les règles de suppression, précise le périmètre : seuls les clients et articles ont actuellement une suppression dans l’application; les commandes, utilisateurs et catégories n’ont pas le même CRUD de suppression. Et souhaites-tu que je l’implémente ou que j’audite d’abord l’existant ?",
  "requestedSchema": {
    "properties": {
      "action": {
        "type": "string",
        "title": "Action",
        "oneOf": [
          {
            "const": "implement",
            "title": "Implémenter la suppression logique"
          },
          {
            "const": "audit",
            "title": "Auditer l’existant avant décision"
          }
        ],
        "default": "implement"
      },
      "entities": {
        "type": "string",
        "title": "Entités concernées",
        "oneOf": [
          {
            "const": "clients_articles",
            "title": "Clients et articles (ceux qui ont déjà une suppression)"
          },
          {
            "const": "also_users",
            "title": "Clients, articles et utilisateurs"
          },
          {
            "const": "custom",
            "title": "Autre périmètre à préciser"
          }
        ],
        "default": "clients_articles"
      },
      "dependent_data": {
        "type": "string",
        "title": "Données liées",
        "oneOf": [
          {
            "const": "block",
            "title": "Bloquer la suppression logique si des données liées existent"
          },
          {
            "const": "preserve",
            "title": "Archiver sans supprimer physiquement les données liées"
          },
          {
            "const": "custom",
            "title": "Autre règle à préciser"
          }
        ],
        "default": "preserve"
      }
    }
  }
}

Ran terminal command: git status --short && git branch --show-current

Search for `deleted_at|function destroy|function confirmDelete|function delete\(|DELETE F...`

Read , lines 132 to 160
Completed with input: {
  "path": "/home/nomena/ITU/s5/Mr-Rojo/Technologie-frontEnd-niv2_Mobile/2026-12-07_Exo-besoin-fondamentaux-app_v2/07-12-2026_Papeterie/Flightphp-Avancement-20261208.md",
  "view_range": [
    132,
    160
  ]
}

Read , lines 180 to 310
Completed with input: {
  "path": "/home/nomena/ITU/s5/Mr-Rojo/Technologie-frontEnd-niv2_Mobile/2026-12-07_Exo-besoin-fondamentaux-app_v2/07-12-2026_Papeterie/neko-papeterie/app/Model/ArticleModel.php",
  "view_range": [
    180,
    310
  ]
}

Read 
Completed with input: {
  "path": "/home/nomena/ITU/s5/Mr-Rojo/Technologie-frontEnd-niv2_Mobile/2026-12-07_Exo-besoin-fondamentaux-app_v2/07-12-2026_Papeterie/neko-papeterie/app/Model/ClientModel.php"
}

### Audit de l’étape 5 — Clients et Articles

Les cinq critères sont **non respectés actuellement** :

| Critère | État observé |
|---|---|
| `deleted_at` dans le schéma | Absent pour les clients et les articles dans `schema.sql`. |
| Suppression normale logique | Les modèles exécutent un `DELETE` physique : `ClientModel.php` et `ArticleModel.php`. |
| Listes et recherches excluent les supprimés | Pas de filtre `deleted_at` dans les listes, recherches ni recherches par identifiant de ces modèles. |
| Suppression définitive réservée à l’admin | Les routes actuelles ne distinguent pas suppression logique et définitive. Les suppressions Client autorisent aussi le rôle Gestionnaire; les routes Article ont en plus des déclarations dupliquées hors du groupe protégé dans `routes.php`, à corriger avec prudence lors de l’implémentation. |
| Règle pour les données liées documentée | La suppression physique des articles est bloquée s’ils ont des références; celle des clients est bloquée s’ils ont des ventes. Il n’existe pas encore de politique d’archivage/restauration décrite pour des suppressions logiques. |

**Pour le périmètre choisi**, je recommande de conserver les enregistrements liés et d’archiver le client ou l’article au lieu de les effacer. Les tests existants couvrent actuellement les blocages à la suppression physique.
