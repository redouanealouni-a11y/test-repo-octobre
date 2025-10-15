<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Transaction.php';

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
    $transactionHandler = new Transaction();
    $method = $_SERVER['REQUEST_METHOD'];

    // Determine the requested path, prioritizing a simple `action` parameter for reliability
    $path = $_SERVER['PATH_INFO'] ?? '';
    if (empty($path) && !empty($_GET['action'])) {
        $path = '/' . $_GET['action'];
    }

    // Parse input data
    $input = get_request_input();

    // --- Route based on method and path ---

    // GET /api/transactions/stats
    if ($method === 'GET' && $path === '/stats') {
        $stats = $transactionHandler->getStats();
        jsonResponse(['success' => true, 'data' => $stats]);
    }

    // This block must come before the general 'GET' for the root,
    // to ensure specific actions are handled first.
    // GET /api/transactions?id={id} - Get a single transaction
    elseif ($method === 'GET' && !empty($_GET['id'])) {
        $id = $_GET['id'];
        $transaction = $transactionHandler->getById($id);
        if (!$transaction) {
            handleError('Transaction non trouvée', 404);
        }
        jsonResponse(['success' => true, 'data' => $transaction]);
    }

    // This block must come before the general 'GET' for the root,
    // to ensure specific actions are handled first.
    // GET /api/transactions?id={id} - Get a single transaction
    elseif ($method === 'GET' && !empty($_GET['id'])) {
        $id = $_GET['id'];
        $transaction = $transactionHandler->getById($id);
        if (!$transaction) {
            handleError('Transaction non trouvée', 404);
        }
        jsonResponse(['success' => true, 'data' => $transaction]);
    }

    // GET /api/transactions - Get all transactions (with filters)
    elseif ($method === 'GET' && empty($path)) {
        $filters = [
            'limit'       => $_GET['limit'] ?? 50,
            'search'      => $_GET['search'] ?? '',
            'type'        => $_GET['type'] ?? '',
            'account_id'  => $_GET['account_id'] ?? '',
            'tiers_id'    => $_GET['tiers_id'] ?? '',
            'category_id' => $_GET['category_id'] ?? '',
            'month'       => $_GET['month'] ?? '',
            'date_from'   => $_GET['date_from'] ?? '',
            'date_to'     => $_GET['date_to'] ?? ''
        ];
        $transactions = $transactionHandler->getAll($filters);
        jsonResponse(['success' => true, 'data' => $transactions, 'count' => count($transactions)]);
    }

    // POST /api/transactions
    elseif ($method === 'POST' && empty($path)) {
        $newTransaction = $transactionHandler->create($input);
        jsonResponse(['success' => true, 'message' => 'Transaction créée avec succès', 'data' => $newTransaction], 201);
    }

    // PUT /api/transactions?id={id} - Update a transaction
    elseif ($method === 'PUT' && !empty($_GET['id'])) {
        $id = $_GET['id'];
        $updatedTransaction = $transactionHandler->update($id, $input);
        jsonResponse(['success' => true, 'message' => 'Transaction mise à jour avec succès', 'data' => $updatedTransaction]);
    }

    // DELETE /api/transactions?id={id} - Delete a transaction
    elseif ($method === 'DELETE' && !empty($_GET['id'])) {
        $id = $_GET['id'];
        $transactionHandler->delete($id);
        jsonResponse(['success' => true, 'message' => 'Transaction supprimée avec succès']);
    }

    // POST /api/transactions/transfer
    elseif ($method === 'POST' && $path === '/transfer') {
        $result = $transactionHandler->createTransfer(
            $input['from_account_id'] ?? null,
            $input['to_account_id'] ?? null,
            $input['amount'] ?? null,
            $input['description'] ?? 'Virement de fonds'
        );
        jsonResponse(['success' => true, 'message' => 'Virement effectué avec succès', 'data' => $result], 201);
    }

    // DELETE /api/transactions/{id}
    elseif ($method === 'DELETE' && preg_match('/^\/([0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12})$/', $path, $matches)) {
        $id = $matches[1];
        $transactionHandler->delete($id);
        jsonResponse(['success' => true, 'message' => 'Transaction supprimée avec succès']);
    }

    // GET /api/transactions?id={id} - Get a single transaction
    elseif ($method === 'GET' && !empty($_GET['id'])) {
        $id = $_GET['id'];
        $transaction = $transactionHandler->getById($id);
        if (!$transaction) {
            handleError('Transaction non trouvée', 404);
        }
        jsonResponse(['success' => true, 'data' => $transaction]);
    }

    // PUT /api/transactions/{id}
    elseif ($method === 'PUT' && preg_match('/^\/([0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12})$/', $path, $matches)) {
        $id = $matches[1];
        $updatedTransaction = $transactionHandler->update($id, $input);
        jsonResponse(['success' => true, 'message' => 'Transaction mise à jour avec succès', 'data' => $updatedTransaction]);
    }

    // No route matched
    else {
        handleError('Endpoint non trouvé', 404);
    }

} catch (Exception $e) {
    error_log("Erreur API transactions: " . $e->getMessage());
    handleError($e->getMessage(), 500);
}
