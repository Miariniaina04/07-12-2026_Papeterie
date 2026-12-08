<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;

final class ClientController
{
    private const CLIENT_TYPES = ['PARENT', 'ECOLE', 'ETABLISSEMENT', 'AUTRE'];

    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function index(): void
    {
        $perPage = 10;
        $totalClients = (int) $this->db->fetchField('SELECT COUNT(*) FROM client');
        $totalPages = max(1, (int) ceil($totalClients / $perPage));

        $requestedPage = $this->app->request()->query['page'];
        $validatedPage = is_scalar($requestedPage)
            ? filter_var((string) $requestedPage, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ])
            : false;
        $page = min($validatedPage === false ? 1 : $validatedPage, $totalPages);
        $offset = ($page - 1) * $perPage;

        $clients = $this->db->runQuery(
            'SELECT id_client, nom, type_client, contact
             FROM client
             ORDER BY nom COLLATE NOCASE ASC, id_client ASC
             LIMIT ? OFFSET ?',
            [$perPage, $offset]
        )->fetchAll(PDO::FETCH_ASSOC);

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
        ]);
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

        $this->db->runQuery(
            'INSERT INTO client (nom, type_client, contact) VALUES (?, ?, ?)',
            [$values['nom'], $values['type_client'], $values['contact'] === '' ? null : $values['contact']]
        );

        $id = (int) $this->db->lastInsertId();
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

        $this->db->runQuery(
            'UPDATE client SET nom = ?, type_client = ?, contact = ? WHERE id_client = ?',
            [
                $values['nom'],
                $values['type_client'],
                $values['contact'] === '' ? null : $values['contact'],
                (int) $client['id_client'],
            ]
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

        $linkedSales = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM vente WHERE id_client = ?',
            [(int) $client['id_client']]
        );
        if ($linkedSales > 0) {
            $this->app->halt(
                409,
                'Ce client ne peut pas être supprimé car il est associé à une ou plusieurs ventes.'
            );
            return;
        }

        $this->db->runQuery('DELETE FROM client WHERE id_client = ?', [(int) $client['id_client']]);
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

        $row = $this->db->runQuery(
            'SELECT id_client, nom, type_client, contact FROM client WHERE id_client = ?',
            [$clientId]
        )->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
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

        if (!in_array($values['type_client'], self::CLIENT_TYPES, true)) {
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
            'clientTypes' => self::CLIENT_TYPES,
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

        $linkedSales = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM vente WHERE id_client = ?',
            [(int) $client['id_client']]
        );

        $this->app->render('clients/delete', [
            'client' => $client,
            'csrfToken' => $token,
            'linkedSales' => $linkedSales,
        ]);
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
        $length = preg_match_all('/./us', $value);

        return $length === false ? null : $length;
    }
}