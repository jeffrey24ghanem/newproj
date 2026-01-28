<?php
namespace FC25Manager\Transfer;

use FC25Manager\Database\Connection;
use PDO;

/**
 * Transfer Repository - Data Access Layer
 */
class TransferRepository {
    private PDO $db;
    
    public function __construct() {
        $this->db = Connection::getInstance()->getConnection();
    }
    
    /**
     * Find all transfers for a save
     */
    public function findBySaveId(int $saveId, ?string $season = null): array {
        $sql = "SELECT * FROM transfers WHERE save_id = ?";
        $params = [$saveId];
        
        if ($season) {
            $sql .= " AND season = ?";
            $params[] = $season;
        }
        
        $sql .= " ORDER BY transfer_date DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Create new transfer record
     */
    public function create(array $transferData): int {
        $sql = "INSERT INTO transfers (
            save_id, player_id, transfer_type, club_from, club_to,
            transfer_fee, wage, season, transfer_date
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $transferData['save_id'],
            $transferData['player_id'] ?? null,
            $transferData['transfer_type'],
            $transferData['club_from'] ?? null,
            $transferData['club_to'] ?? null,
            $transferData['transfer_fee'] ?? 0,
            $transferData['wage'] ?? 0,
            $transferData['season'] ?? date('Y'),
            $transferData['transfer_date'] ?? date('Y-m-d')
        ]);
        
        return (int)$this->db->lastInsertId();
    }
    
    /**
     * Get total spent on transfers
     */
    public function getTotalSpent(int $saveId, ?string $season = null): float {
        $sql = "SELECT SUM(transfer_fee) as total
                FROM transfers
                WHERE save_id = ? AND transfer_type = 'in'";
        $params = [$saveId];
        
        if ($season) {
            $sql .= " AND season = ?";
            $params[] = $season;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        
        return (float)($result['total'] ?? 0);
    }
    
    /**
     * Get total received from transfers
     */
    public function getTotalReceived(int $saveId, ?string $season = null): float {
        $sql = "SELECT SUM(transfer_fee) as total
                FROM transfers
                WHERE save_id = ? AND transfer_type = 'out'";
        $params = [$saveId];
        
        if ($season) {
            $sql .= " AND season = ?";
            $params[] = $season;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        
        return (float)($result['total'] ?? 0);
    }
    
    /**
     * Get net spend
     */
    public function getNetSpend(int $saveId, ?string $season = null): float {
        $spent = $this->getTotalSpent($saveId, $season);
        $received = $this->getTotalReceived($saveId, $season);
        
        return $spent - $received;
    }
    
    /**
     * Get transfer statistics
     */
    public function getStatistics(int $saveId, ?string $season = null): array {
        $transfers = $this->findBySaveId($saveId, $season);
        
        $stats = [
            'total_in' => 0,
            'total_out' => 0,
            'spent' => 0,
            'received' => 0,
            'net_spend' => 0
        ];
        
        foreach ($transfers as $transfer) {
            if ($transfer['transfer_type'] === 'in') {
                $stats['total_in']++;
                $stats['spent'] += $transfer['transfer_fee'];
            } else {
                $stats['total_out']++;
                $stats['received'] += $transfer['transfer_fee'];
            }
        }
        
        $stats['net_spend'] = $stats['spent'] - $stats['received'];
        
        return $stats;
    }
}
