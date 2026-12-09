### Modele
```php
<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

final class ClientModel
{
    public const TYPES = ['PARENT', 'ECOLE', 'ETABLISSEMENT', 'AUTRE'];

    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function countAll(): int
    {
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM client');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function paginate(int $limit, int $offset): array
    {
        return $this->db->runQuery(
            'SELECT id_client, nom, type_client, contact
             FROM client
             ORDER BY nom COLLATE NOCASE ASC, id_client ASC
             LIMIT ? OFFSET ?',
            [$limit, $offset]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $row = $this->db->runQuery(
            'SELECT id_client, nom, type_client, contact FROM client WHERE id_client = ?',
            [$id]
        )->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    public function create(string $nom, string $typeClient, ?string $contact): int
    {
        $this->db->runQuery(
            'INSERT INTO client (nom, type_client, contact) VALUES (?, ?, ?)',
            [$nom, $typeClient, $contact]
        );

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $nom, string $typeClient, ?string $contact): void
    {
        $this->db->runQuery(
            'UPDATE client SET nom = ?, type_client = ?, contact = ? WHERE id_client = ?',
            [$nom, $typeClient, $contact, $id]
        );
    }

    public function countLinkedSales(int $id): int
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM vente WHERE id_client = ?',
            [$id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->runQuery('DELETE FROM client WHERE id_client = ?', [$id]);
    }
}
```

### Controller
```php
<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ClientModel;
use flight\Engine;
use flight\Session;

final class ClientController
{
    private Engine $app;
    private ClientModel $clientModel;
    private Session $session;

    public function __construct(Engine $app, ClientModel $clientModel, Session $session)
    {
        $this->app = $app;
        $this->clientModel = $clientModel;
        $this->session = $session;
    }

    public function index(): void
    {
        $perPage = 10;
        $totalClients = $this->clientModel->countAll();
        $totalPages = max(1, (int) ceil($totalClients / $perPage));

        $requestedPage = $this->app->request()->query['page'] ?? null;
        $validatedPage = is_scalar($requestedPage)
            ? filter_var((string) $requestedPage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;

        $page = min($validatedPage === false ? 1 : $validatedPage, $totalPages);
        $offset = ($page - 1) * $perPage;
        $clients = $this->clientModel->paginate($perPage, $offset);

        $this->app->render('clients/index', [
            'clients' => $clients,
            'totalClients' => $totalClients,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'pages' => range(max(1, $page - 2), min($totalPages, $page + 2)),
            'firstItem' => $totalClients === 0 ? 0 : $offset + 1,
            'lastItem' => min($offset + count($clients), $totalClients),
        ]);
    }

    public function show($id): void
    {
        $client = $this->resolveClientOr404($id);
        if ($client === null) {
            return;
        }

        $this->app->render('clients/show', ['client' => $client]);
    }

    public function create(): void
    {
        $this->renderForm('Nouveau client', [
            'nom' => '',
            'type_client' => 'PARENT',
            'contact' => '',
        ], [], null);
    }

    public function store(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
            return;
        }

        $values = $this->readFormValues();
        $errors = $this->validateClient($values);
        if ($errors !== []) {
            $this->renderForm('Nouveau client', $values, $errors, null);
            return;
        }

        $id = $this->clientModel->create(
            $values['nom'],
            $values['type_client'],
            $values['contact'] === '' ? null : $values['contact']
        );

        $this->app->redirect('/clients/' . $id);
    }

    public function edit($id): void
    {
        $client = $this->resolveClientOr404($id);
        if ($client === null) {
            return;
        }

        $this->renderForm('Modifier le client', [
            'nom' => (string) $client['nom'],
            'type_client' => (string) $client['type_client'],
            'contact' => (string) ($client['contact'] ?? ''),
        ], [], (int) $client['id_client']);
    }

    public function update($id): void
    {
        $client = $this->resolveClientOr404($id);
        if ($client === null) {
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
            return;
        }

        $values = $this->readFormValues();
        $errors = $this->validateClient($values);
        if ($errors !== []) {
            $this->renderForm('Modifier le client', $values, $errors, (int) $client['id_client']);
            return;
        }

        $this->clientModel->update(
            (int) $client['id_client'],
            $values['nom'],
            $values['type_client'],
            $values['contact'] === '' ? null : $values['contact']
        );

        $this->app->redirect('/clients/' . (int) $client['id_client']);
    }

    public function confirmDelete($id): void
    {
        $client = $this->resolveClientOr404($id);
        if ($client === null) {
            return;
        }

        $this->app->render('clients/delete', [
            'client' => $client,
            'csrfToken' => $this->getOrCreateCsrfToken(),
            'linkedSales' => $this->clientModel->countLinkedSales((int) $client['id_client']),
        ]);
    }

    public function destroy($id): void
    {
        $client = $this->resolveClientOr404($id);
        if ($client === null) {
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }

        $clientId = (int) $client['id_client'];
        if ($this->clientModel->countLinkedSales($clientId) > 0) {
            $this->app->halt(409, 'Ce client ne peut pas être supprimé car il est associé à une ou plusieurs ventes.');
            return;
        }

        $this->clientModel->delete($clientId);
        $this->app->redirect('/clients');
    }

    private function resolveClientOr404($id): ?array
    {
        $clientId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $client = $clientId !== false ? $this->clientModel->findById($clientId) : null;

        if ($client === null) {
            $this->app->halt(404, 'Client introuvable.');
            return null;
        }

        return $client;
    }

    private function readFormValues(): array
    {
        $data = $this->app->request()->data->getData();

        return [
            'nom' => is_string($data['nom'] ?? null) ? trim($data['nom']) : '',
            'type_client' => is_string($data['type_client'] ?? null) ? trim($data['type_client']) : '',
            'contact' => is_string($data['contact'] ?? null) ? trim($data['contact']) : '',
        ];
    }

    private function validateClient(array $values): array
    {
        $errors = [];
        $nameLength = mb_strlen($values['nom']);
        $contactLength = mb_strlen($values['contact']);

        if ($values['nom'] === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif ($nameLength > 150) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 150 caractères.';
        }

        if (!in_array($values['type_client'], ClientModel::TYPES, true)) {
            $errors['type_client'] = 'Sélectionnez un type de client valide.';
        }

        if ($contactLength > 120) {
            $errors['contact'] = 'Le contact ne doit pas dépasser 120 caractères.';
        }

        return $errors;
    }

    private function renderForm(string $title, array $values, array $errors, ?int $clientId): void
    {
        $this->app->render('clients/form', [
            'title' => $title,
            'values' => $values,
            'errors' => $errors,
            'clientId' => $clientId,
            'csrfToken' => $this->getOrCreateCsrfToken(),
            'clientTypes' => ClientModel::TYPES,
        ]);
    }

    private function getOrCreateCsrfToken(): string
    {
        $token = $this->session->get('client_csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('client_csrf_token', $token);
        }

        return $token;
    }

    private function hasValidCsrfToken(): bool
    {
        $submittedToken = $this->app->request()->data->getData()['_csrf'] ?? null;
        $sessionToken = $this->session->get('client_csrf_token');

        return is_string($submittedToken)
            && is_string($sessionToken)
            && $submittedToken !== ''
            && hash_equals($sessionToken, $submittedToken);
    }
}
```

# Route
```php
$clientModel = new \App\Model\ClientModel($db);
$clientController = new \App\Controller\ClientController($app, $clientModel, $session);

$app->route('GET /clients', [$clientController, 'index']);
$app->route('GET /clients/create', [$clientController, 'create']);
$app->route('POST /clients', [$clientController, 'store']);
$app->route('GET /clients/@id:[0-9]+', [$clientController, 'show']);
$app->route('GET /clients/@id:[0-9]+/edit', [$clientController, 'edit']);
$app->route('POST /clients/@id:[0-9]+', [$clientController, 'update']);
$app->route('GET /clients/@id:[0-9]+/delete', [$clientController, 'confirmDelete']);
$app->route('POST /clients/@id:[0-9]+/delete', [$clientController, 'destroy']);
```