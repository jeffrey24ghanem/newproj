<?php
namespace FC25Manager\Finance;

use FC25Manager\Database\Connection;
use PDO;

/**
 * Finance Repository - Data Access Layer
 */
class FinanceRepository {
    private PDO $db;
    
    public function __construct() {
        $this->db = Connection::getInstance()->getConnection();
    }
    
    /**
     * Get current budget for a save
     */
    public function getCurrentBudget(int $saveId): float {
        $stmt = $this->db->prepare("
            SELECT transfer_budget FROM career_saves WHERE save_id = ?
        ");
        $stmt->execute([$saveId]);
        $result = $stmt->fetch();
        
        return (float)($result['transfer_budget'] ?? 0);
    }
    
    /**
     * Update budget
     */
    public function updateBudget(int $saveId, float $amount): bool {
        $stmt = $this->db->prepare("
            UPDATE career_saves SET transfer_budget = ? WHERE save_id = ?
        ");
        return $stmt->execute([$amount, $saveId]);
    }
    
    /**
     * Adjust budget (add or subtract)
     */
    public function adjustBudget(int $saveId, float $adjustment): bool {
        $stmt = $this->db->prepare("
            UPDATE career_saves 
            SET transfer_budget = transfer_budget + ? 
            WHERE save_id = ?
        ");
        return $stmt->execute([$adjustment, $saveId]);
    }
    
    /**
     * Get wage bill
     */
    public function getWageBill(int $saveId): float {
        $stmt = $this->db->prepare("
            SELECT SUM(wage) as total_wages
            FROM players
            WHERE save_id = ? AND is_active = 1
        ");
        $stmt->execute([$saveId]);
        $result = $stmt->fetch();
        
        return (float)($result['total_wages'] ?? 0);
    }
    
    /**
     * Get transaction history
     */
    public function getTransactionHistory(int $saveId, int $limit = 50): array {
        $stmt = $this->db->prepare("
            SELECT * FROM financial_transactions
            WHERE save_id = ?
            ORDER BY transaction_date DESC
            LIMIT ?
        ");
        $stmt->execute([$saveId, $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Record transaction
     */
    public function recordTransaction(array $transactionData): int {
        $sql = "INSERT INTO financial_transactions (
            save_id, transaction_type, amount, description, transaction_date
        ) VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $transactionData['save_id'],
            $transactionData['transaction_type'],
            $transactionData['amount'],
            $transactionData['description'] ?? '',
            $transactionData['transaction_date'] ?? date('Y-m-d')
        ]);
        
        return (int)$this->db->lastInsertId();
    }
}
