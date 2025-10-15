<?php
// Script pour corriger la vue v_transactions_details

require_once __DIR__ . '/config/database.php';

header('Content-Type: text/plain; charset=utf-8');

try {
    $db = Database::getInstance();
    
    echo "🔧 CORRECTION DE LA VUE v_transactions_details\n";
    echo "==============================================\n\n";
    
    // 1. Supprimer l'ancienne vue
    echo "1. Suppression de l'ancienne vue...\n";
    $db->execute("DROP VIEW IF EXISTS v_transactions_details CASCADE");
    echo "   ✅ Ancienne vue supprimée\n\n";
    
    // 2. Recréer la vue avec un SQL plus propre
    echo "2. Recréation de la vue...\n";
    
    $createViewSQL = "
    CREATE VIEW v_transactions_details AS
    SELECT
        t.id,
        t.type,
        t.description,
        t.amount,
        t.date,
        t.balance_after,
        t.transfer_ref,
        t.notes,
        t.created_at,
        t.updated_at,
        t.account_id,
        t.tiers_id,
        t.category_id,
        c.name as account_name,
        c.type as account_type,
        c.balance as account_balance,
        tiers.raison_sociale as tiers_name,
        tiers.type as tiers_type,
        cat.name as category_name
    FROM transactions t
    LEFT JOIN comptes c ON t.account_id = c.id
    LEFT JOIN tiers ON t.tiers_id = tiers.id
    LEFT JOIN categories cat ON t.category_id = cat.id;
    ";
    
    $db->execute($createViewSQL);
    echo "   ✅ Nouvelle vue créée\n\n";
    
    // 3. Vérifier la structure
    echo "3. Vérification de la nouvelle structure...\n";
    
    $columns = $db->fetchAll("
        SELECT column_name, data_type 
        FROM information_schema.columns 
        WHERE table_name = 'v_transactions_details' 
        ORDER BY ordinal_position
    ");
    
    echo "   Colonnes disponibles:\n";
    foreach ($columns as $col) {
        $mark = ($col['column_name'] === 'account_id') ? " ⭐" : "";
        echo "   - " . $col['column_name'] . " (" . $col['data_type'] . ")" . $mark . "\n";
    }
    
    echo "\n4. Test de requête avec account_id...\n";
    
    // Test avec un compte existant
    $compte = $db->fetchOne("SELECT id FROM comptes LIMIT 1");
    if ($compte) {
        $testQuery = "SELECT COUNT(*) as count FROM v_transactions_details WHERE account_id = ?";
        $result = $db->fetchOne($testQuery, [$compte['id']]);
        echo "   ✅ Test réussi - " . $result['count'] . " transactions trouvées pour le compte\n";
    } else {
        echo "   ⚠️  Aucun compte trouvé pour le test\n";
    }
    
    echo "\n5. Test de la requête complète de filtrage...\n";
    
    $testFilters = "SELECT * FROM v_transactions_details WHERE 1=1 AND account_id IS NOT NULL ORDER BY date DESC, created_at DESC LIMIT 5";
    $testResults = $db->fetchAll($testFilters);
    echo "   ✅ Test de filtrage réussi - " . count($testResults) . " résultats\n";
    
    echo "\n🎉 CORRECTION TERMINÉE AVEC SUCCÈS !\n";
    echo "====================================\n";
    echo "✅ La vue v_transactions_details a été recréée\n";
    echo "✅ La colonne account_id est maintenant accessible\n";
    echo "✅ Les filtres devraient fonctionner correctement\n\n";
    
    echo "🚀 Vous pouvez maintenant tester les filtres dans l'application !\n";
    
} catch (Exception $e) {
    echo "❌ ERREUR: " . $e->getMessage() . "\n";
    if (APP_DEBUG) {
        echo "Trace: " . $e->getTraceAsString() . "\n";
    }
}
?>
