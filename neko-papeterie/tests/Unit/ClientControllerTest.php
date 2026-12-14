<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ClientController;
use App\Model\ClientModel;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class ClientControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var Session */
    private $session;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/papeterie_clients_' . uniqid('', true) . '.sqlite';
        $db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => $this->dbPath,
            ],
        ]));
        $db->exec(
            "CREATE TABLE client (
                id_client INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                type_client TEXT NOT NULL,
                contact TEXT,
                deleted_at TEXT
            )"
        );
        $db->exec(
            'CREATE TABLE vente (
                id_vente INTEGER PRIMARY KEY,
                id_client INTEGER REFERENCES client(id_client)
            )'
        );
        $db->exec(
            'CREATE TABLE commande (
                id_commande INTEGER PRIMARY KEY,
                id_client INTEGER REFERENCES client(id_client)
            )'
        );

        for ($id = 1; $id <= 12; $id++) {
            $db->runQuery(
                'INSERT INTO client (id_client, nom, type_client, contact) VALUES (?, ?, ?, ?)',
                [$id, sprintf('Client %02d', $id), 'PARENT', null]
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

    public function testIndexRendersFirstPageOfClients(): void
    {
        $this->assertIndexPage('1', 1, 10, 1, 10, [1, 2]);
    }

    public function testIndexRendersRequestedPage(): void
    {
        $this->assertIndexPage('2', 2, 2, 11, 12, [1, 2]);
    }

    public function testIndexNormalizesInvalidAndOutOfRangePages(): void
    {
        $this->assertIndexPage('-5', 1, 10, 1, 10, [1, 2]);
        $this->assertIndexPage('50', 2, 2, 11, 12, [1, 2]);
    }

    public function testIndexSearchesAndSortsFilteredClients(): void
    {
        $db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => $this->dbPath,
            ],
        ]));
        $request = new Request();
        $request->query = new Collection([
            'q' => 'Client 1',
            'sort' => 'nom',
            'direction' => 'DESC',
        ]);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'clients/index',
                $this->callback(static function (array $data): bool {
                    return $data['totalClients'] === 3
                        && array_map('intval', array_column($data['clients'], 'id_client')) === [12, 11, 10]
                        && $data['filters'] === ['q' => 'Client 1']
                        && $data['direction'] === 'DESC'
                        && strpos($data['paginationQuery'], 'q=Client%201') !== false;
                })
            );

        (new ClientController($app, new ClientModel($db), $this->session))->index();
    }

    /**
     * @param mixed $queryPage
     * @param array<int, int> $expectedPages
     */
    private function assertIndexPage(
        $queryPage,
        int $expectedPage,
        int $expectedClientCount,
        int $expectedFirstItem,
        int $expectedLastItem,
        array $expectedPages
    ): void {
        $db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => $this->dbPath,
            ],
        ]));
        $request = new Request();
        $request->query = new Collection(['page' => $queryPage]);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'clients/index',
                $this->callback(static function (array $data) use (
                    $expectedPage,
                    $expectedClientCount,
                    $expectedFirstItem,
                    $expectedLastItem,
                    $expectedPages
                ): bool {
                    return $data['currentPage'] === $expectedPage
                        && count($data['clients']) === $expectedClientCount
                        && $data['firstItem'] === $expectedFirstItem
                        && $data['lastItem'] === $expectedLastItem
                        && $data['totalClients'] === 12
                        && $data['totalPages'] === 2
                        && $data['pages'] === $expectedPages;
                })
            );

        (new ClientController($app, new ClientModel($db), $this->session))->index();
    }

    public function testCreateRendersFormWithCsrfToken(): void
    {
        $request = new Request();
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'clients/form',
                $this->callback(function (array $data): bool {
                    return $data['title'] === 'Nouveau client'
                        && $data['csrfToken'] === $this->session->get('client_csrf_token')
                        && $data['errors'] === [];
                })
            );

        (new ClientController($app, new ClientModel($this->createDb()), $this->session))->create();
    }

    public function testShowRendersExistingClient(): void
    {
        $app = $this->createApp(new Request());
        $app->expects($this->once())
            ->method('render')
            ->with(
                'clients/show',
                $this->callback(static function (array $data): bool {
                    return (int) $data['client']['id_client'] === 1;
                })
            );

        (new ClientController($app, new ClientModel($this->createDb()), $this->session))->show(1);
    }

    public function testShowReturns404ForMissingClient(): void
    {
        $app = $this->createApp(new Request());
        $app->expects($this->once())
            ->method('halt')
            ->with(404, 'Client introuvable.');
        $app->expects($this->never())->method('render');

        (new ClientController($app, new ClientModel($this->createDb()), $this->session))->show(999);
    }

    public function testStoreRejectsMissingNameAndPreservesSubmittedValues(): void
    {
        $this->session->set('client_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'valid-token',
            'nom' => '  ',
            'type_client' => 'ECOLE',
            'contact' => '032 123 456',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'clients/form',
                $this->callback(static function (array $data): bool {
                    return isset($data['errors']['nom'])
                        && $data['values']['type_client'] === 'ECOLE'
                        && $data['values']['contact'] === '032 123 456';
                })
            );

        (new ClientController($app, new ClientModel($this->createDb()), $this->session))->store();
        $this->assertSame(12, $this->clientCount());
    }

    public function testStoreRejectsInvalidCsrfToken(): void
    {
        $this->session->set('client_csrf_token', 'expected-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'wrong-token',
            'nom' => 'Nouveau client',
            'type_client' => 'PARENT',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');

        (new ClientController($app, new ClientModel($this->createDb()), $this->session))->store();
        $this->assertSame(12, $this->clientCount());
    }

    public function testStoreCreatesClientAndRedirectsToDetails(): void
    {
        $this->session->set('client_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'valid-token',
            'nom' => '  Nouveau client  ',
            'type_client' => 'AUTRE',
            'contact' => '',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/clients/13');

        (new ClientController($app, new ClientModel($this->createDb()), $this->session))->store();

        $db = $this->createDb();
        $client = $db->runQuery('SELECT nom, type_client, contact FROM client WHERE id_client = 13')
            ->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame('Nouveau client', $client['nom']);
        $this->assertSame('AUTRE', $client['type_client']);
        $this->assertNull($client['contact']);
    }

    public function testUpdateChangesClientAndRedirectsToDetails(): void
    {
        $this->session->set('client_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'valid-token',
            'nom' => 'Client modifié',
            'type_client' => 'ETABLISSEMENT',
            'contact' => '034 555 111',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/clients/1');

        (new ClientController($app, new ClientModel($this->createDb()), $this->session))->update(1);

        $db = $this->createDb();
        $client = $db->runQuery('SELECT nom, type_client, contact FROM client WHERE id_client = 1')
            ->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame('Client modifié', $client['nom']);
        $this->assertSame('ETABLISSEMENT', $client['type_client']);
        $this->assertSame('034 555 111', $client['contact']);
    }

    public function testConfirmDeleteRendersConfirmationForClientWithoutSales(): void
    {
        $this->session->set('client_csrf_token', 'stable-token');
        $app = $this->createApp(new Request());
        $app->expects($this->once())
            ->method('render')
            ->with(
                'clients/delete',
                $this->callback(static function (array $data): bool {
                    return (int) $data['client']['id_client'] === 1
                        && $data['referenceCount'] === 0
                        && $data['csrfToken'] === 'stable-token';
                })
            );

        (new ClientController($app, new ClientModel($this->createDb()), $this->session))->confirmDelete(1);
    }

    public function testDestroyArchivesClientAfterValidConfirmation(): void
    {
        $this->session->set('client_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection(['_csrf' => 'valid-token']);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/clients');

        (new ClientController($app, new ClientModel($this->createDb()), $this->session))->destroy(12);

        $model = new ClientModel($this->createDb());
        $this->assertSame(12, $this->clientCount());
        $this->assertSame(11, $model->countAll());
        $this->assertNull($model->findById(12));
        $this->assertNotNull($model->findArchivedById(12));
    }

    public function testDestroyArchivesClientAndPreservesLinkedSales(): void
    {
        $this->createDb()->runQuery('INSERT INTO vente (id_vente, id_client) VALUES (?, ?)', [1, 1]);
        $this->session->set('client_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection(['_csrf' => 'valid-token']);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/clients');

        (new ClientController($app, new ClientModel($this->createDb()), $this->session))->destroy(1);

        $model = new ClientModel($this->createDb());
        $this->assertSame(12, $this->clientCount());
        $this->assertSame(11, $model->countAll());
        $this->assertSame(1, $model->countReferences(1));
        $this->assertSame(1, (int) $this->createDb()->fetchField('SELECT COUNT(*) FROM vente WHERE id_client = ?', [1]));
    }

    public function testRestoreMakesArchivedClientActiveAgain(): void
    {
        $model = new ClientModel($this->createDb());
        $this->assertTrue($model->archive(12));
        $this->session->set('client_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection(['_csrf' => 'valid-token']);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/clients/12');

        (new ClientController($app, $model, $this->session))->restore(12);

        $this->assertNotNull($model->findById(12));
        $this->assertNull($model->findArchivedById(12));
    }

    public function testPurgeIsBlockedWhenClientHasLinkedSales(): void
    {
        $db = $this->createDb();
        $db->runQuery('INSERT INTO vente (id_vente, id_client) VALUES (?, ?)', [1, 1]);
        $model = new ClientModel($db);
        $this->assertTrue($model->archive(1));
        $this->session->set('client_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection(['_csrf' => 'valid-token']);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('halt')->with(
            409,
            'Purge impossible : des ventes ou commandes utilisent encore ce client.'
        );

        (new ClientController($app, $model, $this->session))->purge(1);

        $this->assertNotNull($model->findArchivedById(1));
        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM vente WHERE id_client = ?', [1]));
    }

    public function testPurgePhysicallyRemovesArchivedClientWithoutReferences(): void
    {
        $model = new ClientModel($this->createDb());
        $this->assertTrue($model->archive(12));
        $this->session->set('client_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection(['_csrf' => 'valid-token']);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/clients/archived');

        (new ClientController($app, $model, $this->session))->purge(12);

        $this->assertSame(11, $this->clientCount());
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

    private function clientCount(): int
    {
        return (int) $this->createDb()->fetchField('SELECT COUNT(*) FROM client');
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