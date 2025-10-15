<?php

require_once __DIR__ . '/../config/database.php';

if (php_sapi_name() !== 'cli') {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: ' . ALLOWED_ORIGIN);
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    $db = Database::getInstance();
    $method = $_SERVER['REQUEST_METHOD'];
    $path = $_SERVER['PATH_INFO'] ?? '';

    // Parse input data
    $input = get_request_input();

    // GET /api/categories - Récupérer toutes les catégories
    if ($method === 'GET' && empty($path)) {
        $categories = $db->fetchAll(
            "SELECT * FROM categories WHERE is_active = TRUE ORDER BY name ASC"
        );

        jsonResponse([
            'success' => true,
            'data' => $categories,
            'count' => count($categories)
        ]);
    }

    // GET /api/categories?id={id} - Récupérer une catégorie par ID
    elseif ($method === 'GET' && !empty($_GET['id'])) {
        $id = $_GET['id'];
        $category = $db->fetchOne(
            "SELECT * FROM categories WHERE id = ? AND is_active = TRUE",
            [$id]
        );

        if (!$category) {
            handleError('Catégorie non trouvée', 404);
        }

        jsonResponse(['success' => true, 'data' => $category]);
    }

    // POST /api/categories - Créer une nouvelle catégorie
    elseif ($method === 'POST' && empty($path)) {
        if (empty($input) || !isset($input['name'])) {
            handleError('Nom de catégorie requis', 400);
        }

        $name = trim($input['name']);
        if (empty($name)) {
            handleError('Le nom de la catégorie ne peut pas être vide', 400);
        }

        // Vérifier si la catégorie existe déjà
        $existing = $db->fetchOne(
            "SELECT id FROM categories WHERE name = ? AND is_active = TRUE",
            [$name]
        );

        if ($existing) {
            handleError('Une catégorie avec ce nom existe déjà', 409);
        }

        try {
            $newCategory = $db->fetchOne(
                "INSERT INTO categories (name, description) VALUES (?, ?) RETURNING *",
                [$name, $input['description'] ?? '']
            );

            jsonResponse([
                'success' => true,
                'message' => 'Catégorie créée avec succès',
                'data' => $newCategory
            ], 201);

        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'duplicate key') !== false) {
                handleError('Une catégorie avec ce nom existe déjà', 409);
            }
            throw $e;
        }
    }

    // PUT /api/categories?id={id} - Mettre à jour une catégorie
    elseif ($method === 'PUT' && !empty($_GET['id'])) {
        $id = $_GET['id'];

        if (empty($input)) {
            handleError('Données manquantes', 400);
        }

        // Vérifier que la catégorie existe
        $category = $db->fetchOne(
            "SELECT * FROM categories WHERE id = ? AND is_active = TRUE",
            [$id]
        );

        if (!$category) {
            handleError('Catégorie non trouvée', 404);
        }

        $updates = [];
        $params = [];

        if (isset($input['name']) && !empty(trim($input['name']))) {
            // Vérifier l'unicité du nom
            $existing = $db->fetchOne(
                "SELECT id FROM categories WHERE name = ? AND id != ? AND is_active = TRUE",
                [$input['name'], $id]
            );

            if ($existing) {
                handleError('Une catégorie avec ce nom existe déjà', 409);
            }

            $updates[] = "name = ?";
            $params[] = $input['name'];
        }

        if (isset($input['description'])) {
            $updates[] = "description = ?";
            $params[] = $input['description'];
        }

        if (empty($updates)) {
            handleError('Aucune donnée à mettre à jour', 400);
        }

        $updates[] = "updated_at = CURRENT_TIMESTAMP";
        $params[] = $id;

        try {
            $updatedCategory = $db->fetchOne(
                "UPDATE categories SET " . implode(', ', $updates) . " WHERE id = ? RETURNING *",
                $params
            );

            jsonResponse([
                'success' => true,
                'message' => 'Catégorie mise à jour avec succès',
                'data' => $updatedCategory
            ]);

        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'duplicate key') !== false) {
                handleError('Une catégorie avec ce nom existe déjà', 409);
            }
            throw $e;
        }
    }

    // DELETE /api/categories?id={id} - Supprimer une catégorie
    elseif ($method === 'DELETE' && !empty($_GET['id'])) {
        $id = $_GET['id'];

        // Vérifier que la catégorie existe
        $category = $db->fetchOne(
            "SELECT * FROM categories WHERE id = ? AND is_active = TRUE",
            [$id]
        );

        if (!$category) {
            handleError('Catégorie non trouvée', 404);
        }

        // Vérifier qu'il n'y a pas de transactions liées
        $transactions = $db->fetchOne(
            "SELECT COUNT(*) as count FROM transactions WHERE category_id = ?",
            [$id]
        );

        if ($transactions['count'] > 0) {
            handleError('Impossible de supprimer une catégorie utilisée dans des transactions', 400);
        }

        // Soft delete
        $db->execute(
            "UPDATE categories SET is_active = FALSE, updated_at = CURRENT_TIMESTAMP WHERE id = ?",
            [$id]
        );

        jsonResponse([
            'success' => true,
            'message' => 'Catégorie supprimée avec succès'
        ]);
    } else {
        handleError('Endpoint non trouvé', 404);
    }

} catch (Exception $e) {
    handleError($e->getMessage(), 500);
}
