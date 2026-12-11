<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CommandeController;
use App\Model\CommandeModel;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

class CommandeControllerTest extends TestCase
{
    private string $dbPath;
    private Session $session;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/papeterie_commandes_' . uniqid('', true) . '.sqlite';
        $db = $this->createDb();
        $schema = file_get_contents(dirname(__DIR__, 3) . '/Base/schema.sql');
        if ($schema === false) {
            $this->fail('Unable to read the canonical database schema.');
        }
        $db->exec($schema);

        $db->runQuery(
            'INSERT INTO role_utilisateur (id_role, code_role, description) VALUES (?, ?, ?)',
            [2, 'UTILISATEUR', 'Saisie des commandes']
        );
        $db->runQuery(
            'INSERT INTO role_utilisateur (id_role, code_role, description) VALUES (?, ?, ?)',
            [3, 'GESTIONNAIRE', 'Validation des commandes']
        );
        $db->runQuery(
            'INSERT INTO utilisateur (id_utilisateur, nom_complet, email, mot_de_passe, actif, id_role)
             VALUES (?, ?, ?, ?, ?, ?)',
            [1, 'Créateur Test', 'createur@example.test', 'hash', 1, 2]
        );
        $db->runQuery(
            'INSERT INTO utilisateur (id_utilisateur, nom_complet, email, mot_de_passe, actif, id_role)
             VALUES (?, ?, ?, ?, ?, ?)',
            [2, 'Gestionnaire Test', 'gestionnaire@example.test', 'hash', 1, 3]
        );
        $db->runQuery(
            'INSERT INTO client (id_client, nom, type_client, contact) VALUES (?, ?, ?, ?)',
            [1, 'École A', 'ECOLE', null]
        );
        $db->runQuery(
            'INSERT INTO client (id_client, nom, type_client, contact) VALUES (?, ?, ?, ?)',
            [2, 'Parent B', 'PARENT', null]
        );
        $db->runQuery(
            'INSERT INTO categorie (id_categorie, libelle) VALUES (?, ?)',
            [1, 'Papeterie']
        );
        $db->runQuery(
            'INSERT INTO article (id_article, libelle, prix_ariary, est_pack, id_categorie)
             VALUES (?, ?, ?, ?, ?)',
            [1, 'Cahier', 1200, 0, 1]
        );
        $db->runQuery(
            'INSERT INTO article (id_article, libelle, prix_ariary, est_pack, id_categorie)
             VALUES (?, ?, ?, ?, ?)',
            [2, 'Stylo', 500, 0, 1]
        );

        $this->session = new Session(['test_mode' => true]);
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testIndexPaginatesCommandsAndIncludesClient(): void
    {
        $db = $this->createDb();
        for ($id = 1; $id <= 12; $id++) {
            $this->insertCommande($db, $id, $id % 2 === 0 ? 2 : 1);
        }

        $request = new Request();
        $request->query = new Collection(['page' => '2']);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'commandes/index',
                $this->callback(static function (array $data): bool {
                    return $data['totalCommandes'] === 12
                        && $data['currentPage'] === 2
                        && count($data['commandes']) === 2
                        && (int) $data['commandes'][0]['id_commande'] === 2
                        && $data['commandes'][0]['client_nom'] === 'Parent B'
                        && $data['firstItem'] === 11
                        && $data['lastItem'] === 12;
                })
            );

        (new CommandeController($app, new CommandeModel($db), $this->session))->index();
    }

    public function testIndexFiltersBySearchStatusAndDateRange(): void
    {
        $db = $this->createDb();
        $this->insertCommande($db, 1, 1);
        $this->insertCommande($db, 2, 2);
        $this->insertCommande($db, 3, 1);
        $db->runQuery('UPDATE commande SET date_commande = ? WHERE id_commande = ?', ['2026-12-01', 1]);
        $db->runQuery('UPDATE commande SET date_commande = ? WHERE id_commande = ?', ['2026-12-02', 2]);
        $db->runQuery('UPDATE commande SET date_commande = ? WHERE id_commande = ?', ['2026-12-03', 3]);

        $request = new Request();
        $request->query = new Collection([
            'q' => 'École',
            'statut' => 'EN_COURS',
            'date_debut' => '2026-12-02',
            'date_fin' => '2026-12-03',
            'sort' => 'numero',
            'direction' => 'ASC',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'commandes/index',
                $this->callback(static function (array $data): bool {
                    return $data['totalCommandes'] === 1
                        && (int) $data['commandes'][0]['id_commande'] === 3
                        && $data['filters'] === [
                            'q' => 'École',
                            'statut' => 'EN_COURS',
                            'date_debut' => '2026-12-02',
                            'date_fin' => '2026-12-03',
                        ]
                        && $data['sort'] === 'numero'
                        && $data['direction'] === 'ASC'
                        && strpos($data['paginationQuery'], 'date_fin=2026-12-03') !== false;
                })
            );

        (new CommandeController($app, new CommandeModel($db), $this->session))->index();
    }

    public function testShowRendersClientLinesAndStoredTotal(): void
    {
        $db = $this->createDb();
        $this->insertCommande($db, 1, 1);
        $db->runQuery(
            'INSERT INTO ligne_commande (id_commande, id_article, quantite, prix_unitaire_ariary)
             VALUES (?, ?, ?, ?)',
            [1, 1, 2, 1200]
        );
        $db->runQuery(
            'INSERT INTO ligne_commande (id_commande, id_article, quantite, prix_unitaire_ariary)
             VALUES (?, ?, ?, ?)',
            [1, 2, 3, 500]
        );

        $app = $this->createApp(new Request());
        $app->expects($this->once())
            ->method('render')
            ->with(
                'commandes/show',
                $this->callback(static function (array $data): bool {
                    return $data['commande']['client_nom'] === 'École A'
                        && (int) $data['commande']['total_ariary'] === 3900
                        && count($data['lignes']) === 2
                        && $data['lignes'][0]['libelle'] === 'Cahier'
                        && (int) $data['lignes'][0]['sous_total'] === 2400
                        && $data['transitions'] === ['VALIDEE', 'ANNULEE'];
                })
            );

        (new CommandeController($app, new CommandeModel($db), $this->session))->show(1);
    }

    public function testTotalRecalculatesAfterInsertUpdateMoveAndDelete(): void
    {
        $db = $this->createDb();
        $this->insertCommande($db, 1, 1);
        $this->insertCommande($db, 2, 2);

        $db->runQuery(
            'INSERT INTO ligne_commande (id_commande, id_article, quantite, prix_unitaire_ariary)
             VALUES (?, ?, ?, ?)',
            [1, 1, 2, 1200]
        );
        $this->assertSame(2400, (int) $this->commandeTotal($db, 1));

        $db->runQuery(
            'INSERT INTO ligne_commande (id_commande, id_article, quantite, prix_unitaire_ariary)
             VALUES (?, ?, ?, ?)',
            [1, 2, 3, 500]
        );
        $this->assertSame(3900, (int) $this->commandeTotal($db, 1));

        $db->runQuery(
            'UPDATE ligne_commande SET quantite = ?, prix_unitaire_ariary = ? WHERE id_commande = ? AND id_article = ?',
            [4, 600, 1, 2]
        );
        $this->assertSame(4800, (int) $this->commandeTotal($db, 1));

        $db->runQuery(
            'UPDATE ligne_commande SET id_commande = ? WHERE id_commande = ? AND id_article = ?',
            [2, 1, 2]
        );
        $this->assertSame(2400, (int) $this->commandeTotal($db, 1));
        $this->assertSame(2400, (int) $this->commandeTotal($db, 2));

        $db->runQuery(
            'DELETE FROM ligne_commande WHERE id_commande = ? AND id_article = ?',
            [2, 2]
        );
        $this->assertSame(0, (int) $this->commandeTotal($db, 2));
    }

    public function testStatusTransitionsNeedValidatorAndLockLinesAfterValidation(): void
    {
        $db = $this->createDb();
        $this->insertCommande($db, 1, 1);
        $model = new CommandeModel($db);

        $this->assertFalse($model->changeStatus(1, 'VALIDEE', null));
        $this->assertTrue($model->changeStatus(1, 'VALIDEE', 2));
        $this->assertSame('VALIDEE', $db->fetchField(
            'SELECT statut FROM commande WHERE id_commande = ?',
            [1]
        ));
        $this->assertSame(2, (int) $db->fetchField(
            'SELECT validee_par FROM commande WHERE id_commande = ?',
            [1]
        ));

        $this->expectException(PDOException::class);
        $db->runQuery(
            'INSERT INTO ligne_commande (id_commande, id_article, quantite, prix_unitaire_ariary)
             VALUES (?, ?, ?, ?)',
            [1, 1, 1, 1200]
        );
    }

    public function testStatusActionRequiresCsrfAndAuthenticatedValidator(): void
    {
        $db = $this->createDb();
        $this->insertCommande($db, 1, 1);
        $this->session->set('commande_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection(['_csrf' => 'valid-token', 'statut' => 'VALIDEE']);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Connectez-vous pour modifier le statut de la commande.');

        (new CommandeController($app, new CommandeModel($db), $this->session))->changeStatus(1);
        $this->assertSame('EN_COURS', $db->fetchField(
            'SELECT statut FROM commande WHERE id_commande = ?',
            [1]
        ));

        $this->session->set('user_id', 2);
        $authedRequest = new Request();
        $authedRequest->data = new Collection(['_csrf' => 'valid-token', 'statut' => 'VALIDEE']);
        $authedApp = $this->createApp($authedRequest);
        $authedApp->expects($this->once())->method('redirect')->with('/commandes/1');
        (new CommandeController($authedApp, new CommandeModel($db), $this->session))->changeStatus(1);

        $this->assertSame('VALIDEE', $db->fetchField(
            'SELECT statut FROM commande WHERE id_commande = ?',
            [1]
        ));
    }

    private function insertCommande(SimplePdo $db, int $id, int $clientId): void
    {
        $db->runQuery(
            'INSERT INTO commande (id_commande, id_client, id_utilisateur)
             VALUES (?, ?, ?)',
            [$id, $clientId, 1]
        );
    }

    private function commandeTotal(SimplePdo $db, int $id): int
    {
        return (int) $db->fetchField(
            'SELECT total_ariary FROM commande WHERE id_commande = ?',
            [$id]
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
            ->addMethods(['render', 'request', 'redirect', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);

        return $app;
    }
}
