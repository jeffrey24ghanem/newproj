<?php
namespace FC25Manager\Squad;

use FC25Manager\Player\PlayerRepository;

/**
 * Squad Analyzer - Business Logic for Squad Analysis
 */
class SquadAnalyzer {
    private SquadRepository $repository;
    private PlayerRepository $playerRepo;
    
    public function __construct() {
        $this->repository = new SquadRepository();
        $this->playerRepo = new PlayerRepository();
    }
    
    /**
     * Analyze squad depth and identify weaknesses
     */
    public function analyzeDepth(int $saveId): array {
        $depth = $this->repository->getDepthByPosition($saveId);
        $analysis = [];
        
        foreach ($depth as $position) {
            $status = 'good';
            $message = '';
            
            if ($position['player_count'] < 2) {
                $status = 'critical';
                $message = 'Insufficient depth - need backup';
            } elseif ($position['player_count'] == 2) {
                $status = 'warning';
                $message = 'Minimal depth - consider adding depth';
            }
            
            $analysis[] = [
                'position' => $position['position'],
                'count' => $position['player_count'],
                'avg_overall' => round($position['avg_overall'], 1),
                'avg_form' => round($position['avg_form'], 1),
                'status' => $status,
                'message' => $message
            ];
        }
        
        return $analysis;
    }
    
    /**
     * Calculate quality gap between starters and bench
     */
    public function calculateQualityGap(int $saveId): array {
        $depth = $this->repository->getDepthByPosition($saveId);
        $gaps = [];
        
        foreach ($depth as $position) {
            if ($position['player_count'] >= 2) {
                $gap = $position['best_bench_score'] - $position['worst_bench_score'];
                $gaps[] = [
                    'position' => $position['position'],
                    'gap' => round($gap, 1),
                    'best' => round($position['best_bench_score'], 1),
                    'worst' => round($position['worst_bench_score'], 1),
                    'severity' => $gap > 10 ? 'high' : ($gap > 5 ? 'medium' : 'low')
                ];
            }
        }
        
        return $gaps;
    }
    
    /**
     * Get depth warnings
     */
    public function getDepthWarnings(int $saveId): array {
        $analysis = $this->analyzeDepth($saveId);
        
        return array_filter($analysis, function($item) {
            return $item['status'] !== 'good';
        });
    }
    
    /**
     * Suggest transfer targets based on squad needs
     */
    public function suggestTransferTargets(int $saveId): array {
        $warnings = $this->getDepthWarnings($saveId);
        $suggestions = [];
        
        foreach ($warnings as $warning) {
            $suggestions[] = [
                'position' => $warning['position'],
                'priority' => $warning['status'] === 'critical' ? 'high' : 'medium',
                'reason' => $warning['message'],
                'min_overall' => (int)$warning['avg_overall']
            ];
        }
        
        return $suggestions;
    }
    
    /**
     * Analyze formation suitability
     */
    public function analyzeFormation(int $saveId, string $formation): array {
        $starting11 = $this->repository->getStartingEleven($saveId, $formation);
        
        $avgOverall = 0;
        $avgForm = 0;
        $count = count($starting11);
        
        foreach ($starting11 as $player) {
            $avgOverall += $player['overall_rating'];
            $avgForm += $player['form_rating'];
        }
        
        return [
            'formation' => $formation,
            'players_available' => $count,
            'avg_overall' => $count > 0 ? round($avgOverall / $count, 1) : 0,
            'avg_form' => $count > 0 ? round($avgForm / $count, 1) : 0,
            'suitability' => $count >= 11 ? 'suitable' : 'insufficient_players'
        ];
    }
    
    /**
     * Get squad age profile
     */
    public function getAgeProfile(int $saveId): array {
        return [
            'youth' => count($this->repository->getByAgeGroup($saveId, 'youth')),
            'prime' => count($this->repository->getByAgeGroup($saveId, 'prime')),
            'veteran' => count($this->repository->getByAgeGroup($saveId, 'veteran'))
        ];
    }
}
