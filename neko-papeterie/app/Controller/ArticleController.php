<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\ArticleModel;
use flight\Engine;
use flight\Session;

final class ArticleController
{
    /** @var Engine */
    private $app;

    private ArticleModel $articleModel;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, ArticleModel $articleModel, Session $session)
    {
        $this->app = $app;
        $this->articleModel = $articleModel;
        $this->session = $session;
    }

    public function index(): void
    {
        $perPage = 10;
        $query = $this->app->request()->query;
        $search = $this->queryString($query['q'] ?? '');
        $category = $this->queryString($query['categorie'] ?? '');
        if ($category !== '' && (
            filter_var($category, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
            || !$this->articleModel->categoryExists((int) $category)
        )) {
            $category = '';
        }
        $sort = ArticleModel::normalizeSort($this->queryString($query['sort'] ?? 'libelle'));
        $direction = strtoupper($this->queryString($query['direction'] ?? 'ASC')) === 'DESC'
            ? 'DESC'
            : 'ASC';
        $filters = ['q' => $search, 'categorie' => $category];
        $criteria = ['q' => $search, 'categorie' => $category, 'sort' => $sort, 'direction' => $direction];
        $paginationQuery = http_build_query($criteria, '', '&', PHP_QUERY_RFC3986);

        $totalArticles = $this->articleModel->countAll($filters);
        $totalPages = max(1, (int) ceil($totalArticles / $perPage));

        $requestedPage = $query['page'] ?? null;
        $validatedPage = is_scalar($requestedPage)
            ? filter_var((string) $requestedPage, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ])
            : false;
        $page = min($validatedPage === false ? 1 : $validatedPage, $totalPages);
        $offset = ($page - 1) * $perPage;

        $articles = $this->articleModel->paginate($perPage, $offset, $filters, $sort, $direction);

        $firstPageLink = max(1, $page - 2);
        $lastPageLink = min($totalPages, $page + 2);

        $this->app->render('articles/index', [
            'articles' => $articles,
            'categories' => $this->articleModel->findAllCategories(),
            'totalArticles' => $totalArticles,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'pages' => range($firstPageLink, $lastPageLink),
            'firstItem' => $totalArticles === 0 ? 0 : $offset + 1,
            'lastItem' => min($offset + count($articles), $totalArticles),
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
        $article = $this->findArticle($id);
        if ($article === null) {
            $this->app->halt(404, 'Article introuvable.');
            return;
        }

        $this->app->render('articles/show', ['article' => $article]);
    }

    public function create(): void
    {
        $this->renderForm('Nouvel article', [
            'libelle' => '',
            'prix_ariary' => '',
            'stock' => '0',
            'est_pack' => '0',
            'id_categorie' => '',
        ], [], null);
    }

    public function store(): void
    {
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
            return;
        }

        $values = $this->readFormValues();
        $errors = $this->validateArticle($values);
        if ($errors !== []) {
            $this->renderForm('Nouvel article', $values, $errors, null);
            return;
        }

        $articleId = $this->articleModel->create(
            $values['libelle'],
            (int) $values['prix_ariary'],
            $values['est_pack'] === '1',
            (int) $values['id_categorie'],
            (int) $values['stock']
        );

        $this->app->redirect('/articles/' . $articleId);
    }

    /**
     * @param string|int $id
     */
    public function edit($id): void
    {
        $article = $this->findArticle($id);
        if ($article === null) {
            $this->app->halt(404, 'Article introuvable.');
            return;
        }

        $this->renderForm('Modifier l’article', [
            'libelle' => (string) $article['libelle'],
            'prix_ariary' => (string) $article['prix_ariary'],
            'stock' => (string) $article['quantite_disponible'],
            'est_pack' => (string) $article['est_pack'],
            'id_categorie' => (string) $article['id_categorie'],
        ], [], (int) $article['id_article']);
    }

    /**
     * @param string|int $id
     */
    public function update($id): void
    {
        $article = $this->findArticle($id);
        if ($article === null) {
            $this->app->halt(404, 'Article introuvable.');
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez le formulaire.');
            return;
        }

        $values = $this->readFormValues();
        $errors = $this->validateArticle($values, (int) $article['id_article']);
        if ($errors !== []) {
            $this->renderForm(
                'Modifier l’article',
                $values,
                $errors,
                (int) $article['id_article']
            );
            return;
        }

        $this->articleModel->update(
            (int) $article['id_article'],
            $values['libelle'],
            (int) $values['prix_ariary'],
            $values['est_pack'] === '1',
            (int) $values['id_categorie'],
            (int) $values['stock']
        );

        $this->app->redirect('/articles/' . (int) $article['id_article']);
    }

    /**
     * @param string|int $id
     */
    public function confirmDelete($id): void
    {
        $article = $this->findArticle($id);
        if ($article === null) {
            $this->app->halt(404, 'Article introuvable.');
            return;
        }

        $this->renderDeleteConfirmation($article);
    }

    public function archived(): void
    {
        $records = [];
        foreach ($this->articleModel->paginateArchived() as $article) {
            $id = (int) $article['id_article'];
            $records[] = [
                'id' => $id,
                'name' => (string) $article['libelle'],
                'deleted_at' => (string) $article['deleted_at'],
                'referenceCount' => $this->articleModel->countReferences($id),
            ];
        }

        $this->app->render('archived/index', [
            'title' => 'Articles archivés',
            'entityLabel' => 'article',
            'records' => $records,
            'archiveUrl' => '/articles/archived',
            'purgeUrlPrefix' => '/articles/',
            'restoreUrlPrefix' => '/articles/',
            'csrfToken' => $this->csrfToken(),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function confirmPurge($id): void
    {
        $article = $this->findArchivedArticle($id);
        if ($article === null) {
            $this->app->halt(404, 'Article archivé introuvable.');
            return;
        }

        $this->app->render('archived/purge', [
            'entityLabel' => 'article',
            'recordName' => (string) $article['libelle'],
            'referenceCount' => $this->articleModel->countReferences((int) $article['id_article']),
            'csrfToken' => $this->csrfToken(),
            'actionUrl' => '/articles/' . (int) $article['id_article'] . '/purge',
            'cancelUrl' => '/articles/archived',
        ]);
    }

    /**
     * @param string|int $id
     */
    public function purge($id): void
    {
        $article = $this->findArchivedArticle($id);
        if ($article === null) {
            $this->app->halt(404, 'Article archivé introuvable.');
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }
        if (!$this->articleModel->purge((int) $article['id_article'])) {
            $this->app->halt(
                409,
                'Purge impossible : des ventes, commandes, listes, mouvements ou compositions utilisent encore cet article.'
            );
            return;
        }

        $this->app->redirect('/articles/archived');
    }

    /**
     * @param string|int $id
     */
    public function restore($id): void
    {
        $article = $this->findArchivedArticle($id);
        if ($article === null) {
            $this->app->halt(404, 'Article archivé introuvable.');
            return;
        }
        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }
        if (!$this->articleModel->restore((int) $article['id_article'])) {
            $this->app->halt(409, 'Cet article n’a pas pu être restauré.');
            return;
        }

        $this->app->redirect('/articles/' . (int) $article['id_article']);
    }

    /**
     * @param string|int $id
     */
    public function destroy($id): void
    {
        $article = $this->findArticle($id);
        if ($article === null) {
            $this->app->halt(404, 'Article introuvable.');
            return;
        }

        if (!$this->hasValidCsrfToken()) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Rechargez la page.');
            return;
        }

        if (!$this->articleModel->archive((int) $article['id_article'])) {
            $this->app->halt(409, 'Cet article est déjà archivé ou ne peut pas être archivé.');
            return;
        }

        $this->app->redirect('/articles');
    }

    /**
     * @param string|int $id
     * @return array<string, mixed>|null
     */
    private function findArticle($id): ?array
    {
        $articleId = filter_var($id, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($articleId === false) {
            return null;
        }

        return $this->articleModel->findById((int) $articleId);
    }

    /**
     * @param string|int $id
     * @return array<string, mixed>|null
     */
    private function findArchivedArticle($id): ?array
    {
        $articleId = filter_var($id, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($articleId === false) {
            return null;
        }

        return $this->articleModel->findArchivedById((int) $articleId);
    }

    /**
     * @return array{libelle: string, prix_ariary: string, stock: string, est_pack: string, id_categorie: string}
     */
    private function readFormValues(): array
    {
        $data = $this->app->request()->data->getData();

        return [
            'libelle' => $this->stringValue($data['libelle'] ?? null),
            'prix_ariary' => $this->stringValue($data['prix_ariary'] ?? null),
            'stock' => $this->stringValue($data['stock'] ?? null),
            'est_pack' => $this->stringValue($data['est_pack'] ?? null),
            'id_categorie' => $this->stringValue($data['id_categorie'] ?? null),
        ];
    }

    /**
     * @param array{libelle: string, prix_ariary: string, stock: string, est_pack: string, id_categorie: string} $values
     * @return array<string, string>
     */
    private function validateArticle(array $values, ?int $articleId = null): array
    {
        $errors = [];
        $labelLength = $this->stringLength($values['libelle']);

        if ($values['libelle'] === '') {
            $errors['libelle'] = 'Le libellé est obligatoire.';
        } elseif ($labelLength === null || $labelLength > 120) {
            $errors['libelle'] = 'Le libellé ne doit pas dépasser 120 caractères.';
        } else {
            if ($this->articleModel->countWithLabel($values['libelle'], $articleId) > 0) {
                $errors['libelle'] = 'Un article avec ce libellé existe déjà.';
            }
        }

        $price = filter_var($values['prix_ariary'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0],
        ]);
        if ($price === false) {
            $errors['prix_ariary'] = 'Le prix doit être un nombre entier positif ou nul en Ariary.';
        }

        if (!in_array($values['est_pack'], ['0', '1'], true)) {
            $errors['est_pack'] = 'Choisissez si l’article est un pack.';
        }

        if ($values['est_pack'] === '0') {
            $stock = filter_var($values['stock'], FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 0],
            ]);
            if ($stock === false) {
                $errors['stock'] = 'Le stock doit être un nombre entier positif ou nul.';
            }
        }

        if ($articleId !== null) {
            $currentType = $this->articleModel->findPackFlag($articleId);
            if ($currentType === null || $currentType !== (int) $values['est_pack']) {
                $errors['est_pack'] = 'Le type article/pack ne peut pas être modifié après sa création.';
            }
        }

        $categoryId = filter_var($values['id_categorie'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($categoryId === false || !$this->articleModel->categoryExists((int) $categoryId)) {
            $errors['id_categorie'] = 'Sélectionnez une catégorie valide.';
        }

        return $errors;
    }

    /**
     * @param array{libelle: string, prix_ariary: string, stock: string, est_pack: string, id_categorie: string} $values
     * @param array<string, string> $errors
     */
    private function renderForm(string $title, array $values, array $errors, ?int $articleId): void
    {
        $token = $this->csrfToken();
        $this->app->render('articles/form', [
            'title' => $title,
            'values' => $values,
            'errors' => $errors,
            'articleId' => $articleId,
            'csrfToken' => $token,
            'categories' => $this->articleModel->findAllCategories(),
            'isEdit' => $articleId !== null,
        ]);
    }

    /**
     * @param array<string, mixed> $article
     */
    private function renderDeleteConfirmation(array $article): void
    {
        $this->app->render('articles/delete', [
            'article' => $article,
            'csrfToken' => $this->csrfToken(),
            'references' => $this->countReferences((int) $article['id_article']),
        ]);
    }

    private function countReferences(int $articleId): int
    {
        return $this->articleModel->countReferences($articleId);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('article_csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('article_csrf_token', $token);
        }

        return $token;
    }

    private function hasValidCsrfToken(): bool
    {
        $data = $this->app->request()->data->getData();
        $submittedToken = $data['_csrf'] ?? null;
        $sessionToken = $this->session->get('article_csrf_token');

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
