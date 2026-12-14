<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ClientModel;
use flight\Engine;
use flight\Session;

final class ClientController
{
    /** @var Engine */
    private $app;

    private ClientModel $clientModel;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, ClientModel $clientModel, Session $session)
    {
        $this->app = $app;
        $this->clientModel = $clientModel;
        $this->session = $session;
    }

    public function index(): void
    {
        $perPage = 10;
        $query = $this->app->request()->query;
        $search = $this->queryString($query['q'] ?? '');
        $sort = ClientModel::normalizeSort($this->queryString($query['sort'] ?? 'nom'));
        $direction = strtoupper($this->queryString($query['direction'] ?? 'ASC')) === 'DESC'
            ? 'DESC'
            : 'ASC';
        $filters = ['q' => $search];
        $paginationQuery = http_build_query(
            ['q' => $search, 'sort' => $sort, 'direction' => $direction],
            '',
            '&',
            PHP_QUERY_RFC3986
        );
        $totalClients = $this->clientModel->countAll($filters);
        $totalPages = max(1, (int) ceil($totalClients / $perPage));

        $requestedPage = $query['page'] ?? null;
        $validatedPage = is_scalar($requestedPage)
            ? filter_var((string) $requestedPage, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ])
            : false;
        $page = min($validatedPage === false ? 1 : $validatedPage, $totalPages);
        $offset = ($page - 1) * $perPage;

        $clients = $this->clientModel->paginate($perPage, $offset, $filters, $sort, $direction);

        $firstPageLink = max(1, $page - 2);
        $lastPageLink = min($totalPages, $page + 2);

        $this->app->render('clients/index', [
            'clients' => $clients,
            'totalClients' => $totalClients,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'pages' => range($firstPageLink, $lastPageLink),
            'firstItem' => $totalClients === 0 ? 0 : $offset + 1,
            'lastItem' => min($offset + count($clients), $totalClients),
            'filters' => $filters,
            'sort' => $sort,
            'direction' => $direction,
            'paginationQuery' => $paginationQuery === '' ? '' : $paginationQuery . '&',
        ]);
    }

    /**
     * @param mixed $value
     */
    private function queryString($value): string
    {
        return is_scalar($value) ? substr(trim((string) $value), 0, 100) : '';
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $client = $this->findClient($id);
        if ($client === null) {
            $this->app->halt(404, 'Client introuvable.');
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

    /**
     * @param string|int $id
     */
    public function edit($id): void
    {
        $client = $this->findClient($id);
        if ($client === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $this->renderForm('Modifier le client', [
            'nom' => (string) $client['nom'],
            'type_client' => (string) $client['type_client'],
            'contact' => (string) ($client['contact'] ?? ''),
        ], [], (int) $client['id_client']);
    }

    /**
     * @param string|int $id
     */
    public function update($id): void
    {
        $client = $this->findClient($id);
        if ($client === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
            return;
        }

        $values = $this->readFormValues();
        $errors = $this->validateClient($values);
        if ($errors !== []) {
            $this->renderForm(
                'Modifier le client',
                $values,
                $errors,
                (int) $client['id_client']
            );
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

    /**
     * @param string|int $id
     */
    public function confirmDelete($id): void
    {
        $client = $this->findClient($id);
        if ($client === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $this->renderDeleteConfirmation($client);
    }

    public function archived(): void
    {
        $records = [];
        foreach ($this->clientModel->paginateArchived() as $client) {
            $id = (int) $client['id_client'];
            $records[] = [
                'id' => $id,
                'name' => (string) $client['nom'],
                'deleted_at' => (string) $client['deleted_at'],
                'referenceCount' => $this->clientModel->countReferences($id),
            ];
        }

        $this->app->render('archived/index', [
            'title' => 'Clients archivés',
            'entityLabel' => 'client',
            'records' => $records,
            'archiveUrl' => '/clients/archived',
            'purgeUrlPrefix' => '/clients/',
            'restoreUrlPrefix' => '/clients/',
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function confirmPurge($id): void
    {
        $client = $this->findArchivedClient($id);
        if ($client === null) {
            $this->app->halt(404, 'Client archivé introuvable.');
            return;
        }

        $this->app->render('archived/purge', [
            'entityLabel' => 'client',
            'recordName' => (string) $client['nom'],
            'referenceCount' => $this->clientModel->countReferences((int) $client['id_client']),
            'csrfToken' => $this->csrfToken(),
            'actionUrl' => '/clients/' . (int) $client['id_client'] . '/purge',
            'cancelUrl' => '/clients/archived',
        ]);
    }

    /**
     * @param string|int $id
     */
    public function purge($id): void
    {
        $client = $this->findArchivedClient($id);
        if ($client === null) {
            $this->app->halt(404, 'Client archivé introuvable.');
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }
        if (!$this->clientModel->purge((int) $client['id_client'])) {
            $this->app->halt(409, 'Purge impossible : des ventes ou commandes utilisent encore ce client.');
            return;
        }

        $this->app->redirect('/clients/archived');
    }

    /**
     * @param string|int $id
     */
    public function restore($id): void
    {
        $client = $this->findArchivedClient($id);
        if ($client === null) {
            $this->app->halt(404, 'Client archivé introuvable.');
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }
        if (!$this->clientModel->restore((int) $client['id_client'])) {
            $this->app->halt(409, 'Ce client n’a pas pu être restauré.');
            return;
        }

        $this->app->redirect('/clients/' . (int) $client['id_client']);
    }

    /**
     * @param string|int $id
     */
    public function destroy($id): void
    {
        $client = $this->findClient($id);
        if ($client === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }

        if (!$this->clientModel->archive((int) $client['id_client'])) {
            $this->app->halt(409, 'Ce client est déjà archivé ou ne peut pas être archivé.');
            return;
        }

        $this->app->redirect('/clients');
    }

    /**
     * @param string|int $id
     * @return array<string, mixed>|null
     */
    private function findClient($id): ?array
    {
        $clientId = filter_var($id, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($clientId === false) {
            return null;
        }

        return $this->clientModel->findById((int) $clientId);
    }

    /**
     * @return array{nom: string, type_client: string, contact: string}
     */
    private function readFormValues(): array
    {
        $data = $this->app->request()->data->getData();

        return [
            'nom' => $this->stringValue($data['nom'] ?? null),
            'type_client' => $this->stringValue($data['type_client'] ?? null),
            'contact' => $this->stringValue($data['contact'] ?? null),
        ];
    }

    /**
     * @param array{nom: string, type_client: string, contact: string} $values
     * @return array<string, string>
     */
    private function validateClient(array $values): array
    {
        $errors = [];
        $nameLength = $this->stringLength($values['nom']);
        $contactLength = $this->stringLength($values['contact']);

        if ($values['nom'] === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif ($nameLength === null || $nameLength > 150) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 150 caractères.';
        }

        if (!in_array($values['type_client'], ClientModel::TYPES, true)) {
            $errors['type_client'] = 'Sélectionnez un type de client valide.';
        }

        if ($contactLength === null || $contactLength > 120) {
            $errors['contact'] = 'Le contact ne doit pas dépasser 120 caractères.';
        }

        return $errors;
    }

    /**
     * @param array{nom: string, type_client: string, contact: string} $values
     * @param array<string, string> $errors
     */
    private function renderForm(string $title, array $values, array $errors, ?int $clientId): void
    {
        $token = $this->session->get('client_csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('client_csrf_token', $token);
        }

        $this->app->render('clients/form', [
            'title' => $title,
            'values' => $values,
            'errors' => $errors,
            'clientId' => $clientId,
            'csrfToken' => $token,
            'clientTypes' => ClientModel::TYPES,
        ]);
    }

    /**
     * @param array<string, mixed> $client
     */
    private function renderDeleteConfirmation(array $client): void
    {
        $token = $this->session->get('client_csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('client_csrf_token', $token);
        }

        $this->app->render('clients/delete', [
            'client' => $client,
            'csrfToken' => $token,
            'referenceCount' => $this->clientModel->countReferences((int) $client['id_client']),
        ]);
    }

    /**
     * @param string|int $id
     * @return array<string, mixed>|null
     */
    private function findArchivedClient($id): ?array
    {
        $clientId = filter_var($id, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($clientId === false) {
            return null;
        }

        return $this->clientModel->findArchivedById((int) $clientId);
    }

    private function csrfToken(): string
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
        $data = $this->app->request()->data->getData();
        $submittedToken = $data['_csrf'] ?? null;
        $sessionToken = $this->session->get('client_csrf_token');

        return is_string($submittedToken)
            && is_string($sessionToken)
            && $submittedToken !== ''
            && hash_equals($sessionToken, $submittedToken);
    }

    /**
     * @param mixed $value
     */
    private function stringValue($value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    private function stringLength(string $value): ?int
    {
        $codePoints = preg_match_all('/./us', $value);
        $surrogatePairs = preg_match_all('/[\x{10000}-\x{10FFFF}]/u', $value);

        return $codePoints === false || $surrogatePairs === false
            ? null
            : $codePoints + $surrogatePairs;
    }
}