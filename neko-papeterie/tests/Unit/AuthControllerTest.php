<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Model\Utilisateur;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

final class AuthControllerTest extends TestCase
{
    private string $dbPath;
    private Session $session;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/papeterie_auth_' . uniqid('', true) . '.sqlite';
        $db = $this->createDb();
        $db->exec(
            'CREATE TABLE role_utilisateur (
                id_role INTEGER PRIMARY KEY,
                code_role TEXT NOT NULL UNIQUE,
                description TEXT NOT NULL
            )'
        );
        $db->exec(
            'CREATE TABLE utilisateur (
                id_utilisateur INTEGER PRIMARY KEY,
                nom_complet TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                mot_de_passe TEXT NOT NULL,
                actif INTEGER NOT NULL,
                id_role INTEGER NOT NULL REFERENCES role_utilisateur(id_role)
            )'
        );
        $db->runQuery(
            'INSERT INTO role_utilisateur (id_role, code_role, description) VALUES (?, ?, ?)',
            [1, 'UTILISATEUR', 'Utilisateur standard']
        );
        $this->session = new Session(['test_mode' => true]);
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testRegistrationValidationShowsFieldErrorsAndPreservesSafeValues(): void
    {
        $this->session->set('auth_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'valid-token',
            'nom_complet' => ' ',
            'email' => 'not-an-email',
            'password' => 'court',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'auth/register',
                $this->callback(static function (array $data): bool {
                    return isset(
                        $data['errors']['nom_complet'],
                        $data['errors']['email'],
                        $data['errors']['password']
                    )
                        && $data['values'] === ['nom_complet' => '', 'email' => 'not-an-email']
                        && !array_key_exists('password', $data['values'])
                        && $data['csrfToken'] === 'valid-token';
                })
            );

        (new AuthController($app, new Utilisateur($this->createDb()), $this->session))->register();
        $this->assertSame(0, (int) $this->createDb()->fetchField('SELECT COUNT(*) FROM utilisateur'));
    }

    public function testRegistrationAcceptsEightUnicodeCharactersAndStoresHashedPassword(): void
    {
        $this->session->set('auth_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'valid-token',
            'nom_complet' => '  Élodie Test  ',
            'email' => 'ELodie@example.test',
            'password' => 'éééééééé',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())->method('redirect')->with('/');

        (new AuthController($app, new Utilisateur($this->createDb()), $this->session))->register();

        $user = $this->createDb()->runQuery(
            'SELECT nom_complet, email, mot_de_passe FROM utilisateur'
        )->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame('Élodie Test', $user['nom_complet']);
        $this->assertSame('elodie@example.test', $user['email']);
        $this->assertNotSame('éééééééé', $user['mot_de_passe']);
        $this->assertTrue(password_verify('éééééééé', $user['mot_de_passe']));
        $this->assertSame(1, $this->session->get('user_id'));
    }

    public function testRegistrationRejectsPasswordsOverHashingByteLimit(): void
    {
        $this->session->set('auth_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'valid-token',
            'nom_complet' => 'Compte Test',
            'email' => 'compte@example.test',
            'password' => str_repeat('a', 73),
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'auth/register',
                $this->callback(static function (array $data): bool {
                    return isset($data['errors']['password'])
                        && $data['values']['email'] === 'compte@example.test';
                })
            );

        (new AuthController($app, new Utilisateur($this->createDb()), $this->session))->register();
        $this->assertSame(0, (int) $this->createDb()->fetchField('SELECT COUNT(*) FROM utilisateur'));
    }

    public function testRegistrationShowsDuplicateEmailErrorOnEmailField(): void
    {
        $db = $this->createDb();
        $db->runQuery(
            'INSERT INTO utilisateur (nom_complet, email, mot_de_passe, actif, id_role)
             VALUES (?, ?, ?, ?, ?)',
            ['Déjà inscrit', 'compte@example.test', password_hash('password123', PASSWORD_DEFAULT), 1, 1]
        );
        $this->session->set('auth_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'valid-token',
            'nom_complet' => 'Autre compte',
            'email' => 'COMPTE@example.test',
            'password' => 'password456',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'auth/register',
                $this->callback(static function (array $data): bool {
                    return isset($data['errors']['email'])
                        && $data['values']['email'] === 'COMPTE@example.test';
                })
            );

        (new AuthController($app, new Utilisateur($db), $this->session))->register();
        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM utilisateur'));
    }

    public function testRegistrationRequiresCsrfToken(): void
    {
        $this->session->set('auth_csrf_token', 'expected-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'wrong-token',
            'nom_complet' => 'Compte Test',
            'email' => 'compte@example.test',
            'password' => 'password123',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');

        (new AuthController($app, new Utilisateur($this->createDb()), $this->session))->register();
        $this->assertSame(0, (int) $this->createDb()->fetchField('SELECT COUNT(*) FROM utilisateur'));
    }

    public function testLoginPreservesEmailAndShowsCredentialErrorNearPassword(): void
    {
        $db = $this->createDb();
        $db->runQuery(
            'INSERT INTO utilisateur (nom_complet, email, mot_de_passe, actif, id_role)
             VALUES (?, ?, ?, ?, ?)',
            ['Compte Test', 'compte@example.test', password_hash('correct123', PASSWORD_DEFAULT), 1, 1]
        );
        $this->session->set('auth_csrf_token', 'valid-token');
        $request = new Request();
        $request->data = new Collection([
            '_csrf' => 'valid-token',
            'email' => 'compte@example.test',
            'password' => 'incorrect',
        ]);
        $app = $this->createApp($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'auth/login',
                $this->callback(static function (array $data): bool {
                    return isset($data['errors']['password'])
                        && $data['email'] === 'compte@example.test'
                        && $data['csrfToken'] === 'valid-token';
                })
            );
        $app->expects($this->never())->method('redirect');

        (new AuthController($app, new Utilisateur($db), $this->session))->login();
        $this->assertNull($this->session->get('user_id'));
    }

    public function testLoginRejectsInactiveUserAndAcceptsActiveUser(): void
    {
        $db = $this->createDb();
        $db->runQuery(
            'INSERT INTO utilisateur (nom_complet, email, mot_de_passe, actif, id_role)
             VALUES (?, ?, ?, ?, ?)',
            ['Inactif', 'inactive@example.test', password_hash('password123', PASSWORD_DEFAULT), 0, 1]
        );
        $db->runQuery(
            'INSERT INTO utilisateur (nom_complet, email, mot_de_passe, actif, id_role)
             VALUES (?, ?, ?, ?, ?)',
            ['Actif', 'active@example.test', password_hash('password123', PASSWORD_DEFAULT), 1, 1]
        );
        $this->session->set('auth_csrf_token', 'valid-token');

        $inactiveRequest = new Request();
        $inactiveRequest->data = new Collection([
            '_csrf' => 'valid-token',
            'email' => 'inactive@example.test',
            'password' => 'password123',
        ]);
        $inactiveApp = $this->createApp($inactiveRequest);
        $inactiveApp->expects($this->once())
            ->method('render')
            ->with(
                'auth/login',
                $this->callback(static function (array $data): bool {
                    return isset($data['errors']['password']);
                })
            );
        (new AuthController($inactiveApp, new Utilisateur($db), $this->session))->login();

        $activeRequest = new Request();
        $activeRequest->data = new Collection([
            '_csrf' => 'valid-token',
            'email' => 'active@example.test',
            'password' => 'password123',
        ]);
        $activeApp = $this->createApp($activeRequest);
        $activeApp->expects($this->once())->method('redirect')->with('/');
        (new AuthController($activeApp, new Utilisateur($db), $this->session))->login();
        $this->assertSame(2, (int) $this->session->get('user_id'));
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
