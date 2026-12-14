# Flightphp 1
### Gestion git
```bash
# creer un branche pour stock
git switch -c feature/articles/stock
```

### Stock - 08-12-2026:13:41
- [mouvement_stock](./Base/2026-12-08_08_mvt_stock.sql)
  - creation du table mouvement_stock
  - view v_stock_actuel

- [donnee test mouvement_stock](./Base/2026-12-08_09_donnee-test_mvt-stock.sql)

### document ajouter / modifier
* **Base - script**
- [table mouvement_stock & vue & trigger](./Base/2026-12-08_08_mvt_stock.sql)
- [donnee test mouvement de stock](./Base/2026-12-08_09_donnee-test_mvt-stock.sql)
- [schemas](./Base/schema.sql)
- [seed](./Base/seed.sql)
-[migration stock](neko-papeterie/migrations/20261208110000_stock_management.sql)

* **Controller**
- [ArticleController.php](./neko-papeterie/app/Controller/ArticleController.php)
- [ArticleControllerTest.php](./neko-papeterie/tests/Unit/ArticleControllerTest.php)

* **View**
- [index.twig](./neko-papeterie/app/views/articles/index.twig)
- [show.twig](./neko-papeterie/app/views/articles/show.twig)
- [form.twig](./neko-papeterie/app/views/articles/form.twig)

## Filtre - Flightphp 2 : 11-12-2026
* **Controller**
* [ClientController.php](./neko-papeterie/app/Controller/ClientController.php)
* [ClientControllerTest.php](./neko-papeterie/tests/Unit/ClientControllerTest.php)
* [ArticleController.php](./neko-papeterie/app/Controller/ArticleController.php)
* [ArticleControllerTest.php](./neko-papeterie/tests/Unit/ArticleControllerTest.php)
* [CommandeControllerTest.php](./neko-papeterie/app/Controller/CommandeController.php)
* [CommandeController.php](./neko-papeterie/tests/Unit/CommandeControllerTest.php)

* **Model**
* [ArticleModel.php](./neko-papeterie/app/Model/ArticleModel.php)
* [ClientModel.php](./neko-papeterie/app/Model/ClientModel.php)
* [CommandeModel.php](./neko-papeterie/app/Model/CommandeModel.php)

* **Views**
* [index.twig](./neko-papeterie/app/views/clients/index.twig)
* [index.twing](./neko-papeterie/app/views/commandes/index.twig)
* [index.twing](./neko-papeterie/app/views/articles/index.twig)

## Tableau de bord - Flightphp 2 : 11-12-2026
* **MVC** : 
- [DashboardController.php](./neko-papeterie/app/Controller/DashboardController.php),
- [DashboardModel.php](./neko-papeterie/app/Model/DashboardModel.php),
- [dashboard/index.twig](./neko-papeterie/app/views/dashboard/index.twig)

* **Route protégée et lien de navigation** : 
- [routes.php](./neko-papeterie/app/config/routes.php), 
- [layout.twig](./neko-papeterie/app/views/layout.twig)

* **Suivi de l’étape 6** : 
- Flightphp-Avancement-20261208.md