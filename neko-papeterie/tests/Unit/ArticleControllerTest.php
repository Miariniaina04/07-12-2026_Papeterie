<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ArticleController;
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
                id_categorie INTEGER NOT NULL REFERENCES categorie(id_categorie)
            )'
        );
        $db->exec('CREATE TABLE historique_prix_article (id_article INTEGER REFERENCES article(id_article))');
        $db->exec(
            'CREATE TABLE composition_pack (
                id_pack INTEGER REFERENCES article(id_article),
                id_article_composant INTEGER REFERENCES article(id_article)
            )'
        );
        $db->exec('CREATE TABLE ligne_vente (id_article INTEGER REFERENCES article(id_article))');
        $db->exec('CREATE TABLE liste_fourniture (id_article INTEGER REFERENCES article(id_article))');
        $db->exec('CREATE TABLE ligne_commande (id_article INTEGER REFERENCES article(id_article))');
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

        (new ArticleController($app, $this->createDb(), $this->session))->index();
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
        (new ArticleController($app, $this->createDb(), $this->session))->show(1);

        $missingApp = $this->createApp(new Request());
        $missingApp->expects($this->once())->method('halt')->with(404, 'Article introuvable.');
        (new ArticleController($missingApp, $this->createDb(), $this->session))->show(999);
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

        (new ArticleController($app, $this->createDb(), $this->session))->create();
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

        (new ArticleController($app, $this->createDb(), $this->session))->store();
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
        (new ArticleController($app, $this->createDb(), $this->session))->store();

        $badTokenRequest = new Request();
        $badTokenRequest->data = new Collection(['_csrf' => 'incorrect']);
        $badTokenApp = $this->createApp($badTokenRequest);
        $badTokenApp->expects($this->once())
            ->method('halt')
            ->with(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
        (new ArticleController($badTokenApp, $this->createDb(), $this->session))->store();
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
            'est_pack' => '1',
            'id_categorie' => '1',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/articles/13');

        (new ArticleController($app, $this->createDb(), $this->session))->store();
        $article = $this->createDb()
            ->runQuery('SELECT libelle, prix_ariary, est_pack FROM article WHERE id_article = 13')
            ->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame('Nouveau cahier', $article['libelle']);
        $this->assertSame(2500, (int) $article['prix_ariary']);
        $this->assertSame(1, (int) $article['est_pack']);
    }

    public function testUpdateChangesArticle(): void
    {
        $this->session->set('article_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'valid-token',
            'libelle' => 'Article renommé',
            'prix_ariary' => '0',
            'est_pack' => '0',
            'id_categorie' => '1',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/articles/1');

        (new ArticleController($app, $this->createDb(), $this->session))->update(1);
        $article = $this->createDb()
            ->runQuery('SELECT libelle, prix_ariary FROM article WHERE id_article = 1')
            ->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame('Article renommé', $article['libelle']);
        $this->assertSame(0, (int) $article['prix_ariary']);
    }

    public function testDeleteRequiresConfirmationAndRemovesUnreferencedArticle(): void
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
        (new ArticleController($confirmApp, $this->createDb(), $this->session))->confirmDelete(12);

        $request = new Request();
        $request->data = new Collection(['_csrf' => 'stable-token']);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/articles');
        (new ArticleController($app, $this->createDb(), $this->session))->destroy(12);
        $this->assertSame(11, $this->articleCount());
    }

    public function testDeleteBlocksArticleUsedByOtherData(): void
    {
        $this->createDb()->runQuery('INSERT INTO historique_prix_article (id_article) VALUES (?)', [1]);
        $this->session->set('article_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection(['_csrf' => 'valid-token']);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('halt')
            ->with(
                409,
                'Cet article ne peut pas être supprimé car il est utilisé dans des ventes, commandes ou listes.'
            );

        (new ArticleController($app, $this->createDb(), $this->session))->destroy(1);
        $this->assertSame(12, $this->articleCount());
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
