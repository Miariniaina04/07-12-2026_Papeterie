<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ArticleController;
use App\Model\ArticleModel;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class ArticleControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var Session */
    private $session;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/papeterie_articles_' . uniqid('', true) . '.sqlite';
        $db = $this->createDb();
        $db->exec('CREATE TABLE categorie (id_categorie INTEGER PRIMARY KEY, libelle TEXT NOT NULL)');
        $db->exec(
            'CREATE TABLE article (
                id_article INTEGER PRIMARY KEY,
                libelle TEXT NOT NULL UNIQUE,
                prix_ariary INTEGER NOT NULL CHECK (prix_ariary >= 0),
                est_pack INTEGER NOT NULL DEFAULT 0 CHECK (est_pack IN (0, 1)),
                id_categorie INTEGER NOT NULL REFERENCES categorie(id_categorie),
                deleted_at TEXT
            )'
        );
        $db->exec('CREATE TABLE historique_prix_article (id_article INTEGER REFERENCES article(id_article))');
        $db->exec(
            'CREATE TABLE composition_pack (
                id_pack INTEGER REFERENCES article(id_article),
                id_article_composant INTEGER REFERENCES article(id_article),
                quantite INTEGER NOT NULL DEFAULT 1
            )'
        );
        $db->exec('CREATE TABLE ligne_vente (id_article INTEGER REFERENCES article(id_article))');
        $db->exec('CREATE TABLE liste_fourniture (id_article INTEGER REFERENCES article(id_article))');
        $db->exec('CREATE TABLE ligne_commande (id_article INTEGER REFERENCES article(id_article))');
        $db->exec('CREATE TABLE vente (id_vente INTEGER PRIMARY KEY)');
        $db->exec(
            "CREATE TABLE mouvement_stock (
                id_mouvement INTEGER PRIMARY KEY,
                id_article INTEGER NOT NULL REFERENCES article(id_article),
                type_mouvement TEXT NOT NULL CHECK (type_mouvement IN ('ENTREE', 'SORTIE_VENTE', 'AJUSTEMENT', 'RETOUR')),
                quantite INTEGER NOT NULL CHECK (
                    quantite <> 0
                    AND (type_mouvement <> 'ENTREE' OR quantite > 0)
                    AND (type_mouvement <> 'SORTIE_VENTE' OR quantite < 0)
                    AND (type_mouvement <> 'RETOUR' OR quantite > 0)
                ),
                date_mouvement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                id_vente INTEGER REFERENCES vente(id_vente) ON DELETE SET NULL,
                id_utilisateur INTEGER,
                commentaire TEXT
            )"
        );
        $db->exec(
            'CREATE VIEW v_stock_actuel AS
             WITH stock_simple AS (
                 SELECT id_article, SUM(quantite) AS quantite_disponible
                 FROM mouvement_stock GROUP BY id_article
             )
             SELECT a.id_article, a.libelle, a.est_pack,
                    COALESCE(s.quantite_disponible, 0) AS quantite_disponible
             FROM article a LEFT JOIN stock_simple s ON s.id_article = a.id_article
             WHERE a.est_pack = 0
             UNION ALL
             SELECT p.id_article, p.libelle, p.est_pack,
                    CASE WHEN COUNT(cp.id_article_composant) = 0 THEN 0
                         ELSE COALESCE(MIN(COALESCE(s.quantite_disponible, 0) / cp.quantite), 0)
                    END AS quantite_disponible
             FROM article p
             LEFT JOIN composition_pack cp ON cp.id_pack = p.id_article
             LEFT JOIN stock_simple s ON s.id_article = cp.id_article_composant
             WHERE p.est_pack = 1
             GROUP BY p.id_article, p.libelle, p.est_pack'
        );
        $db->runQuery('INSERT INTO categorie (id_categorie, libelle) VALUES (?, ?)', [1, 'Cahiers']);

        for ($id = 1; $id <= 12; $id++) {
            $db->runQuery(
                'INSERT INTO article (id_article, libelle, prix_ariary, est_pack, id_categorie)
                 VALUES (?, ?, ?, ?, ?)',
                [$id, sprintf('Article %02d', $id), 1000 + $id, 0, 1]
            );
        }

        $this->session = new Session(['test_mode' => true]);
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testIndexPaginatesArticles(): void
    {
        $request = new Request();
        $request->query = new Collection(['page' => '2']);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'articles/index',
                $this->callback(static function (array $data): bool {
                    return $data['currentPage'] === 2
                        && $data['totalArticles'] === 12
                        && count($data['articles']) === 2
                        && $data['firstItem'] === 11
                        && $data['lastItem'] === 12;
                })
            );

        (new ArticleController($app, new ArticleModel($this->createDb()), $this->session))->index();
    }

    public function testIndexFiltersSearchAndCategoryAndUsesSafeSort(): void
    {
        $db = $this->createDb();
        $db->runQuery('INSERT INTO categorie (id_categorie, libelle) VALUES (?, ?)', [2, 'Stylos']);
        $db->runQuery('UPDATE article SET id_categorie = ? WHERE id_article = ?', [2, 12]);
        $request = new Request();
        $request->query = new Collection([
            'q' => 'Article 1',
            'categorie' => '2',
            'sort' => 'prix',
            'direction' => 'DESC',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'articles/index',
                $this->callback(static function (array $data): bool {
                    return $data['totalArticles'] === 1
                        && (int) $data['articles'][0]['id_article'] === 12
                        && $data['filters'] === ['q' => 'Article 1', 'categorie' => '2']
                        && $data['sort'] === 'prix'
                        && $data['direction'] === 'DESC'
                        && strpos($data['paginationQuery'], 'categorie=2') !== false;
                })
            );

        (new ArticleController($app, new ArticleModel($db), $this->session))->index();
    }

    public function testIndexSortsAllArticlesBeforePaginating(): void
    {
        $request = new Request();
        $request->query = new Collection([
            'page' => '2',
            'sort' => 'prix',
            'direction' => 'DESC',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'articles/index',
                $this->callback(static function (array $data): bool {
                    return $data['totalArticles'] === 12
                        && array_map('intval', array_column($data['articles'], 'id_article')) === [2, 1]
                        && $data['firstItem'] === 11
                        && $data['lastItem'] === 12;
                })
            );

        (new ArticleController($app, new ArticleModel($this->createDb()), $this->session))->index();
    }

    public function testShowRendersArticleAndMissingArticleReturns404(): void
    {
        $app = $this->createApp(new Request());
        $app->expects($this->once())
            ->method('render')
            ->with(
                'articles/show',
                $this->callback(static function (array $data): bool {
                    return (int) $data['article']['id_article'] === 1
                        && $data['article']['categorie'] === 'Cahiers';
                })
            );
        (new ArticleController($app, new ArticleModel($this->createDb()), $this->session))->show(1);

        $missingApp = $this->createApp(new Request());
        $missingApp->expects($this->once())->method('halt')->with(404, 'Article introuvable.');
        (new ArticleController($missingApp, new ArticleModel($this->createDb()), $this->session))->show(999);
    }

    public function testCreateRendersFormWithCategoriesAndCsrfToken(): void
    {
        $app = $this->createApp(new Request());
        $app->expects($this->once())
            ->method('render')
            ->with(
                'articles/form',
                $this->callback(function (array $data): bool {
                    return $data['title'] === 'Nouvel article'
                        && $data['csrfToken'] === $this->session->get('article_csrf_token')
                        && count($data['categories']) === 1;
                })
            );

        (new ArticleController($app, new ArticleModel($this->createDb()), $this->session))->create();
    }

    public function testStoreRejectsInvalidFields(): void
    {
        $this->session->set('article_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'valid-token',
            'libelle' => '  ',
            'prix_ariary' => '-1',
            'est_pack' => 'false',
            'id_categorie' => '999',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'articles/form',
                $this->callback(static function (array $data): bool {
                    return isset(
                        $data['errors']['libelle'],
                        $data['errors']['prix_ariary'],
                        $data['errors']['est_pack'],
                        $data['errors']['id_categorie']
                    );
                })
            );

        (new ArticleController($app, new ArticleModel($this->createDb()), $this->session))->store();
        $this->assertSame(12, $this->articleCount());
    }

    public function testStoreRejectsDuplicateLabelAndInvalidCsrf(): void
    {
        $this->session->set('article_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'valid-token',
            'libelle' => 'Article 01',
            'prix_ariary' => '100',
            'est_pack' => '0',
            'id_categorie' => '1',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'articles/form',
                $this->callback(static function (array $data): bool {
                    return isset($data['errors']['libelle']);
                })
            );
        (new ArticleController($app, new ArticleModel($this->createDb()), $this->session))->store();

        $badTokenRequest = new Request();
        $badTokenRequest->data = new Collection(['_csrf' => 'incorrect']);
        $badTokenApp = $this->createApp($badTokenRequest);
        $badTokenApp->expects($this->once())
            ->method('halt')
            ->with(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
        (new ArticleController($badTokenApp, new ArticleModel($this->createDb()), $this->session))->store();
        $this->assertSame(12, $this->articleCount());
    }

    public function testStoreCreatesArticleAndRedirectsToDetails(): void
    {
        $this->session->set('article_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'valid-token',
            'libelle' => 'Nouveau cahier',
            'prix_ariary' => '2500',
            'stock' => '25',
            'est_pack' => '0',
            'id_categorie' => '1',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/articles/13');

        (new ArticleController($app, new ArticleModel($this->createDb()), $this->session))->store();
        $article = $this->createDb()
            ->runQuery('SELECT libelle, prix_ariary, est_pack FROM article WHERE id_article = 13')
            ->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame('Nouveau cahier', $article['libelle']);
        $this->assertSame(2500, (int) $article['prix_ariary']);
        $this->assertSame(0, (int) $article['est_pack']);
        $stock = $this->createDb()->runQuery(
            'SELECT type_mouvement, quantite FROM mouvement_stock WHERE id_article = 13'
        )->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame('ENTREE', $stock['type_mouvement']);
        $this->assertSame(25, (int) $stock['quantite']);
    }

    public function testUpdateChangesArticle(): void
    {
        $this->session->set('article_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'valid-token',
            'libelle' => 'Article renommé',
            'prix_ariary' => '0',
            'stock' => '35',
            'est_pack' => '0',
            'id_categorie' => '1',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/articles/1');

        (new ArticleController($app, new ArticleModel($this->createDb()), $this->session))->update(1);
        $article = $this->createDb()
            ->runQuery('SELECT libelle, prix_ariary FROM article WHERE id_article = 1')
            ->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame('Article renommé', $article['libelle']);
        $this->assertSame(0, (int) $article['prix_ariary']);
        $stock = $this->createDb()->runQuery(
            'SELECT type_mouvement, quantite FROM mouvement_stock WHERE id_article = 1'
        )->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame('AJUSTEMENT', $stock['type_mouvement']);
        $this->assertSame(35, (int) $stock['quantite']);
    }

    public function testUpdateRecordsSignedStockAdjustmentAndRejectsNegativeQuantity(): void
    {
        $this->createDb()->runQuery(
            "INSERT INTO mouvement_stock (id_article, type_mouvement, quantite) VALUES (?, 'ENTREE', ?)",
            [1, 20]
        );
        $this->session->set('article_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'valid-token',
            'libelle' => 'Article 01',
            'prix_ariary' => '1001',
            'stock' => '12',
            'est_pack' => '0',
            'id_categorie' => '1',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/articles/1');
        (new ArticleController($app, new ArticleModel($this->createDb()), $this->session))->update(1);

        $this->assertSame(12, (int) $this->createDb()->fetchField(
            'SELECT quantite_disponible FROM v_stock_actuel WHERE id_article = 1'
        ));
        $adjustment = $this->createDb()->runQuery(
            "SELECT quantite FROM mouvement_stock WHERE id_article = 1 AND type_mouvement = 'AJUSTEMENT'"
        )->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame(-8, (int) $adjustment['quantite']);

        $invalidRequest = new Request();
        $invalidRequest->data = new Collection([
            '_csrf' => 'valid-token',
            'libelle' => 'Article 01',
            'prix_ariary' => '1001',
            'stock' => '-1',
            'est_pack' => '0',
            'id_categorie' => '1',
        ]);
        $invalidApp = $this->createApp($invalidRequest);
        $invalidApp->expects($this->once())
            ->method('render')
            ->with(
                'articles/form',
                $this->callback(static function (array $data): bool {
                    return isset($data['errors']['stock']);
                })
            );
        (new ArticleController($invalidApp, new ArticleModel($this->createDb()), $this->session))->update(1);

        $this->assertSame(12, (int) $this->createDb()->fetchField(
            'SELECT quantite_disponible FROM v_stock_actuel WHERE id_article = 1'
        ));
    }

    public function testPackStockCannotBeSetDirectly(): void
    {
        $this->session->set('article_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'valid-token',
            'libelle' => 'Pack test',
            'prix_ariary' => '2500',
            'stock' => '99',
            'est_pack' => '1',
            'id_categorie' => '1',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/articles/13');
        (new ArticleController($app, new ArticleModel($this->createDb()), $this->session))->store();

        $db = $this->createDb();
        $db->runQuery('INSERT INTO composition_pack (id_pack, id_article_composant, quantite) VALUES (?, ?, ?)', [13, 1, 2]);
        $db->runQuery('INSERT INTO composition_pack (id_pack, id_article_composant, quantite) VALUES (?, ?, ?)', [13, 2, 3]);
        $db->runQuery(
            "INSERT INTO mouvement_stock (id_article, type_mouvement, quantite) VALUES (?, 'ENTREE', ?)",
            [1, 20]
        );
        $db->runQuery(
            "INSERT INTO mouvement_stock (id_article, type_mouvement, quantite) VALUES (?, 'ENTREE', ?)",
            [2, 12]
        );

        $this->assertSame(4, (int) $db->fetchField(
            'SELECT quantite_disponible FROM v_stock_actuel WHERE id_article = 13'
        ));
        $this->assertSame(0, (int) $db->fetchField(
            'SELECT COUNT(*) FROM mouvement_stock WHERE id_article = 13'
        ));
    }

    public function testDeleteRequiresConfirmationAndArchivesUnreferencedArticle(): void
    {
        $this->session->set('article_csrf_token', 'stable-token');
        $confirmApp = $this->createApp(new Request());
        $confirmApp->expects($this->once())
            ->method('render')
            ->with(
                'articles/delete',
                $this->callback(static function (array $data): bool {
                    return (int) $data['article']['id_article'] === 12
                        && $data['references'] === 0
                        && $data['csrfToken'] === 'stable-token';
                })
            );
        (new ArticleController($confirmApp, new ArticleModel($this->createDb()), $this->session))->confirmDelete(12);

        $request = new Request();
        $request->data = new Collection(['_csrf' => 'stable-token']);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/articles');
        (new ArticleController($app, new ArticleModel($this->createDb()), $this->session))->destroy(12);
        $this->assertSame(12, $this->articleCount());
        $this->assertSame(11, (new ArticleModel($this->createDb()))->countAll());
        $this->assertNull((new ArticleModel($this->createDb()))->findById(12));
        $this->assertNotNull((new ArticleModel($this->createDb()))->findArchivedById(12));
    }

    public function testDeleteArchivesArticleAndPreservesReferences(): void
    {
        $this->createDb()->runQuery('INSERT INTO historique_prix_article (id_article) VALUES (?)', [1]);
        $this->session->set('article_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection(['_csrf' => 'valid-token']);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/articles');

        (new ArticleController($app, new ArticleModel($this->createDb()), $this->session))->destroy(1);
        $this->assertSame(12, $this->articleCount());
        $this->assertSame(1, (int) $this->createDb()->fetchField(
            'SELECT COUNT(*) FROM historique_prix_article WHERE id_article = ?',
            [1]
        ));
        $this->assertNull((new ArticleModel($this->createDb()))->findById(1));
    }

    public function testRestoreMakesArchivedArticleActiveAgain(): void
    {
        $model = new ArticleModel($this->createDb());
        $this->assertTrue($model->archive(12));
        $this->session->set('article_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection(['_csrf' => 'valid-token']);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/articles/12');

        (new ArticleController($app, $model, $this->session))->restore(12);

        $this->assertNotNull($model->findById(12));
        $this->assertNull($model->findArchivedById(12));
    }

    public function testPurgeIsBlockedWhenArticleHasReferences(): void
    {
        $db = $this->createDb();
        $db->runQuery('INSERT INTO historique_prix_article (id_article) VALUES (?)', [1]);
        $model = new ArticleModel($db);
        $this->assertTrue($model->archive(1));
        $this->session->set('article_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection(['_csrf' => 'valid-token']);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('halt')->with(
            409,
            'Purge impossible : des ventes, commandes, listes, mouvements ou compositions utilisent encore cet article.'
        );

        (new ArticleController($app, $model, $this->session))->purge(1);

        $this->assertNotNull($model->findArchivedById(1));
    }

    public function testPurgePhysicallyRemovesArchivedArticleWithoutReferences(): void
    {
        $model = new ArticleModel($this->createDb());
        $this->assertTrue($model->archive(12));
        $this->session->set('article_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection(['_csrf' => 'valid-token']);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/articles/archived');

        (new ArticleController($app, $model, $this->session))->purge(12);

        $this->assertSame(11, $this->articleCount());
    }

    private function createDb(): SimplePdo
    {
        return DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => $this->dbPath,
            ],
        ]));
    }

    private function articleCount(): int
    {
        return (int) $this->createDb()->fetchField('SELECT COUNT(*) FROM article');
    }

    /**
     * @return Engine&\PHPUnit\Framework\MockObject\MockObject
     */
    private function createApp(Request $request): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'redirect', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);

        return $app;
    }
}
