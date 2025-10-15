<?php
// Alternative: Créer une vue avec un alias différent pour account_id

require_once __DIR__ . '/config/database.php';

header('Content-Type: text/plain; charset=utf-8');

try {
    $db = Database::getInstance();
    
    echo "🔧 SOLUTION ALTERNATIVE - VUE AVEC ALIAS\n";
    echo "========================================\n\n";
    
    // Supprimer l'ancienne vue
    echo "1. Suppression de l'ancienne vue...\n";
    $db->execute("DROP VIEW IF EXISTS v_transactions_details CASCADE");
    echo "   ✅ Ancienne vue supprimée\n\n";
    
    // Créer une vue avec des alias clairs
    echo "2. Création de la vue avec alias...\n";
    
    $createViewSQL = "
    CREATE VIEW v_transactions_details AS
    SELECT
        t.id as transaction_id,
        t.type,
        t.description,
        t.amount,
        t.date,
        t.balance_after,
        t.transfer_ref,
        t.notes,
        t.created_at,
        t.updated_at,
        t.account_id as compte_id,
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
    echo "   ✅ Vue créée avec alias 'compte_id'\n\n";
    
    // Test
    echo "3. Test de la nouvelle vue...\n";
    $test = $db->fetchOne("SELECT transaction_id, compte_id, account_name FROM v_transactions_details LIMIT 1");
    if ($test) {
        echo "   ✅ Test réussi:\n";
        echo "   - ID Transaction: " . $test['transaction_id'] . "\n";
        echo "   - ID Compte: " . $test['compte_id'] . "\n";
        echo "   - Nom Compte: " . $test['account_name'] . "\n";
    }
    
    echo "\n4. Modification nécessaire dans Transaction.php:\n";
    echo "------------------------------------------------\n";
    echo "Remplacer 'account_id' par 'compte_id' dans les filtres\n";
    echo "Ou bien créer un mapping dans la fonction getAll()\n\n";
    
    echo "🎯 SOLUTION RECOMMANDÉE:\n";
    echo "========================\n";
    echo "Exécuter fix_vue_transactions.php d'abord\n";
    echo "Si cela ne fonctionne pas, utiliser cette alternative\n";
    
} catch (Exception $e) {
    echo "❌ ERREUR: " . $e->getMessage() . "\n";
}
?>
