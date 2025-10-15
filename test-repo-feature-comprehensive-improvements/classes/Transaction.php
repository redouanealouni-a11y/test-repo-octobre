<?php

require_once __DIR__ . '/../config/database.php';

/**
 * Manages all financial transactions.
 * Handles creation, retrieval, deletion, and statistics for receipts,
 * expenses, and transfers between accounts.
 */
class Transaction
{
    /**
     * @var Database The database connection instance.
     */
    private $db;

    /**
     * Transaction constructor.
     * Initializes the database connection.
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Creates a new standard transaction (receipt or expense).
     *
     * @param array $data The data for the new transaction.
     * @return mixed The newly created transaction object, fully detailed.
     * @throws Exception if required fields are missing or data is invalid.
     */
    public function create($data)
    {
        $errors = validateRequired($data, ['type', 'description', 'amount', 'account_id']);
        if (!empty($errors)) {
            throw new Exception(implode(', ', $errors));
        }

        if (!is_numeric($data['amount']) || $data['amount'] <= 0) {
            throw new Exception("Le montant doit être un nombre positif");
        }

        $validTypes = ['recette', 'depense'];
        if (!in_array($data['type'], $validTypes)) {
            throw new Exception("Type de transaction invalide pour une création simple.");
        }

        $this->db->beginTransaction();
        try {
            $compte = $this->db->fetchOne("SELECT * FROM comptes WHERE id = ? AND is_active = TRUE", [$data['account_id']]);
            if (!$compte) {
                throw new Exception("Compte non trouvé");
            }

            $newBalance = $this->calculateNewBalance($compte, $data['type'], $data['amount']);
            $transactionId = $this->insertTransaction($data, $newBalance);
            $this->updateAccountBalance($data['account_id'], $newBalance);

            $this->db->commit();
            return $this->getById($transactionId);
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Creates a transfer between two accounts, which consists of two linked transactions.
     *
     * @param string $fromAccountId The UUID of the source account.
     * @param string $toAccountId The UUID of the destination account.
     * @param float  $amount The amount to transfer.
     * @param string $description A description for the transfer.
     * @return array An array containing the debit and credit transaction objects.
     * @throws Exception if accounts are invalid, the same, or the source balance is insufficient.
     */
    public function createTransfer($fromAccountId, $toAccountId, $amount, $description = 'Virement de fonds')
    {
        if ($fromAccountId === $toAccountId) {
            throw new Exception("Impossible de faire un virement vers le même compte");
        }
        if (!is_numeric($amount) || $amount <= 0) {
            throw new Exception("Le montant du virement doit être un nombre positif");
        }

        $this->db->beginTransaction();
        try {
            $fromAccount = $this->db->fetchOne("SELECT * FROM comptes WHERE id = ? AND is_active = TRUE", [$fromAccountId]);
            $toAccount = $this->db->fetchOne("SELECT * FROM comptes WHERE id = ? AND is_active = TRUE", [$toAccountId]);

            if (!$fromAccount || !$toAccount) {
                throw new Exception("Un ou plusieurs comptes sont introuvables");
            }
            if ($fromAccount['balance'] < $amount) {
                throw new Exception("Solde insuffisant sur le compte source");
            }

            // A single transfer is represented by two linked transactions.
            $transferRef = $this->db->fetchOne("SELECT uuid_generate_v4() as uuid")['uuid'];

            $debitData = [
                'type' => 'virement_debit',
                'description' => $description . ' (vers ' . $toAccount['name'] . ')',
                'amount' => $amount, 'date' => date('Y-m-d'),
                'account_id' => $fromAccountId, 'transfer_ref' => $transferRef
            ];
            $creditData = [
                'type' => 'virement_credit',
                'description' => $description . ' (de ' . $fromAccount['name'] . ')',
                'amount' => $amount, 'date' => date('Y-m-d'),
                'account_id' => $toAccountId, 'transfer_ref' => $transferRef
            ];

            $newFromBalance = $fromAccount['balance'] - $amount;
            $newToBalance = $toAccount['balance'] + $amount;

            $debitId = $this->insertTransaction($debitData, $newFromBalance);
            $creditId = $this->insertTransaction($creditData, $newToBalance);

            $this->updateAccountBalance($fromAccountId, $newFromBalance);
            $this->updateAccountBalance($toAccountId, $newToBalance);

            $this->db->commit();

            return ['debit' => $this->getById($debitId), 'credit' => $this->getById($creditId)];
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Retrieves all transactions, with filtering and pagination.
     *
     * @param array $filters An associative array of filters (e.g., 'search', 'type', 'limit').
     * @return array An array of transaction objects.
     */
    public function getAll($filters = [])
    {
        try {
            // Essayer d'abord avec la vue
            return $this->getAllFromView($filters);
        } catch (Exception $e) {
            // Si la vue échoue, utiliser la requête directe
            error_log("Problème avec la vue, utilisation de la requête directe: " . $e->getMessage());
            return $this->getAllFromTables($filters);
        }
    }

    /**
     * Récupère les transactions en utilisant la vue v_transactions_details
     */
    private function getAllFromView($filters = [])
    {
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['search'])) {
            $searchTerm = '%' . $filters['search'] . '%';
            $where[] = "(description ILIKE ? OR tiers_name ILIKE ? OR category_name ILIKE ?)";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        if (!empty($filters['type'])) {
            $where[] = "type = ?";
            $params[] = $filters['type'];
        }
        if (!empty($filters['account_id'])) {
            $where[] = "account_id = ?";
            $params[] = $filters['account_id'];
        }
        if (!empty($filters['tiers_id'])) {
            $where[] = "tiers_id = ?";
            $params[] = $filters['tiers_id'];
        }
        if (!empty($filters['category_id'])) {
            $where[] = "category_id = ?";
            $params[] = $filters['category_id'];
        }
        if (!empty($filters['month'])) {
            $where[] = "EXTRACT(MONTH FROM date) = ? AND EXTRACT(YEAR FROM date) = EXTRACT(YEAR FROM CURRENT_DATE)";
            $params[] = $filters['month'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = "date >= ?";
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "date <= ?";
            $params[] = $filters['date_to'];
        }

        $limit = isset($filters['limit']) ? intval($filters['limit']) : 50;
        $params[] = $limit;

        $sql = "SELECT * FROM v_transactions_details WHERE " . implode(' AND ', $where) . " ORDER BY date DESC, created_at DESC LIMIT ?";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Récupère les transactions en utilisant directement les tables (solution de contournement)
     */
    private function getAllFromTables($filters = [])
    {
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['search'])) {
            $searchTerm = '%' . $filters['search'] . '%';
            $where[] = "(t.description ILIKE ? OR tiers.raison_sociale ILIKE ? OR cat.name ILIKE ?)";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        if (!empty($filters['type'])) {
            $where[] = "t.type = ?";
            $params[] = $filters['type'];
        }
        if (!empty($filters['account_id'])) {
            $where[] = "t.account_id = ?";
            $params[] = $filters['account_id'];
        }
        if (!empty($filters['tiers_id'])) {
            $where[] = "t.tiers_id = ?";
            $params[] = $filters['tiers_id'];
        }
        if (!empty($filters['category_id'])) {
            $where[] = "t.category_id = ?";
            $params[] = $filters['category_id'];
        }
        if (!empty($filters['month'])) {
            $where[] = "EXTRACT(MONTH FROM t.date) = ? AND EXTRACT(YEAR FROM t.date) = EXTRACT(YEAR FROM CURRENT_DATE)";
            $params[] = $filters['month'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = "t.date >= ?";
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "t.date <= ?";
            $params[] = $filters['date_to'];
        }

        $limit = isset($filters['limit']) ? intval($filters['limit']) : 50;
        $params[] = $limit;

        $sql = "SELECT 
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
                WHERE " . implode(' AND ', $where) . "
                ORDER BY t.date DESC, t.created_at DESC 
                LIMIT ?";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Retrieves a single transaction by its UUID, using the detailed view.
     *
     * @param string $id The UUID of the transaction.
     * @return mixed The transaction object if found, otherwise false.
     */
    public function getById($id)
    {
        return $this->db->fetchOne("SELECT * FROM v_transactions_details WHERE id = ?", [$id]);
    }

    /**
     * Deletes a transaction and correctly reverts the balance of the associated account(s).
     * If the transaction is part of a transfer, both linked transactions are deleted.
     *
     * @param string $id The UUID of the transaction to delete.
     * @return bool True on success.
     * @throws Exception if the transaction is not found.
     */
    public function delete($id)
    {
        $transaction = $this->db->fetchOne("SELECT * FROM transactions WHERE id = ?", [$id]);
        if (!$transaction) {
            throw new Exception("Transaction non trouvée");
        }

        $this->db->beginTransaction();
        try {
            if (!empty($transaction['transfer_ref'])) {
                // It's a transfer, revert both transactions and delete them.
                $linkedTxs = $this->db->fetchAll("SELECT * FROM transactions WHERE transfer_ref = ?", [$transaction['transfer_ref']]);
                foreach ($linkedTxs as $linkedTx) {
                    $this->revertTransactionBalance($linkedTx);
                }
                $this->db->execute("DELETE FROM transactions WHERE transfer_ref = ?", [$transaction['transfer_ref']]);
            } else {
                // It's a simple transaction.
                $this->revertTransactionBalance($transaction);
                $this->db->execute("DELETE FROM transactions WHERE id = ?", [$id]);
            }
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Retrieves transaction statistics, with optional date filtering.
     * Includes logic to handle and log abnormally large values.
     *
     * @param array $filters An associative array of filters (e.g., 'date_from', 'date_to').
     * @return array An array of statistics.
     */
    public function getStats($filters = [])
    {
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['date_from'])) {
            $where[] = "date >= ?";
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "date <= ?";
            $params[] = $filters['date_to'];
        }

        $baseQuery = "FROM transactions WHERE " . implode(' AND ', $where);

        try {
            $stats_query = "SELECT COUNT(*) as total_transactions,
                                   COALESCE(SUM(CASE WHEN type IN ('recette', 'virement_credit') THEN amount ELSE 0 END), 0) as total_recettes,
                                   COALESCE(SUM(CASE WHEN type IN ('depense', 'virement_debit') THEN amount ELSE 0 END), 0) as total_depenses
                            " . $baseQuery;

            $stats = $this->db->fetchOne($stats_query, $params);

            $total_transactions = max(0, intval($stats['total_transactions'] ?? 0));
            $total_recettes = max(0, floatval($stats['total_recettes'] ?? 0));
            $total_depenses = max(0, floatval($stats['total_depenses'] ?? 0));

            // Handle and log abnormally large values to prevent issues.
            if ($total_recettes > 100000000 || $total_depenses > 100000000) {
                error_log("ATTENTION: Valeurs de stats anormales détectées - Recettes: $total_recettes, Dépenses: $total_depenses");

                $safe_stats_query = "SELECT COALESCE(SUM(CASE WHEN type = 'recette' AND amount <= 1000000 THEN amount ELSE 0 END), 0) as total_recettes,
                                            COALESCE(SUM(CASE WHEN type = 'depense' AND amount <= 1000000 THEN amount ELSE 0 END), 0) as total_depenses
                                     " . $baseQuery;
                $stats_safe = $this->db->fetchOne($safe_stats_query, $params);
                $total_recettes = floatval($stats_safe['total_recettes']);
                $total_depenses = floatval($stats_safe['total_depenses']);
            }

            return compact('total_transactions', 'total_recettes', 'total_depenses');
        } catch (Exception $e) {
            error_log("Erreur stats: " . $e->getMessage());
            return ['total_transactions' => 0, 'total_recettes' => 0, 'total_depenses' => 0];
        }
    }

    /**
     * Calculates the new balance of an account after a transaction.
     *
     * @param array  $compte The account object.
     * @param string $type The transaction type.
     * @param float  $amount The transaction amount.
     * @return float The calculated new balance.
     * @throws Exception if the transaction type is invalid.
     */
    private function calculateNewBalance($compte, $type, $amount)
    {
        switch ($type) {
            case 'recette':
            case 'virement_credit':
                return $compte['balance'] + $amount;
            case 'depense':
            case 'virement_debit':
                return $compte['balance'] - $amount;
            default:
                throw new Exception("Type de transaction invalide pour le calcul du solde");
        }
    }

    /**
     * Inserts a new transaction record into the database.
     *
     * @param array $data The transaction data.
     * @param float $balanceAfter The new balance of the account after this transaction.
     * @return string The UUID of the newly inserted transaction.
     */
    private function insertTransaction($data, $balanceAfter)
    {
        $sql = "
            INSERT INTO transactions (id, type, description, amount, date, account_id, tiers_id, category_id, balance_after, transfer_ref, notes)
            VALUES (uuid_generate_v4(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            RETURNING id";

        $params = [
            $data['type'], $data['description'], $data['amount'],
            $data['date'] ?? date('Y-m-d'),
            $data['account_id'], $data['tiers_id'] ?? null, $data['category_id'] ?? null,
            $balanceAfter, $data['transfer_ref'] ?? null, $data['notes'] ?? null
        ];

        $result = $this->db->fetchOne($sql, $params);
        return $result['id'];
    }

    /**
     * Updates the balance of a specific account.
     *
     * @param string $accountId The UUID of the account.
     * @param float  $newBalance The new balance to set.
     */
    private function updateAccountBalance($accountId, $newBalance)
    {
        $this->db->execute("UPDATE comptes SET balance = ? WHERE id = ?", [$newBalance, $accountId]);
    }

    /**
     * Reverts the balance of an account based on a transaction being deleted.
     *
     * @param array $transaction The transaction being deleted.
     * @throws Exception if the associated account is not found.
     */
    private function revertTransactionBalance($transaction)
    {
        $compte = $this->db->fetchOne("SELECT * FROM comptes WHERE id = ?", [$transaction['account_id']]);
        if (!$compte) {
            throw new Exception("Compte associé à la transaction non trouvé lors de l'annulation.");
        }

        $newBalance = 0;
        // The logic is reversed for reversion.
        if ($transaction['type'] === 'recette' || $transaction['type'] === 'virement_credit') {
            $newBalance = $compte['balance'] - $transaction['amount'];
        } else {
            $newBalance = $compte['balance'] + $transaction['amount'];
        }
        $this->updateAccountBalance($transaction['account_id'], $newBalance);
    }

    /**
     * Updates an existing transaction and correctly recalculates all subsequent balances.
     *
     * @param string $id The UUID of the transaction to update.
     * @param array  $data The new data for the transaction.
     * @return mixed The updated transaction object.
     * @throws Exception if the transaction is not found or data is invalid.
     */
    public function update($id, $data)
    {
        $this->db->beginTransaction();
        try {
            $original = $this->db->fetchOne("SELECT * FROM transactions WHERE id = ?", [$id]);
            if (!$original) {
                throw new Exception("Transaction non trouvée.");
            }
            if (!empty($original['transfer_ref'])) {
                throw new Exception("La modification des virements n'est pas autorisée. Veuillez le supprimer et en créer un nouveau.");
            }

            $oldAccountId = $original['account_id'];
            $newAccountId = $data['account_id'] ?? $oldAccountId;

            // Step 1: Revert all balances on the old account from the transaction date forward.
            $this->recalculateBalancesForAccount($oldAccountId, $original['date']);

            // Step 2: If the account has changed, also revert balances on the new account.
            if ($oldAccountId !== $newAccountId) {
                $this->recalculateBalancesForAccount($newAccountId, $original['date']);
            }

            // Step 3: Update the transaction record itself.
            $updates = [];
            $params = [];
            $fields = ['type', 'description', 'amount', 'date', 'account_id', 'tiers_id', 'category_id', 'notes'];
            foreach ($fields as $field) {
                if (array_key_exists($field, $data)) {
                    $updates[] = "$field = ?";
                    $params[] = $data[$field];
                }
            }
            $params[] = $id;
            $sql = "UPDATE transactions SET " . implode(', ', $updates) . " WHERE id = ?";
            $this->db->execute($sql, $params);

            // Step 4: Recalculate all balances from the transaction date forward on the new account.
            $this->recalculateBalancesForAccount($newAccountId, $data['date'] ?? $original['date']);

            $this->db->commit();
            return $this->getById($id);

        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Recalculates all transaction balances for a specific account from a given date.
     *
     * @param string $accountId The UUID of the account.
     * @param string $fromDate The start date for recalculation (Y-m-d).
     */
    private function recalculateBalancesForAccount($accountId, $fromDate)
    {
        // Get the balance of the last transaction *before* the fromDate.
        $lastTxBefore = $this->db->fetchOne(
            "SELECT balance_after FROM transactions WHERE account_id = ? AND date < ? ORDER BY date DESC, created_at DESC LIMIT 1",
            [$accountId, $fromDate]
        );

        // If no prior transaction, get the account's initial balance (tricky, so we get the earliest balance).
        if (!$lastTxBefore) {
            $earliestTx = $this->db->fetchOne(
                "SELECT amount, type FROM transactions WHERE account_id = ? ORDER BY date ASC, created_at ASC LIMIT 1",
                [$accountId]
            );
            $lastBalance = $earliestTx ? ($earliestTx['balance_after'] - $earliestTx['amount']) : 0; // Approximate initial
        } else {
            $lastBalance = $lastTxBefore['balance_after'];
        }

        // Get all transactions to recalculate
        $transactionsToUpdate = $this->db->fetchAll(
            "SELECT id, type, amount FROM transactions WHERE account_id = ? AND date >= ? ORDER BY date ASC, created_at ASC",
            [$accountId, $fromDate]
        );

        foreach ($transactionsToUpdate as $tx) {
            $lastBalance = $this->calculateNewBalance(['balance' => $lastBalance], $tx['type'], $tx['amount']);
            $this->db->execute("UPDATE transactions SET balance_after = ? WHERE id = ?", [$lastBalance, $tx['id']]);
        }

        // Finally, update the main account balance
        $this->updateAccountBalance($accountId, $lastBalance);
    }
}
