<?php

/**
 * Point d'entrée de l'API REST de gestion de livres
 * 
 * Ce fichier parse l'URL pour extraire l'ID du livre,
 * instancie le contrôleur et gère les erreurs globales.
 * 
 * Usage avec le serveur PHP intégré :
 *   cd api
 *   php -S localhost:8000
 * 
 * Routes :
 *   GET    /index.php       → Liste tous les livres
 *   GET    /index.php/1     → Récupère le livre #1
 *   POST   /index.php       → Crée un nouveau livre
 *   PUT    /index.php/1     → Met à jour le livre #1
 *   DELETE /index.php/1     → Supprime le livre #1
 */

// Définir les headers pour une API JSON
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Gérer les requêtes preflight CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/BookController.php';

try {
    // Extraire l'ID depuis PATH_INFO
    // Exemples :
    //   /index.php      → PATH_INFO absent → $id = null
    //   /index.php/1    → PATH_INFO = "/1" → $id = 1
    $id = null;

    if (isset($_SERVER['PATH_INFO'])) {
        $pathInfo = trim($_SERVER['PATH_INFO'], '/');
        if ($pathInfo !== '' && is_numeric($pathInfo)) {
            $id = (int) $pathInfo;
        }
    }

    // Instancier le contrôleur et traiter la requête
    $controller = new BookController();
    $controller->handleRequest($id);

} catch (Exception $e) {
    // Gestion des erreurs globales
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error',
        'error' => $e->getMessage(),
    ], JSON_PRETTY_PRINT);
}
