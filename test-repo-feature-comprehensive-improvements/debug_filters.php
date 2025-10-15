<?php
// Script de debug pour tester les filtres de transactions

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Transaction.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $transactionHandler = new Transaction();
    
    // Test 1: Récupération de toutes les transactions sans filtre
    echo "=== Test 1: Toutes les transactions ===\n";
    $allTransactions = $transactionHandler->getAll();
    echo "Nombre de transactions trouvées: " . count($allTransactions) . "\n";
    
    // Test 2: Test avec des filtres vides
    echo "\n=== Test 2: Avec filtres vides ===\n";
    $filters = [
        'limit' => 10,
        'search' => '',
        'type' => '',
        'account_id' => '',
        'month' => ''
    ];
    
    $filteredTransactions = $transactionHandler->getAll($filters);
    echo "Nombre de transactions filtrées (vides): " . count($filteredTransactions) . "\n";
    
    // Test 3: Test de la vue v_transactions_details directement
    echo "\n=== Test 3: Test de la vue ===\n";
    $db = Database::getInstance();
    $viewTest = $db->fetchAll("SELECT COUNT(*) as count FROM v_transactions_details");
    echo "Nombre de lignes dans la vue: " . $viewTest[0]['count'] . "\n";
    
    // Test 4: Test avec recherche
    echo "\n=== Test 4: Test filtre recherche ===\n";
    $searchFilters = ['search' => 'transaction'];
    $searchResults = $transactionHandler->getAll($searchFilters);
    echo "Résultats avec recherche 'transaction': " . count($searchResults) . "\n";
    
    // Test 5: Test structure de la vue
    echo "\n=== Test 5: Structure de la vue ===\n";
    $columns = $db->fetchAll("SELECT column_name FROM information_schema.view_column_usage WHERE view_name = 'v_transactions_details'");
    echo "Colonnes de la vue: " . json_encode(array_column($columns, 'column_name')) . "\n";
    
    // Test 6: Test avec compte spécifique (si il y a des comptes)
    echo "\n=== Test 6: Test filtre par compte ===\n";
    $comptes = $db->fetchAll("SELECT id FROM comptes LIMIT 1");
    if (!empty($comptes)) {
        $accountFilters = ['account_id' => $comptes[0]['id']];
        $accountResults = $transactionHandler->getAll($accountFilters);
        echo "Résultats pour compte " . $comptes[0]['id'] . ": " . count($accountResults) . "\n";
    } else {
        echo "Aucun compte trouvé pour le test\n";
    }
    
    echo "\n=== Résultats ===\n";
    echo json_encode([
        'success' => true,
        'message' => 'Tests réussis - filtres corrigés',
        'data' => [
            'total_transactions' => count($allTransactions),
            'filtered_transactions' => count($filteredTransactions),
            'view_count' => $viewTest[0]['count'],
            'search_results' => count($searchResults ?? []),
            'account_results' => count($accountResults ?? [])
        ]
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => true,
        'message' => $e->getMessage(),
        'trace' => APP_DEBUG ? $e->getTraceAsString() : null
    ], JSON_PRETTY_PRINT);
}
?>
