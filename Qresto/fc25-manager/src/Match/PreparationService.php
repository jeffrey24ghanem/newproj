<?php
namespace FC25Manager\Match;

use FC25Manager\Player\PlayerRepository;
use PDO;

class PreparationService {
    private PDO $db;
    private PlayerRepository $playerRepo;
    private OppositionRepository $oppositionRepo;
    private RefereeRepository $refereeRepo;
    
    public function __construct() {
        $this->db = getDB();
        $this->playerRepo = new PlayerRepository();
        $this->oppositionRepo = new OppositionRepository();
        $this->refereeRepo = new RefereeRepository();
    }
    
    /**
     * Get complete match preparation data
     */
    public function getMatchPreparation(int $matchId, int $saveId): array {
        $match = $this->getMatch($matchId);
        if (!$match) {
            return ['error' => 'Match not found'];
        }
        
        $opposition = $this->oppositionRepo->findByTeamName($match['opponent']);
        $referee = $this->refereeRepo->getRandomForLeague($opposition['league'] ?? 'Premier League');
        
        return [
            'match' => $match,
            'opposition' => $opposition,
            'referee' => $referee,
            'suggested_lineup' => $this->suggestLineup($saveId, $opposition),
            'tactical_advice' => $this->getTacticalAdvice($opposition),
            'fitness_report' => $this->getFitnessReport($saveId),
            'key_battles' => $this->getKeyBattles($saveId, $opposition)
        ];
    }
    
    /**
     * Suggest optimal lineup based on form, fitness, and opposition
     */
    public function suggestLineup(int $saveId, ?array $opposition): array {
        $players = $this->playerRepo->findBySaveId($saveId);
        
        // Score each player
        $scoredPlayers = array_map(function($player) use ($opposition) {
            $formScore = ($player['form_rating'] ?? 7) * 0.3;
            $fitnessScore = ($player['fitness'] ?? 100) * 0.002; // Max 0.2
            $benchScore = ($player['bench_score'] ?? 70) * 0.003; // Max 0.3
            $tacticalFit = $this->calculateTacticalFit($player, $opposition) * 0.2;
            
            $totalScore = $formScore + $fitnessScore + $benchScore + $tacticalFit;
            
            return [
                'player' => $player,
                'score' => $totalScore,
                'form_contribution' => $formScore,
                'fitness_contribution' => $fitnessScore,
                'tactical_contribution' => $tacticalFit
            ];
        }, $players);
        
        // Sort by score
        usort($scoredPlayers, fn($a, $b) => $b['score'] <=> $a['score']);
        
        // Determine formatting based on tactical advice
        $advice = $this->getTacticalAdvice($opposition);
        $formationType = $advice['formation'] ?? '4-3-3';
        
        // Build formation
        return $this->buildFormation($scoredPlayers, $formationType);
    }
    
    /**
     * Calculate how well a player fits tactically against opposition
     */
    private function calculateTacticalFit(array $player, ?array $opposition): float {
        if (!$opposition) {
            return 7.0; // Neutral
        }
        
        $position = $player['position'];
        $style = $opposition['tactical_style'] ?? 'balanced';
        
        // If opposition is defensive, prefer attackers
        if ($style === 'defensive') {
            if (in_array($position, ['ST', 'LW', 'RW', 'CAM'])) {
                return 10.0;
            }
            return 6.0;
        }
        
        // If opposition is attacking, prefer defenders
        if (in_array($style, ['attacking', 'high-press'])) {
            if (in_array($position, ['CB', 'LB', 'RB', 'CDM'])) {
                return 10.0;
            }
            return 6.0;
        }
        
        // If opposition plays possession, prefer technical players
        if ($style === 'possession') {
            if (in_array($position, ['CM', 'CAM', 'CDM'])) {
                return 9.0;
            }
            return 7.0;
        }
        
        // If opposition counter-attacks, prefer pace
        if ($style === 'counter-attack') {
            if (in_array($position, ['CB', 'CDM', 'CM'])) {
                return 9.0;
            }
            return 7.0;
        }
        
        return 7.0; // Balanced
    }
    
    /**
     * Build formation from scored players with position flexibility
     */
    private function buildFormation(array $scoredPlayers, string $formationType = '4-3-3'): array {
        // Define formation structures
        $structures = [
            '4-3-3' => ['GK', 'RB', 'CB', 'CB', 'LB', 'CDM', 'CM', 'CM', 'RW', 'ST', 'LW'],
            '4-3-3-attack' => ['GK', 'RB', 'CB', 'CB', 'LB', 'CM', 'CM', 'CAM', 'RW', 'ST', 'LW'],
            '4-2-3-1' => ['GK', 'RB', 'CB', 'CB', 'LB', 'CDM', 'CDM', 'CAM', 'RM', 'ST', 'LM'],
            '4-4-2' => ['GK', 'RB', 'CB', 'CB', 'LB', 'RM', 'CM', 'CM', 'LM', 'ST', 'ST'],
            '3-5-2' => ['GK', 'CB', 'CB', 'CB', 'RM', 'CDM', 'CDM', 'LM', 'CAM', 'ST', 'ST'],
            '5-3-2' => ['GK', 'RWB', 'CB', 'CB', 'CB', 'LWB', 'CM', 'CM', 'CDM', 'ST', 'ST'],
        ];
        
        // Default to 4-3-3 if type not found
        $neededPositions = $structures[$formationType] ?? $structures['4-3-3'];
        
        // Position compatibility map (Position -> [Preferred, Alternative1, Alternative2])
        $compatibility = [
            'GK' => ['GK'],
            'RB' => ['RB', 'RWB', 'CB'],
            'lb' => ['LB', 'LWB', 'CB'],
            'CB' => ['CB', 'CDM', 'RB', 'LB'],
            'CDM' => ['CDM', 'CM', 'CB'],
            'CM' => ['CM', 'CDM', 'CAM'],
            'CAM' => ['CAM', 'CM', 'CF', 'ST'],
            'RM' => ['RM', 'RW', 'RWB'],
            'LM' => ['LM', 'LW', 'LWB'],
            'RW' => ['RW', 'RM', 'CF', 'ST'],
            'LW' => ['LW', 'LM', 'CF', 'ST'],
            'ST' => ['ST', 'CF', 'CAM', 'RW', 'LW']
        ];
        
        $lineup = [];
        $usedPlayerIds = [];
        
        // Fill starting XI based on needed positions
        foreach ($neededPositions as $slotIndex => $neededPos) {
            $bestPlayer = null;
            $bestScore = -1;
            
            // Find best available player for this slot
            foreach ($scoredPlayers as $scored) {
                $player = $scored['player'];
                $id = $player['player_id'];
                
                if (in_array($id, $usedPlayerIds)) continue;
                
                $playerPos = $player['position'];
                
                // Exact match gets bonus
                if ($playerPos === $neededPos) {
                    $score = $scored['score'] * 1.2; // 20% bonus for exact position
                } 
                // Compatible match
                elseif (in_array($playerPos, $compatibility[$neededPos] ?? [])) {
                    $score = $scored['score']; // Normal score
                } 
                // Broad Midfield/Attack compatibility (e.g. CM playing CAM)
                elseif (strpos($neededPos, 'M') !== false && strpos($playerPos, 'M') !== false) {
                    $score = $scored['score'] * 0.8; // 20% penalty
                }
                else {
                    continue; // Not compatible
                }
                
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestPlayer = $player;
                }
            }
            
            if ($bestPlayer) {
                // Determine array key based on position count (e.g. CB1, CB2)
                $counts = array_count_values(array_map(fn($k) => preg_replace('/[0-9]/', '', $k), array_keys($lineup)));
                $baseKey = $neededPos;
                $key = $baseKey;
                
                if (isset($counts[$baseKey])) {
                    $key = $baseKey . ($counts[$baseKey] + 1);
                } elseif (in_array($baseKey, ['CB', 'CM'])) {
                     $key = $baseKey . '1';
                }
                
                $lineup[$key] = $bestPlayer;
                $usedPlayerIds[] = $bestPlayer['player_id'];
            }
        }
        
        // Fill Bench (Best remaining players)
        $lineup['bench'] = [];
        foreach ($scoredPlayers as $scored) {
            if (!in_array($scored['player']['player_id'], $usedPlayerIds)) {
                $lineup['bench'][] = $scored['player'];
                if (count($lineup['bench']) >= 7) break;
            }
        }
        
        return $lineup;
    }
    
    /**
     * Get tactical advice based on opposition
     */
    public function getTacticalAdvice(?array $opposition): array {
        if (!$opposition) {
            return [
                'formation' => '4-3-3',
                'mentality' => 'Balanced',
                'instructions' => ['Play your natural game', 'Stay organized']
            ];
        }
        
        $advice = [];
        $style = $opposition['tactical_style'] ?? 'balanced';
        
        // Formation recommendation
        if ($style === 'attacking') {
            $advice['formation'] = '4-5-1';
            $advice['mentality'] = 'Defensive';
            $advice['instructions'] = [
                'Sit deep and absorb pressure',
                'Quick counter-attacks',
                'Protect the defense'
            ];
        } elseif ($style === 'defensive') {
            $advice['formation'] = '4-2-4';
            $advice['mentality'] = 'Attacking';
            $advice['instructions'] = [
                'High pressing',
                'Overload the attack',
                'Exploit their defensive mindset'
            ];
        } elseif ($style === 'possession') {
            $advice['formation'] = '4-3-3';
            $advice['mentality'] = 'Balanced';
            $advice['instructions'] = [
                'Press high to disrupt build-up',
                'Quick transitions',
                'Maintain defensive shape'
            ];
        } else {
            $advice['formation'] = '4-3-3';
            $advice['mentality'] = 'Balanced';
            $advice['instructions'] = [
                'Match their intensity',
                'Stay compact',
                'Exploit weaknesses: ' . ($opposition['weaknesses'] ?? 'None identified')
            ];
        }
        
        return $advice;
    }
    
    /**
     * Get fitness report for squad
     */
    public function getFitnessReport(int $saveId): array {
        $players = $this->playerRepo->findBySaveId($saveId);
        
        $report = [
            'critical' => [], // < 70% fitness
            'warning' => [],  // 70-85% fitness
            'good' => [],     // > 85% fitness
            'injured' => []
        ];
        
        foreach ($players as $player) {
            $fitness = $player['fitness'] ?? 100;
            
            if ($fitness < 70) {
                $report['critical'][] = $player;
            } elseif ($fitness < 85) {
                $report['warning'][] = $player;
            } else {
                $report['good'][] = $player;
            }
        }
        
        return $report;
    }
    
    /**
     * Identify key player battles
     */
    private function getKeyBattles(int $saveId, ?array $opposition): array {
        if (!$opposition) {
            return [];
        }
        
        $players = $this->playerRepo->findBySaveId($saveId);
        
        // Find best players by position
        $bestDefender = $this->findBestByPosition($players, ['CB', 'LB', 'RB']);
        $bestMidfielder = $this->findBestByPosition($players, ['CM', 'CDM', 'CAM']);
        $bestAttacker = $this->findBestByPosition($players, ['ST', 'LW', 'RW']);
        
        return [
            [
                'your_player' => $bestDefender['player_name'] ?? 'Your Defense',
                'vs' => $opposition['key_player'] ?? 'Opposition Attack',
                'importance' => 'Critical'
            ],
            [
                'your_player' => $bestMidfielder['player_name'] ?? 'Your Midfield',
                'vs' => 'Opposition Midfield',
                'importance' => 'High'
            ],
            [
                'your_player' => $bestAttacker['player_name'] ?? 'Your Attack',
                'vs' => 'Opposition Defense',
                'importance' => 'High'
            ]
        ];
    }
    
    /**
     * Find best player in given positions
     */
    private function findBestByPosition(array $players, array $positions): ?array {
        $filtered = array_filter($players, fn($p) => in_array($p['position'], $positions));
        if (empty($filtered)) return null;
        
        usort($filtered, fn($a, $b) => ($b['overall_rating'] ?? 0) <=> ($a['overall_rating'] ?? 0));
        return $filtered[0] ?? null;
    }
    
    /**
     * Get match by ID
     */
    private function getMatch(int $matchId): ?array {
        $stmt = $this->db->prepare("SELECT * FROM matches WHERE match_id = ? LIMIT 1");
        $stmt->execute([$matchId]);
        return $stmt->fetch() ?: null;
    }
}
