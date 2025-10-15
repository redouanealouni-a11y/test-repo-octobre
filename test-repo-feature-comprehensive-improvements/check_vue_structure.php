<?php
// Script pour vérifier la structure de la vue v_transactions_details

require_once __DIR__ . '/config/database.php';

header('Content-Type: text/plain; charset=utf-8');

try {
    $db = Database::getInstance();
    
    echo "🔍 VÉRIFICATION DE LA STRUCTURE DE LA VUE\n";
    echo "==========================================\n\n";
    
    // 1. Vérifier les colonnes de la vue
    echo "1. Colonnes disponibles dans v_transactions_details:\n";
    echo "---------------------------------------------------\n";
    
    $columns = $db->fetchAll("
        SELECT column_name, data_type, is_nullable 
        FROM information_schema.columns 
        WHERE table_name = 'v_transactions_details' 
        ORDER BY ordinal_position
    ");
    
    foreach ($columns as $col) {
        echo "   - " . $col['column_name'] . " (" . $col['data_type'] . ")\n";
    }
    
    echo "\n2. Test d'une requête SELECT simple:\n";
    echo "------------------------------------\n";
    
    $test = $db->fetchOne("SELECT * FROM v_transactions_details LIMIT 1");
    if ($test) {
        echo "   Colonnes réelles dans le résultat:\n";
        foreach (array_keys($test) as $key) {
            echo "   - " . $key . "\n";
        }
    } else {
        echo "   Aucune donnée trouvée dans la vue\n";
    }
    
    echo "\n3. Test spécifique pour account_id:\n";
    echo "-----------------------------------\n";
    
    try {
        $testAccount = $db->fetchOne("SELECT account_id FROM v_transactions_details LIMIT 1");
        echo "   ✅ account_id accessible: " . ($testAccount['account_id'] ?? 'NULL') . "\n";
    } catch (Exception $e) {
        echo "   ❌ Erreur avec account_id: " . $e->getMessage() . "\n";
    }
    
    echo "\n4. Vérification de la table transactions source:\n";
    echo "------------------------------------------------\n";
    
    $sourceTest = $db->fetchOne("SELECT account_id FROM transactions LIMIT 1");
    if ($sourceTest) {
        echo "   ✅ account_id dans la table source: " . $sourceTest['account_id'] . "\n";
    }
    
    echo "\n5. Test de recréation de la vue:\n";
    echo "--------------------------------\n";
    
    // Essayer de recréer la vue
    $createViewSQL = "
    CREATE OR REPLACE VIEW v_transactions_details AS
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
        t.account_id,
        t.tiers_id,
        t.category_id,
        c.name as account_name,
        c.type as account_type,
        tiers.raison_sociale as tiers_name,
        cat.name as category_name
    FROM transactions t
    LEFT JOIN comptes c ON t.account_id = c.id
    LEFT JOIN tiers ON t.tiers_id = tiers.id
    LEFT JOIN categories cat ON t.category_id = cat.id
    ORDER BY t.date DESC, t.created_at DESC;
    ";
    
    $db->execute($createViewSQL);
    echo "   ✅ Vue recréée avec succès\n";
    
    // Test après recréation
    $testAfter = $db->fetchOne("SELECT account_id FROM v_transactions_details LIMIT 1");
    echo "   ✅ account_id après recréation: " . ($testAfter['account_id'] ?? 'NULL') . "\n";
    
} catch (Exception $e) {
    echo "❌ ERREUR: " . $e->getMessage() . "\n";
    if (APP_DEBUG) {
        echo "Trace: " . $e->getTraceAsString() . "\n";
    }
}
?>
