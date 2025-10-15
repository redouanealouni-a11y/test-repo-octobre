<?php

require_once 'config/database.php';

echo "<h1>🧹 Nettoyage des données de test</h1>";
echo "<style>
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .info { color: blue; font-weight: bold; }
    button { padding: 10px 20px; margin: 5px; border: none; border-radius: 5px; cursor: pointer; }
    .btn-danger { background: #dc3545; color: white; }
    .btn-success { background: #28a745; color: white; }
    .btn-primary { background: #007bff; color: white; }
</style>";

try {
    $db = Database::getInstance();

    // Afficher l'état actuel
    echo "<h2>📊 État actuel des données</h2>";

    $stats = $db->fetchOne("
        SELECT 
            COUNT(*) as nb_transactions,
            COALESCE(SUM(CASE WHEN type = 'recette' THEN amount ELSE 0 END), 0) as total_recettes,
            COALESCE(SUM(CASE WHEN type = 'depense' THEN amount ELSE 0 END), 0) as total_depenses,
            MAX(amount) as max_transaction
        FROM transactions
    ");

    $solde_total = $db->fetchOne("SELECT COALESCE(SUM(balance), 0) as total FROM comptes WHERE is_active = TRUE");

    echo "<ul>";
    echo "<li><strong>Transactions :</strong> " . $stats['nb_transactions'] . "</li>";
    echo "<li><strong>Total recettes :</strong> " . number_format($stats['total_recettes'], 2, ',', ' ') . " €</li>";
    echo "<li><strong>Total dépenses :</strong> " . number_format($stats['total_depenses'], 2, ',', ' ') . " €</li>";
    echo "<li><strong>Plus grosse transaction :</strong> " . number_format($stats['max_transaction'], 2, ',', ' ') . " €</li>";
    echo "<li><strong>Solde total comptes :</strong> " . number_format($solde_total['total'], 2, ',', ' ') . " €</li>";
    echo "</ul>";

    // Détection des anomalies
    echo "<h2>⚠️ Anomalies détectées</h2>";

    $transactions_anormales = $db->fetchAll("
        SELECT id, description, amount, date 
        FROM transactions 
        WHERE amount > 1000000 
        ORDER BY amount DESC
    ");

    if (!empty($transactions_anormales)) {
        echo "<p class='error'>❌ " . count($transactions_anormales) . " transactions avec des montants > 1 million €</p>";
        echo "<table border='1' cellpadding='5' cellspacing='0'>";
        echo "<tr><th>Date</th><th>Description</th><th>Montant</th></tr>";
        foreach ($transactions_anormales as $tx) {
            echo "<tr>";
            echo "<td>" . $tx['date'] . "</td>";
            echo "<td>" . $tx['description'] . "</td>";
            echo "<td style='color: red;'>" . number_format($tx['amount'], 2, ',', ' ') . " €</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='success'>✅ Aucune transaction anormale détectée</p>";
    }

    // Actions de nettoyage
    echo "<h2>🔧 Actions de nettoyage disponibles</h2>";

    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        if ($action === 'delete_big_transactions') {
            echo "<h3>Suppression des grosses transactions...</h3>";

            $deleted = $db->execute("DELETE FROM transactions WHERE amount > 1000000");
            echo "<p class='success'>✅ $deleted transactions supprimées</p>";

            // Recalculer tous les soldes
            echo "<h3>Recalcul des soldes...</h3>";
            $comptes = $db->fetchAll("SELECT id FROM comptes WHERE is_active = TRUE");

            foreach ($comptes as $compte) {
                $nouveau_solde = $db->fetchOne("
                    SELECT COALESCE(SUM(CASE 
                        WHEN type IN ('recette', 'virement_credit') THEN amount 
                        WHEN type IN ('depense', 'virement_debit') THEN -amount 
                        ELSE 0 
                    END), 0) as solde
                    FROM transactions 
                    WHERE account_id = ?
                ", [$compte['id']]);

                $db->execute("UPDATE comptes SET balance = ? WHERE id = ?", [
                    $nouveau_solde['solde'],
                    $compte['id']
                ]);
            }

            echo "<p class='success'>✅ Soldes recalculés</p>";
            echo "<p class='info'><a href='cleanup_data.php'>🔄 Recharger la page</a></p>";

        } elseif ($action === 'delete_all_transactions') {
            echo "<h3>Suppression de toutes les transactions...</h3>";

            $deleted = $db->execute("DELETE FROM transactions");
            echo "<p class='success'>✅ $deleted transactions supprimées</p>";

            // Remettre les soldes à zéro ou aux valeurs initiales
            $db->execute("UPDATE comptes SET balance = 1000 WHERE type = 'caisse'");
            $db->execute("UPDATE comptes SET balance = 5000 WHERE type = 'banque'");

            echo "<p class='success'>✅ Soldes remis aux valeurs par défaut</p>";
            echo "<p class='info'><a href='cleanup_data.php'>🔄 Recharger la page</a></p>";

        } elseif ($action === 'reset_to_demo') {
            echo "<h3>Remise aux données de démonstration...</h3>";

            // Supprimer toutes les transactions
            $db->execute("DELETE FROM transactions");

            // Supprimer les comptes personnalisés (garder les 2 par défaut)
            $db->execute("DELETE FROM comptes WHERE name NOT IN ('Caisse Principale', 'Compte Courant')");

            // Supprimer les tiers personnalisés
            $db->execute("DELETE FROM tiers");

            // Remettre les soldes par défaut
            $db->execute("UPDATE comptes SET balance = 1000 WHERE name = 'Caisse Principale'");
            $db->execute("UPDATE comptes SET balance = 5000 WHERE name = 'Compte Courant'");

            // Ajouter quelques transactions de démonstration réalistes
            $compte_caisse = $db->fetchOne("SELECT id FROM comptes WHERE name = 'Caisse Principale'");
            $compte_banque = $db->fetchOne("SELECT id FROM comptes WHERE name = 'Compte Courant'");

            $demo_transactions = [
                ['recette', 'Vente produit A', 150.00, $compte_caisse['id']],
                ['recette', 'Vente produit B', 250.00, $compte_caisse['id']],
                ['depense', 'Achat fournitures', 75.50, $compte_caisse['id']],
                ['recette', 'Virement client', 1200.00, $compte_banque['id']],
                ['depense', 'Facture électricité', 120.00, $compte_banque['id']],
                ['depense', 'Essence', 65.30, $compte_caisse['id']]
            ];

            foreach ($demo_transactions as $tx) {
                $nouveau_solde = $db->fetchOne("SELECT balance FROM comptes WHERE id = ?", [$tx[3]]);
                $solde_apres = $tx[0] === 'recette'
                    ? $nouveau_solde['balance'] + $tx[2]
                    : $nouveau_solde['balance'] - $tx[2];

                $db->execute("
                    INSERT INTO transactions (type, description, amount, date, account_id, balance_after)
                    VALUES (?, ?, ?, CURRENT_DATE, ?, ?)
                ", [$tx[0], $tx[1], $tx[2], $tx[3], $solde_apres]);

                $db->execute("UPDATE comptes SET balance = ? WHERE id = ?", [$solde_apres, $tx[3]]);
            }

            echo "<p class='success'>✅ Données de démonstration créées</p>";
            echo "<p class='info'><a href='cleanup_data.php'>🔄 Recharger la page</a></p>";
        }
    } else {
        // Afficher les boutons d'action
        echo "<form method='POST' style='margin: 20px 0;'>";

        if (!empty($transactions_anormales)) {
            echo "<button type='submit' name='action' value='delete_big_transactions' class='btn-danger' onclick='return confirm(\"Supprimer les transactions > 1M€ ?\")'>
                🗑️ Supprimer les transactions anormales
            </button>";
        }

        echo "<button type='submit' name='action' value='delete_all_transactions' class='btn-danger' onclick='return confirm(\"ATTENTION: Supprimer TOUTES les transactions ?\")'>
            🗑️ Supprimer toutes les transactions
        </button>";

        echo "<button type='submit' name='action' value='reset_to_demo' class='btn-primary' onclick='return confirm(\"Remettre aux données de démonstration ?\")'>
            🔄 Données de démonstration
        </button>";

        echo "</form>";

        echo "<h3>📋 Descriptions des actions :</h3>";
        echo "<ul>";
        echo "<li><strong>Supprimer les transactions anormales :</strong> Supprime seulement les transactions > 1 million €</li>";
        echo "<li><strong>Supprimer toutes les transactions :</strong> Vide complètement l'historique</li>";
        echo "<li><strong>Données de démonstration :</strong> Remet des données d'exemple réalistes</li>";
        echo "</ul>";
    }

} catch (Exception $e) {
    echo "<p class='error'>❌ Erreur : " . $e->getMessage() . "</p>";
}
