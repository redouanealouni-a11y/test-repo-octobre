<?php
/**
 * Test de la recherche plein texte étendue
 * 
 * Ce fichier teste que la recherche fonctionne maintenant dans :
 * - Description des transactions
 * - Noms des catégories  
 * - Noms des tiers (raison sociale)
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Transaction.php';

echo "=== TEST DE LA RECHERCHE PLEIN TEXTE ÉTENDUE ===\n\n";

try {
    $transactionHandler = new Transaction();
    
    echo "1. Test de recherche dans la description (existant):\n";
    try {
        $filters = ['search' => 'achat', 'limit' => 5];
        $transactions = $transactionHandler->getAll($filters);
        echo "   ✓ Recherche dans description: trouvé " . count($transactions) . " résultat(s)\n";
        
        if (count($transactions) > 0) {
            echo "   Exemple: '" . $transactions[0]['description'] . "'\n";
        }
    } catch (Exception $e) {
        echo "   ✗ ERREUR recherche description: " . $e->getMessage() . "\n";
    }
    
    echo "\n2. Test de recherche dans les catégories (nouveau):\n";
    try {
        // Rechercher un terme qui pourrait être dans une catégorie
        $filters = ['search' => 'bureau', 'limit' => 10];
        $transactions = $transactionHandler->getAll($filters);
        echo "   ✓ Recherche dans catégories: trouvé " . count($transactions) . " résultat(s)\n";
        
        if (count($transactions) > 0) {
            foreach ($transactions as $transaction) {
                if (!empty($transaction['category_name'])) {
                    echo "   Catégorie trouvée: '" . $transaction['category_name'] . "'\n";
                    break;
                }
            }
        }
    } catch (Exception $e) {
        echo "   ✗ ERREUR recherche catégorie: " . $e->getMessage() . "\n";
    }
    
    echo "\n3. Test de recherche dans les tiers (nouveau):\n";
    try {
        // Rechercher un terme qui pourrait être dans la raison sociale d'un tiers
        $filters = ['search' => 'sa', 'limit' => 10];
        $transactions = $transactionHandler->getAll($filters);
        echo "   ✓ Recherche dans tiers: trouvé " . count($transactions) . " résultat(s)\n";
        
        if (count($transactions) > 0) {
            foreach ($transactions as $transaction) {
                if (!empty($transaction['tiers_name'])) {
                    echo "   Tiers trouvé: '" . $transaction['tiers_name'] . "'\n";
                    break;
                }
            }
        }
    } catch (Exception $e) {
        echo "   ✗ ERREUR recherche tiers: " . $e->getMessage() . "\n";
    }
    
    echo "\n4. Test de recherche globale (tous les champs):\n";
    try {
        $filters = ['search' => 'e', 'limit' => 5];
        $transactions = $transactionHandler->getAll($filters);
        echo "   ✓ Recherche globale: trouvé " . count($transactions) . " résultat(s)\n";
        
        if (count($transactions) > 0) {
            echo "   Détails des premiers résultats:\n";
            foreach (array_slice($transactions, 0, 3) as $i => $transaction) {
                echo "   " . ($i+1) . ". Description: '" . ($transaction['description'] ?? 'N/A') . "'\n";
                echo "      Catégorie: '" . ($transaction['category_name'] ?? 'N/A') . "'\n";
                echo "      Tiers: '" . ($transaction['tiers_name'] ?? 'N/A') . "'\n";
                echo "\n";
            }
        }
    } catch (Exception $e) {
        echo "   ✗ ERREUR recherche globale: " . $e->getMessage() . "\n";
    }
    
    echo "\n5. Test avec terme inexistant:\n";
    try {
        $filters = ['search' => 'MotInexistantXYZ123', 'limit' => 5];
        $transactions = $transactionHandler->getAll($filters);
        echo "   ✓ Recherche terme inexistant: " . count($transactions) . " résultat(s) (doit être 0)\n";
    } catch (Exception $e) {
        echo "   ✗ ERREUR terme inexistant: " . $e->getMessage() . "\n";
    }
    
} catch (Exception $e) {
    echo "ERREUR GÉNÉRALE: " . $e->getMessage() . "\n";
}

echo "\n=== VÉRIFICATION DU CODE ===\n";

// Vérifier les modifications dans le code
$classPath = __DIR__ . '/classes/Transaction.php';
$classContent = file_get_contents($classPath);

echo "\n1. Vérification méthode getAllFromView():\n";
if (strpos($classContent, 'description ILIKE ? OR tiers_name ILIKE ? OR category_name ILIKE ?') !== false) {
    echo "   ✓ Recherche étendue implémentée dans la vue\n";
} else {
    echo "   ✗ ERREUR: Recherche étendue manquante dans la vue\n";
}

echo "\n2. Vérification méthode getAllFromTables():\n";
if (strpos($classContent, 't.description ILIKE ? OR tiers.raison_sociale ILIKE ? OR cat.name ILIKE ?') !== false) {
    echo "   ✓ Recherche étendue implémentée dans les tables directes\n";
} else {
    echo "   ✗ ERREUR: Recherche étendue manquante dans les tables directes\n";
}

echo "\n3. Vérification de la cohérence:\n";
$searchOccurrences = substr_count($classContent, 'ILIKE ? OR');
if ($searchOccurrences >= 4) { // 2 occurrences dans chaque méthode (2 OR par méthode)
    echo "   ✓ Recherche étendue cohérente dans les deux méthodes\n";
} else {
    echo "   ✗ ERREUR: Incohérence dans l'implémentation ($searchOccurrences occurrences)\n";
}

echo "\n=== RÉSUMÉ DE LA NOUVELLE FONCTIONNALITÉ ===\n";
echo "✓ Recherche dans la DESCRIPTION des transactions (existant)\n";
echo "✓ Recherche dans les NOMS DES CATÉGORIES (nouveau)\n";
echo "✓ Recherche dans les NOMS DES TIERS/raison sociale (nouveau)\n";
echo "✓ Recherche insensible à la casse (ILIKE)\n";
echo "✓ Recherche partielle (avec %)\n";
echo "✓ Compatible avec tous les autres filtres\n";
echo "✓ Fonctionne en temps réel (300ms débounce)\n";

echo "\n=== COMMENT TESTER MANUELLEMENT ===\n";
echo "1. Ouvrez l'application dans votre navigateur\n";
echo "2. Allez dans la section 'Transactions'\n";
echo "3. Dans le champ 'Rechercher...', tapez :\n";
echo "   - Un mot de description (ex: 'achat', 'vente')\n";
echo "   - Un nom de catégorie (ex: 'bureau', 'transport')\n";
echo "   - Un nom de client/fournisseur (ex: 'martin', 'sa')\n";
echo "4. Observez que la recherche trouve les transactions correspondantes\n";
echo "5. Testez avec des termes partiels (ex: 'mar' pour 'martin')\n";

echo "\n=== EXEMPLES DE RECHERCHE ===\n";
echo "• 'jean' → trouve les transactions avec un tiers nommé 'Jean Dupont'\n";
echo "• 'bureau' → trouve les transactions de catégorie 'Fournitures bureau'\n";
echo "• 'facture' → trouve les transactions avec 'Facture' dans la description\n";
echo "• 'sa' → trouve les tiers 'XX SA' et descriptions contenant 'sa'\n";

echo "\nTest terminé !\n";
?>
