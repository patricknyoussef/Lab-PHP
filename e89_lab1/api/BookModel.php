<?php

/**
 * BookModel - Gestion du stockage des livres dans un fichier JSON
 * 
 * Cette classe fournit les opérations CRUD pour gérer les livres
 * stockés dans le fichier data/books.json
 */
class BookModel
{
    private string $dataFile;

    public function __construct()
    {
        // Le fichier JSON se trouve dans ../data/books.json par rapport à api/
        $this->dataFile = __DIR__ . '/../data/books.json';
        $this->ensureDataFileExists();
    }

    /**
     * Crée le fichier de données s'il n'existe pas encore
     */
    private function ensureDataFileExists(): void
    {
        $dir = dirname($this->dataFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if (!file_exists($this->dataFile)) {
            file_put_contents($this->dataFile, json_encode([], JSON_PRETTY_PRINT));
        }
    }

    /**
     * Lit tous les livres depuis le fichier JSON
     * 
     * @return array Liste des livres
     */
    private function readAll(): array
    {
        $content = file_get_contents($this->dataFile);
        $books = json_decode($content, true);
        return is_array($books) ? $books : [];
    }

    /**
     * Écrit tous les livres dans le fichier JSON
     * 
     * @param array $books Liste des livres à sauvegarder
     */
    private function writeAll(array $books): void
    {
        file_put_contents($this->dataFile, json_encode(array_values($books), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /**
     * Récupère tous les livres avec support du filtrage, recherche, tri et pagination
     * 
     * @param array $params Paramètres de requête (author, year, search, sort, order, page, limit)
     * @return array Tableau associatif avec 'books', 'total', 'page', 'limit', 'totalPages'
     */
    public function getAll(array $params = []): array
    {
        $books = $this->readAll();

        // --- Filtrage ---
        if (!empty($params['author'])) {
            $author = strtolower($params['author']);
            $books = array_filter($books, fn($b) => stripos($b['author'], $author) !== false);
        }

        if (!empty($params['year'])) {
            $year = (int) $params['year'];
            $books = array_filter($books, fn($b) => isset($b['year']) && (int) $b['year'] === $year);
        }

        // --- Recherche globale ---
        if (!empty($params['search'])) {
            $search = strtolower($params['search']);
            $books = array_filter($books, function ($b) use ($search) {
                return stripos($b['title'], $search) !== false
                    || stripos($b['author'], $search) !== false
                    || (isset($b['isbn']) && stripos($b['isbn'], $search) !== false);
            });
        }

        $books = array_values($books); // ré-indexer après filtrage

        // --- Tri ---
        if (!empty($params['sort'])) {
            $sortField = $params['sort'];
            $order = strtolower($params['order'] ?? 'asc');
            usort($books, function ($a, $b) use ($sortField, $order) {
                $valA = $a[$sortField] ?? '';
                $valB = $b[$sortField] ?? '';
                $cmp = is_numeric($valA) && is_numeric($valB)
                    ? $valA - $valB
                    : strcasecmp((string) $valA, (string) $valB);
                return $order === 'desc' ? -$cmp : $cmp;
            });
        }

        $total = count($books);

        // --- Pagination ---
        $page = max(1, (int) ($params['page'] ?? 1));
        $limit = max(1, (int) ($params['limit'] ?? $total));
        $totalPages = $limit > 0 ? (int) ceil($total / $limit) : 1;
        $offset = ($page - 1) * $limit;
        $books = array_slice($books, $offset, $limit);

        return [
            'books'      => $books,
            'total'      => $total,
            'page'       => $page,
            'limit'      => $limit,
            'totalPages' => $totalPages,
        ];
    }

    /**
     * Récupère un livre par son ID
     * 
     * @param int $id Identifiant du livre
     * @return array|null Le livre trouvé ou null
     */
    public function getById(int $id): ?array
    {
        $books = $this->readAll();
        foreach ($books as $book) {
            if ((int) $book['id'] === $id) {
                return $book;
            }
        }
        return null;
    }

    /**
     * Crée un nouveau livre
     * 
     * @param array $data Données du livre (title, author, isbn, year)
     * @return array Le livre créé avec son ID
     */
    public function create(array $data): array
    {
        $books = $this->readAll();

        // Générer l'ID : max existant + 1
        $maxId = 0;
        foreach ($books as $book) {
            if ((int) $book['id'] > $maxId) {
                $maxId = (int) $book['id'];
            }
        }

        $newBook = [
            'id'     => $maxId + 1,
            'title'  => $data['title'],
            'author' => $data['author'],
            'isbn'   => $data['isbn'] ?? null,
            'year'   => isset($data['year']) ? (int) $data['year'] : null,
        ];

        $books[] = $newBook;
        $this->writeAll($books);

        return $newBook;
    }

    /**
     * Met à jour un livre existant
     * 
     * @param int   $id   Identifiant du livre
     * @param array $data Données à mettre à jour
     * @return array|null Le livre mis à jour ou null si non trouvé
     */
    public function update(int $id, array $data): ?array
    {
        $books = $this->readAll();

        foreach ($books as &$book) {
            if ((int) $book['id'] === $id) {
                // On met à jour uniquement les champs fournis
                if (array_key_exists('title', $data))  $book['title']  = $data['title'];
                if (array_key_exists('author', $data)) $book['author'] = $data['author'];
                if (array_key_exists('isbn', $data))   $book['isbn']   = $data['isbn'];
                if (array_key_exists('year', $data))    $book['year']   = (int) $data['year'];

                $this->writeAll($books);
                return $book;
            }
        }

        return null;
    }

    /**
     * Supprime un livre par son ID
     * 
     * @param int $id Identifiant du livre
     * @return bool true si le livre a été supprimé, false sinon
     */
    public function delete(int $id): bool
    {
        $books = $this->readAll();
        $initialCount = count($books);

        $books = array_filter($books, fn($b) => (int) $b['id'] !== $id);

        if (count($books) === $initialCount) {
            return false; // Livre non trouvé
        }

        $this->writeAll($books);
        return true;
    }
}
