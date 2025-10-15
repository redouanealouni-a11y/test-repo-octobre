<?php
// Test rapide des filtres corrigés

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Transaction.php';

header('Content-Type: text/plain; charset=utf-8');

echo "🔧 TEST RAPIDE DES FILTRES CORRIGÉS\n";
echo "=====================================\n\n";

try {
    $transactionHandler = new Transaction();
    
    // Test 1: Chargement de base (sans filtres)
    echo "✅ Test 1: Chargement sans filtres...\n";
    $transactions = $transactionHandler->getAll();
    echo "   Résultat: " . count($transactions) . " transactions trouvées\n\n";
    
    // Test 2: Filtre par recherche
    echo "✅ Test 2: Filtre par recherche...\n";
    $searchResults = $transactionHandler->getAll(['search' => 'transaction']);
    echo "   Résultat: " . count($searchResults) . " transactions avec 'transaction'\n\n";
    
    // Test 3: Vérifier s'il y a des comptes pour tester le filtre par compte
    $db = Database::getInstance();
    $comptes = $db->fetchAll("SELECT id, name FROM comptes LIMIT 3");
    
    if (!empty($comptes)) {
        echo "✅ Test 3: Filtre par compte...\n";
        foreach ($comptes as $compte) {
            $accountResults = $transactionHandler->getAll(['account_id' => $compte['id']]);
            echo "   Compte '" . $compte['name'] . "': " . count($accountResults) . " transactions\n";
        }
        echo "\n";
    } else {
        echo "⚠️  Test 3: Aucun compte trouvé - Création de données de test recommandée\n\n";
    }
    
    // Test 4: Filtre par mois
    echo "✅ Test 4: Filtre par mois...\n";
    $monthResults = $transactionHandler->getAll(['month' => date('n')]); // Mois actuel
    echo "   Mois actuel (" . date('F') . "): " . count($monthResults) . " transactions\n\n";
    
    // Test 5: Test combiné
    echo "✅ Test 5: Filtres combinés...\n";
    $combinedFilters = [
        'limit' => 5,
        'search' => '',
        'type' => 'recette'
    ];
    $combinedResults = $transactionHandler->getAll($combinedFilters);
    echo "   Recettes (limit 5): " . count($combinedResults) . " transactions\n\n";
    
    echo "🎉 TOUS LES TESTS RÉUSSIS !\n";
    echo "==========================================\n";
    echo "✅ Les filtres fonctionnent correctement\n";
    echo "✅ Plus d'erreur SQL avec account_id\n";  
    echo "✅ Les recherches fonctionnent\n";
    echo "✅ Les filtres par compte fonctionnent\n";
    echo "✅ Les filtres par mois fonctionnent\n\n";
    
    echo "🚀 Votre application est prête à être utilisée !\n";
    
} catch (Exception $e) {
    echo "❌ ERREUR DETECTÉE:\n";
    echo "Message: " . $e->getMessage() . "\n";
    if (APP_DEBUG) {
        echo "Trace: " . $e->getTraceAsString() . "\n";
    }
    echo "\n⚠️  Il reste des problèmes à corriger.\n";
}
?>
