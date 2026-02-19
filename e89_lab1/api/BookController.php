<?php

require_once __DIR__ . '/BookModel.php';

/**
 * BookController - Gestion des requêtes HTTP pour les livres
 * 
 * Cette classe route les requêtes vers les bonnes méthodes
 * et gère la validation des données entrantes.
 */
class BookController
{
    private BookModel $model;

    public function __construct()
    {
        $this->model = new BookModel();
    }

    /**
     * Point d'entrée principal : route la requête selon la méthode HTTP
     * 
     * @param int|null $id Identifiant du livre (null pour les routes de collection)
     */
    public function handleRequest(?int $id = null): void
    {
        $method = $_SERVER['REQUEST_METHOD'];

        switch ($method) {
            case 'GET':
                if ($id !== null) {
                    $this->show($id);
                } else {
                    $this->index();
                }
                break;

            case 'POST':
                $this->store();
                break;

            case 'PUT':
                if ($id !== null) {
                    $this->update($id);
                } else {
                    $this->sendResponse(400, false, 'Book ID is required for update');
                }
                break;

            case 'DELETE':
                if ($id !== null) {
                    $this->destroy($id);
                } else {
                    $this->sendResponse(400, false, 'Book ID is required for delete');
                }
                break;

            default:
                $this->sendResponse(405, false, 'Method not allowed');
                break;
        }
    }

    // ──────────────────────────────────────────────
    //  Actions CRUD
    // ──────────────────────────────────────────────

    /**
     * GET /api/books — Récupérer tous les livres
     * Supporte : ?author=, ?year=, ?search=, ?sort=&order=, ?page=&limit=
     */
    private function index(): void
    {
        $params = $_GET;
        $result = $this->model->getAll($params);

        $response = [
            'success' => true,
            'data' => $result['books'],
            'message' => 'Books retrieved successfully',
        ];

        // Ajouter les infos de pagination si demandé
        if (isset($params['page']) || isset($params['limit'])) {
            $response['pagination'] = [
                'total' => $result['total'],
                'page' => $result['page'],
                'limit' => $result['limit'],
                'totalPages' => $result['totalPages'],
            ];
        }

        $this->sendResponse(200, true, 'Books retrieved successfully', $response);
    }

    /**
     * GET /api/books/{id} — Récupérer un livre spécifique
     */
    private function show(int $id): void
    {
        $book = $this->model->getById($id);

        if ($book === null) {
            $this->sendResponse(404, false, 'Book not found');
            return;
        }

        $this->sendResponse(200, true, 'Book retrieved successfully', [
            'success' => true,
            'data' => $book,
            'message' => 'Book retrieved successfully',
        ]);
    }

    /**
     * POST /api/books — Créer un nouveau livre
     */
    private function store(): void
    {
        $data = $this->getRequestBody();

        // Validation
        $errors = $this->validate($data, false);
        if (!empty($errors)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $errors,
            ]);
            return;
        }

        $book = $this->model->create($data);

        $this->sendResponse(201, true, 'Book created successfully', [
            'success' => true,
            'data' => $book,
            'message' => 'Book created successfully',
        ]);
    }

    /**
     * PUT /api/books/{id} — Mettre à jour un livre existant
     */
    private function update(int $id): void
    {
        // Vérifier que le livre existe
        $existing = $this->model->getById($id);
        if ($existing === null) {
            $this->sendResponse(404, false, 'Book not found');
            return;
        }

        $data = $this->getRequestBody();

        // Validation (mode update : champs optionnels)
        $errors = $this->validate($data, true);
        if (!empty($errors)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $errors,
            ]);
            return;
        }

        $book = $this->model->update($id, $data);

        $this->sendResponse(200, true, 'Book updated successfully', [
            'success' => true,
            'data' => $book,
            'message' => 'Book updated successfully',
        ]);
    }

    /**
     * DELETE /api/books/{id} — Supprimer un livre
     */
    private function destroy(int $id): void
    {
        $deleted = $this->model->delete($id);

        if (!$deleted) {
            $this->sendResponse(404, false, 'Book not found');
            return;
        }

        $this->sendResponse(200, true, 'Book deleted successfully');
    }

    // ──────────────────────────────────────────────
    //  Helpers
    // ──────────────────────────────────────────────

    /**
     * Lit et décode le corps de la requête JSON
     * 
     * @return array Données décodées
     */
    private function getRequestBody(): array
    {
        $body = file_get_contents('php://input');
        $data = json_decode($body, true);
        return is_array($data) ? $data : [];
    }

    /**
     * Valide les données d'un livre
     * 
     * @param array $data     Données à valider
     * @param bool  $isUpdate true si c'est une mise à jour (champs optionnels)
     * @return array Tableau d'erreurs (vide si tout est valide)
     */
    private function validate(array $data, bool $isUpdate = false): array
    {
        $errors = [];

        // Title : obligatoire à la création
        if (!$isUpdate) {
            if (!isset($data['title']) || trim($data['title']) === '') {
                $errors['title'] = 'Title is required';
            }
        } else {
            if (array_key_exists('title', $data) && trim($data['title']) === '') {
                $errors['title'] = 'Title cannot be empty';
            }
        }

        // Author : obligatoire à la création
        if (!$isUpdate) {
            if (!isset($data['author']) || trim($data['author']) === '') {
                $errors['author'] = 'Author is required';
            }
        } else {
            if (array_key_exists('author', $data) && trim($data['author']) === '') {
                $errors['author'] = 'Author cannot be empty';
            }
        }

        // ISBN : optionnel, 10-17 caractères (chiffres et tirets)
        if (isset($data['isbn']) && $data['isbn'] !== '' && $data['isbn'] !== null) {
            $isbn = $data['isbn'];
            if (!preg_match('/^[0-9\-]{10,17}$/', $isbn)) {
                $errors['isbn'] = 'ISBN must be 10-17 characters containing only digits and dashes';
            }
        }

        // Year : optionnel, entre 1000 et l'année actuelle
        if (isset($data['year']) && $data['year'] !== '' && $data['year'] !== null) {
            $year = (int) $data['year'];
            $currentYear = (int) date('Y');
            if ($year < 1000 || $year > $currentYear) {
                $errors['year'] = "Year must be between 1000 and $currentYear";
            }
        }

        return $errors;
    }

    /**
     * Envoie une réponse JSON
     * 
     * @param int         $statusCode Code HTTP
     * @param bool        $success    Indicateur de succès
     * @param string      $message    Message descriptif
     * @param array|null  $response   Réponse personnalisée (écrase le format par défaut)
     */
    private function sendResponse(int $statusCode, bool $success, string $message, ?array $response = null): void
    {
        http_response_code($statusCode);

        if ($response !== null) {
            echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode([
                'success' => $success,
                'message' => $message,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
    }
}
