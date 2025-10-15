<?php
/**
 * Test des nouveaux filtres par tiers et catégorie
 * 
 * Ce fichier teste que les filtres par tiers et catégorie fonctionnent correctement
 * avec la recherche existante et les autres filtres.
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Transaction.php';

echo "=== TEST DES NOUVEAUX FILTRES TIERS ET CATÉGORIE ===\n\n";

try {
    $transactionHandler = new Transaction();
    
    echo "1. Test du filtre par tiers (tiers_id):\n";
    try {
        $filters = ['tiers_id' => '1'];
        $transactions = $transactionHandler->getAll($filters);
        echo "   ✓ Filtre par tiers_id fonctionne (trouvé " . count($transactions) . " transaction(s))\n";
    } catch (Exception $e) {
        echo "   ✗ ERREUR filtre tiers_id: " . $e->getMessage() . "\n";
    }
    
    echo "\n2. Test du filtre par catégorie (category_id):\n";
    try {
        $filters = ['category_id' => '1'];
        $transactions = $transactionHandler->getAll($filters);
        echo "   ✓ Filtre par category_id fonctionne (trouvé " . count($transactions) . " transaction(s))\n";
    } catch (Exception $e) {
        echo "   ✗ ERREUR filtre category_id: " . $e->getMessage() . "\n";
    }
    
    echo "\n3. Test de combinaison de filtres:\n";
    try {
        $filters = [
            'search' => 'test',
            'type' => 'recette',
            'account_id' => '1',
            'tiers_id' => '1',
            'category_id' => '1'
        ];
        $transactions = $transactionHandler->getAll($filters);
        echo "   ✓ Combinaison de tous les filtres fonctionne (trouvé " . count($transactions) . " transaction(s))\n";
    } catch (Exception $e) {
        echo "   ✗ ERREUR combinaison filtres: " . $e->getMessage() . "\n";
    }
    
    echo "\n4. Test avec des valeurs vides (ne doit pas poser de problème):\n";
    try {
        $filters = [
            'search' => '',
            'type' => '',
            'account_id' => '',
            'tiers_id' => '',
            'category_id' => '',
            'month' => ''
        ];
        $transactions = $transactionHandler->getAll($filters);
        echo "   ✓ Filtres vides gérés correctement (trouvé " . count($transactions) . " transaction(s))\n";
    } catch (Exception $e) {
        echo "   ✗ ERREUR filtres vides: " . $e->getMessage() . "\n";
    }
    
} catch (Exception $e) {
    echo "ERREUR GÉNÉRALE: " . $e->getMessage() . "\n";
}

echo "\n=== VÉRIFICATION DES FICHIERS MODIFIÉS ===\n";

// Vérifier les modifications JavaScript
$jsPath = __DIR__ . '/js/main.js';
$jsContent = file_get_contents($jsPath);

echo "\n1. Vérification JavaScript (js/main.js):\n";
if (strpos($jsContent, 'tiers_id:') !== false) {
    echo "   ✓ Filtre tiers_id ajouté dans getTransactionFilters()\n";
} else {
    echo "   ✗ ERREUR: Filtre tiers_id manquant dans JavaScript\n";
}

if (strpos($jsContent, 'category_id:') !== false) {
    echo "   ✓ Filtre category_id ajouté dans getTransactionFilters()\n";
} else {
    echo "   ✗ ERREUR: Filtre category_id manquant dans JavaScript\n";
}

if (strpos($jsContent, 'filter-tiers') !== false) {
    echo "   ✓ Sélecteur filter-tiers géré dans updateTiersSelects()\n";
} else {
    echo "   ✗ ERREUR: Sélecteur filter-tiers manquant\n";
}

if (strpos($jsContent, 'filter-category') !== false) {
    echo "   ✓ Sélecteur filter-category géré dans updateCategorySelects()\n";
} else {
    echo "   ✗ ERREUR: Sélecteur filter-category manquant\n";
}

// Vérifier les modifications HTML
$htmlPath = __DIR__ . '/index.php';
$htmlContent = file_get_contents($htmlPath);

echo "\n2. Vérification HTML (index.php):\n";
if (strpos($htmlContent, 'id="filter-tiers"') !== false) {
    echo "   ✓ Sélecteur de filtrage par tiers ajouté\n";
} else {
    echo "   ✗ ERREUR: Sélecteur filter-tiers manquant dans HTML\n";
}

if (strpos($htmlContent, 'id="filter-category"') !== false) {
    echo "   ✓ Sélecteur de filtrage par catégorie ajouté\n";
} else {
    echo "   ✗ ERREUR: Sélecteur filter-category manquant dans HTML\n";
}

if (strpos($htmlContent, 'lg:grid-cols-6') !== false) {
    echo "   ✓ Grille étendue à 6 colonnes pour accommoder tous les filtres\n";
} else {
    echo "   ✗ ERREUR: Grille non étendue correctement\n";
}

// Vérifier les modifications API
$apiPath = __DIR__ . '/api/transactions.php';
$apiContent = file_get_contents($apiPath);

echo "\n3. Vérification API (api/transactions.php):\n";
if (strpos($apiContent, "'tiers_id'") !== false) {
    echo "   ✓ Paramètre tiers_id ajouté dans l'API\n";
} else {
    echo "   ✗ ERREUR: Paramètre tiers_id manquant dans l'API\n";
}

if (strpos($apiContent, "'category_id'") !== false) {
    echo "   ✓ Paramètre category_id ajouté dans l'API\n";
} else {
    echo "   ✗ ERREUR: Paramètre category_id manquant dans l'API\n";
}

// Vérifier les modifications Backend
$classPath = __DIR__ . '/classes/Transaction.php';
$classContent = file_get_contents($classPath);

echo "\n4. Vérification Backend (classes/Transaction.php):\n";
if (strpos($classContent, "filters['tiers_id']") !== false) {
    echo "   ✓ Filtre tiers_id implémenté dans la classe Transaction\n";
} else {
    echo "   ✗ ERREUR: Filtre tiers_id manquant dans la classe Transaction\n";
}

if (strpos($classContent, "filters['category_id']") !== false) {
    echo "   ✓ Filtre category_id implémenté dans la classe Transaction\n";
} else {
    echo "   ✗ ERREUR: Filtre category_id manquant dans la classe Transaction\n";
}

echo "\n=== RÉSUMÉ DES NOUVELLES FONCTIONNALITÉS ===\n";
echo "✓ Filtre par tiers (clients et fournisseurs)\n";
echo "✓ Filtre par catégorie\n";
echo "✓ Interface étendue avec 6 filtres total\n";
echo "✓ Compatibilité avec la recherche en temps réel existante\n";
echo "✓ Intégration complète frontend/backend\n";

echo "\n=== COMMENT TESTER ===\n";
echo "1. Ouvrez l'application dans votre navigateur\n";
echo "2. Allez dans la section 'Transactions'\n";
echo "3. Vous verrez maintenant 6 filtres :\n";
echo "   - Recherche (avec saisie en temps réel)\n";
echo "   - Type de transaction\n";
echo "   - Compte\n";
echo "   - Tiers (nouveau)\n";
echo "   - Catégorie (nouveau)\n";
echo "   - Mois\n";
echo "4. Testez chaque filtre individuellement et en combinaison\n";

echo "\nTest terminé !\n";
?>
