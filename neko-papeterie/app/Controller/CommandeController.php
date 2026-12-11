<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\CommandeModel;
use flight\Engine;
use flight\Session;

final class CommandeController
{
    private Engine $app;
    private CommandeModel $commandeModel;
    private Session $session;

    public function __construct(Engine $app, CommandeModel $commandeModel, Session $session)
    {
        $this->app = $app;
        $this->commandeModel = $commandeModel;
        $this->session = $session;
    }

    public function index(): void
    {
        $perPage = 10;
        $query = $this->app->request()->query;
        $search = $this->queryString($query['q'] ?? '');
        $status = $this->queryString($query['statut'] ?? '');
        if (!in_array($status, CommandeModel::STATUSES, true)) {
            $status = '';
        }
        $dateStart = $this->validDate($query['date_debut'] ?? '');
        $dateEnd = $this->validDate($query['date_fin'] ?? '');
        $filterError = '';
        if ($dateStart !== '' && $dateEnd !== '' && $dateStart > $dateEnd) {
            $dateStart = '';
            $dateEnd = '';
            $filterError = 'La date de début doit précéder ou être égale à la date de fin.';
        }
        $sort = CommandeModel::normalizeSort($this->queryString($query['sort'] ?? 'date'));
        $direction = strtoupper($this->queryString($query['direction'] ?? 'DESC')) === 'ASC'
            ? 'ASC'
            : 'DESC';
        $filters = [
            'q' => $search,
            'statut' => $status,
            'date_debut' => $dateStart,
            'date_fin' => $dateEnd,
        ];
        $criteria = $filters + ['sort' => $sort, 'direction' => $direction];
        $paginationQuery = http_build_query($criteria, '', '&', PHP_QUERY_RFC3986);
        $totalCommandes = $this->commandeModel->countAll($filters);
        $totalPages = max(1, (int) ceil($totalCommandes / $perPage));

        $requestedPage = $query['page'] ?? null;
        $validatedPage = is_scalar($requestedPage)
            ? filter_var((string) $requestedPage, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ])
            : false;
        $page = min($validatedPage === false ? 1 : $validatedPage, $totalPages);
        $offset = ($page - 1) * $perPage;
        $commandes = $this->commandeModel->paginate($perPage, $offset, $filters, $sort, $direction);

        $this->app->render('commandes/index', [
            'commandes' => $commandes,
            'totalCommandes' => $totalCommandes,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'pages' => range(max(1, $page - 2), min($totalPages, $page + 2)),
            'firstItem' => $totalCommandes === 0 ? 0 : $offset + 1,
            'lastItem' => min($offset + count($commandes), $totalCommandes),
            'filters' => $filters,
            'sort' => $sort,
            'direction' => $direction,
            'filterError' => $filterError,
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
     * @param mixed $value
     */
    private function validDate($value): string
    {
        $date = $this->queryString($value);
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date ? $date : '';
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $commandeId = $this->parseId($id);
        $commande = $commandeId === null ? null : $this->commandeModel->findById($commandeId);
        if ($commandeId === null || $commande === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        $this->app->render('commandes/show', [
            'commande' => $commande,
            'lignes' => $this->commandeModel->findLines($commandeId),
            'csrfToken' => $this->csrfToken(),
            'transitions' => CommandeModel::allowedTransitions((string) $commande['statut']),
            'hasAuthenticatedUser' => $this->isActiveSessionUser(),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function changeStatus($id): void
    {
        $commandeId = $this->parseId($id);
        $commande = $commandeId === null ? null : $this->commandeModel->findById($commandeId);
        if ($commandeId === null || $commande === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }

        $data = $this->app->request()->data->getData();
        $newStatus = $data['statut'] ?? null;
        if (!is_string($newStatus) || !in_array(
            $newStatus,
            CommandeModel::allowedTransitions((string) $commande['statut']),
            true
        )) {
            $this->app->halt(409, 'Cette transition de statut n’est pas autorisée.');
            return;
        }

        $actorId = $this->authenticatedUserId();
        if ($actorId === null || !$this->commandeModel->isActiveUser($actorId)) {
            $this->app->halt(403, 'Connectez-vous pour modifier le statut de la commande.');
            return;
        }

        if (!$this->commandeModel->changeStatus($commandeId, $newStatus, $actorId)) {
            $this->app->halt(409, 'La commande a changé; rechargez la page et réessayez.');
            return;
        }

        $this->app->redirect('/commandes/' . $commandeId);
    }

    /**
     * @param mixed $id
     */
    private function parseId($id): ?int
    {
        $validatedId = filter_var($id, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        return $validatedId === false ? null : (int) $validatedId;
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('commande_csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('commande_csrf_token', $token);
        }

        return $token;
    }

    private function hasValidCsrfToken(): bool
    {
        $data = $this->app->request()->data->getData();
        $submittedToken = $data['_csrf'] ?? null;
        $sessionToken = $this->session->get('commande_csrf_token');

        return is_string($submittedToken)
            && is_string($sessionToken)
            && $submittedToken !== ''
            && hash_equals($sessionToken, $submittedToken);
    }

    private function authenticatedUserId(): ?int
    {
        $userId = $this->session->get('user_id');
        if (!is_int($userId) && !is_string($userId)) {
            return null;
        }

        $validatedId = filter_var($userId, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        return $validatedId === false ? null : (int) $validatedId;
    }

    private function isActiveSessionUser(): bool
    {
        $userId = $this->authenticatedUserId();

        return $userId !== null && $this->commandeModel->isActiveUser($userId);
    }
}
