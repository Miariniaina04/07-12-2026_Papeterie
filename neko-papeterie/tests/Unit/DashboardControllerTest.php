<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\DashboardController;
use App\Model\CommandeModel;
use App\Model\DashboardModel;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class DashboardControllerTest extends TestCase
{
    private string $dbPath;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/papeterie_dashboard_' . uniqid('', true) . '.sqlite';
        $db = $this->createDb();
        $schema = file_get_contents(dirname(__DIR__, 3) . '/Base/schema.sql');
        if ($schema === false) {
            $this->fail('Unable to read the canonical database schema.');
        }
        $db->exec($schema);
        $db->runQuery(
            'INSERT INTO role_utilisateur (id_role, code_role, description) VALUES (?, ?, ?)',
            [1, 'UTILISATEUR', 'Saisie des commandes']
        );
        $db->runQuery(
            'INSERT INTO utilisateur (id_utilisateur, nom_complet, email, mot_de_passe, actif, id_role)
             VALUES (?, ?, ?, ?, ?, ?)',
            [1, 'Utilisateur test', 'test@example.test', 'hash', 1, 1]
        );
        $db->runQuery(
            'INSERT INTO categorie (id_categorie, libelle) VALUES (?, ?)',
            [1, 'Papeterie']
        );
        $db->runQuery(
            'INSERT INTO article (id_article, libelle, prix_ariary, est_pack, id_categorie)
             VALUES (?, ?, ?, ?, ?)',
            [1, 'Cahier', 1000, 0, 1]
        );
        $db->runQuery('INSERT INTO client (id_client, nom, type_client) VALUES (?, ?, ?)', [1, 'Client test', 'PARENT']);
        $db->runQuery('INSERT INTO vendeur (id_vendeur, nom_complet) VALUES (?, ?)', [1, 'Vendeur test']);
        $db->runQuery('INSERT INTO caisse (id_caisse, libelle) VALUES (?, ?)', [1, 'Caisse test']);

        $this->insertSale($db, 1, '2026-10-01 09:00:00', 2, 1000);
        $this->insertSale($db, 2, '2026-10-03 10:00:00', 3, 500);
        $this->insertSale($db, 3, '2026-09-30 10:00:00', 1, 999);

        $this->insertOrder($db, 1, '2026-10-01 09:30:00', 'EN_COURS');
        $this->insertOrder($db, 2, '2026-10-02 09:30:00', 'VALIDEE');
        $this->insertOrder($db, 3, '2026-10-03 09:30:00', 'EN_COURS');
        $this->insertOrder($db, 4, '2026-09-30 09:30:00', 'EN_COURS');
        $this->insertOrder($db, 5, date('Y-m-d') . ' 12:00:00', 'EN_COURS');
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testDashboardUsesDateRangeAndMatchesOrderListTotals(): void
    {
        $db = $this->createDb();
        $request = new Request();
        $request->query = new Collection([
            'date_debut' => '2026-10-01',
            'date_fin' => '2026-10-03',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'dashboard/index',
                $this->callback(static function (array $data): bool {
                    $trendTotal = array_sum(array_column($data['trend'], 'revenue'));

                    return $data['dateStart'] === '2026-10-01'
                        && $data['dateEnd'] === '2026-10-03'
                        && $data['periodError'] === ''
                        && $data['todayOrderCount'] === 1
                        && $data['periodOrderCount'] === 3
                        && $data['pendingOrderCount'] === 2
                        && $data['revenue'] === 3500
                        && $trendTotal === $data['revenue']
                        && array_column($data['trend'], 'revenue') === [2000, 0, 1500]
                        && $data['chartPoints'] !== ''
                        && $data['ordersQuery'] === 'date_debut=2026-10-01&date_fin=2026-10-03';
                })
            );

        (new DashboardController($app, new DashboardModel($db)))->index();

        $commandeModel = new CommandeModel($db);
        $this->assertSame(3, $commandeModel->countAll([
            'q' => '',
            'statut' => '',
            'date_debut' => '2026-10-01',
            'date_fin' => '2026-10-03',
        ]));
        $this->assertSame(2, $commandeModel->countAll([
            'q' => '',
            'statut' => 'EN_COURS',
            'date_debut' => '2026-10-01',
            'date_fin' => '2026-10-03',
        ]));
    }

    public function testInvalidPeriodFallsBackToCurrentMonthAndReportsError(): void
    {
        $request = new Request();
        $request->query = new Collection([
            'date_debut' => '2026-10-04',
            'date_fin' => '2026-10-01',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'dashboard/index',
                $this->callback(static function (array $data): bool {
                    return $data['periodError'] !== ''
                        && $data['dateStart'] === date('Y-m-01')
                        && $data['dateEnd'] === date('Y-m-d');
                })
            );

        (new DashboardController($app, new DashboardModel($this->createDb())))->index();
    }

    private function insertSale(SimplePdo $db, int $id, string $date, int $quantity, int $unitPrice): void
    {
        $db->runQuery(
            'INSERT INTO vente (id_vente, date_vente, canal, id_client, id_vendeur, id_caisse)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$id, $date, 'CAISSE', 1, 1, 1]
        );
        $db->runQuery(
            'INSERT INTO ligne_vente (id_vente, id_article, quantite, prix_unitaire_ariary)
             VALUES (?, ?, ?, ?)',
            [$id, 1, $quantity, $unitPrice]
        );
    }

    private function insertOrder(SimplePdo $db, int $id, string $date, string $status): void
    {
        $db->runQuery(
            'INSERT INTO commande (id_commande, date_commande, statut, id_client, id_utilisateur)
             VALUES (?, ?, ?, ?, ?)',
            [$id, $date, $status, 1, 1]
        );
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

    /**
     * @return Engine&\PHPUnit\Framework\MockObject\MockObject
     */
    private function createApp(Request $request): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);

        return $app;
    }
}
