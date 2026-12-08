<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;

final class ArticleController
{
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
        $totalArticles = (int) $this->db->fetchField('SELECT COUNT(*) FROM article');
        $totalPages = max(1, (int) ceil($totalArticles / $perPage));

        $requestedPage = $this->app->request()->query['page'];
        $validatedPage = is_scalar($requestedPage)
            ? filter_var((string) $requestedPage, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ])
            : false;
        $page = min($validatedPage === false ? 1 : $validatedPage, $totalPages);
        $offset = ($page - 1) * $perPage;

        $articles = $this->db->runQuery(
            'SELECT a.id_article, a.libelle, a.prix_ariary, a.est_pack, c.libelle AS categorie
             FROM article a
             JOIN categorie c ON c.id_categorie = a.id_categorie
             ORDER BY a.libelle COLLATE NOCASE ASC, a.id_article ASC
             LIMIT ? OFFSET ?',
            [$perPage, $offset]
        )->fetchAll(PDO::FETCH_ASSOC);

        $firstPageLink = max(1, $page - 2);
        $lastPageLink = min($totalPages, $page + 2);

        $this->app->render('articles/index', [
            'articles' => $articles,
            'totalArticles' => $totalArticles,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'pages' => range($firstPageLink, $lastPageLink),
            'firstItem' => $totalArticles === 0 ? 0 : $offset + 1,
            'lastItem' => min($offset + count($articles), $totalArticles),
        ]);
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

        $this->db->runQuery(
            'INSERT INTO article (libelle, prix_ariary, est_pack, id_categorie) VALUES (?, ?, ?, ?)',
            [
                $values['libelle'],
                (int) $values['prix_ariary'],
                (int) $values['est_pack'],
                (int) $values['id_categorie'],
            ]
        );

        $this->app->redirect('/articles/' . (int) $this->db->lastInsertId());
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

        $this->db->runQuery(
            'UPDATE article
             SET libelle = ?, prix_ariary = ?, est_pack = ?, id_categorie = ?
             WHERE id_article = ?',
            [
                $values['libelle'],
                (int) $values['prix_ariary'],
                (int) $values['est_pack'],
                (int) $values['id_categorie'],
                (int) $article['id_article'],
            ]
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

        if ($this->countReferences((int) $article['id_article']) > 0) {
            $this->app->halt(
                409,
                'Cet article ne peut pas être supprimé car il est utilisé dans des ventes, commandes ou listes.'
            );
            return;
        }

        $this->db->runQuery(
            'DELETE FROM article WHERE id_article = ?',
            [(int) $article['id_article']]
        );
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

        $row = $this->db->runQuery(
            'SELECT a.id_article, a.libelle, a.prix_ariary, a.est_pack, a.id_categorie,
                    c.libelle AS categorie
             FROM article a
             JOIN categorie c ON c.id_categorie = a.id_categorie
             WHERE a.id_article = ?',
            [$articleId]
        )->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    /**
     * @return array{libelle: string, prix_ariary: string, est_pack: string, id_categorie: string}
     */
    private function readFormValues(): array
    {
        $data = $this->app->request()->data->getData();

        return [
            'libelle' => $this->stringValue($data['libelle'] ?? null),
            'prix_ariary' => $this->stringValue($data['prix_ariary'] ?? null),
            'est_pack' => $this->stringValue($data['est_pack'] ?? null),
            'id_categorie' => $this->stringValue($data['id_categorie'] ?? null),
        ];
    }

    /**
     * @param array{libelle: string, prix_ariary: string, est_pack: string, id_categorie: string} $values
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
            $sql = 'SELECT COUNT(*) FROM article WHERE libelle = ?';
            $params = [$values['libelle']];
            if ($articleId !== null) {
                $sql .= ' AND id_article <> ?';
                $params[] = $articleId;
            }
            if ((int) $this->db->fetchField($sql, $params) > 0) {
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

        $categoryId = filter_var($values['id_categorie'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($categoryId === false
            || (int) $this->db->fetchField(
                'SELECT COUNT(*) FROM categorie WHERE id_categorie = ?',
                [$categoryId]
            ) !== 1
        ) {
            $errors['id_categorie'] = 'Sélectionnez une catégorie valide.';
        }

        return $errors;
    }

    /**
     * @param array{libelle: string, prix_ariary: string, est_pack: string, id_categorie: string} $values
     * @param array<string, string> $errors
     */
    private function renderForm(string $title, array $values, array $errors, ?int $articleId): void
    {
        $token = $this->csrfToken();
        $categories = $this->db->runQuery(
            'SELECT id_categorie, libelle FROM categorie ORDER BY libelle COLLATE NOCASE'
        )->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('articles/form', [
            'title' => $title,
            'values' => $values,
            'errors' => $errors,
            'articleId' => $articleId,
            'csrfToken' => $token,
            'categories' => $categories,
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
        return (int) $this->db->fetchField(
            'SELECT
                (SELECT COUNT(*) FROM historique_prix_article WHERE id_article = ?)
              + (SELECT COUNT(*) FROM composition_pack WHERE id_pack = ? OR id_article_composant = ?)
              + (SELECT COUNT(*) FROM ligne_vente WHERE id_article = ?)
              + (SELECT COUNT(*) FROM liste_fourniture WHERE id_article = ?)
              + (SELECT COUNT(*) FROM ligne_commande WHERE id_article = ?)',
            [$articleId, $articleId, $articleId, $articleId, $articleId, $articleId]
        );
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
        $length = preg_match_all('/./us', $value);

        return $length === false ? null : $length;
    }
}
