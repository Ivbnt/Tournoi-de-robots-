<?php
namespace App\Service;

use App\Entity\Encounter;

class TreeService
{
    public function buildTreeStructure(array $matches, int $depth): array
    {
        $tree = [];

        for ($round = 1; $round <= $depth; $round++) {
            $roundMatches = array_filter($matches, fn($m) => $m->getRoundNumber() === $round);
            $matchesData = [];
            $expectedMatches = pow(2, $depth - $round);

            foreach ($roundMatches as $match) {
                $matchesData[] = [
                    'id' => $match->getId(),
                    'team1' => $match->getGreenTeam()?->getTeamName() ?? 'En attente',
                    'team2' => $match->getBlueTeam()?->getTeamName() ?? 'En attente',
                    'score1' => $match->getScoreGreen(),
                    'score2' => $match->getScoreBlue(),
                    'state' => $match->getState(),
                ];
            }

            // Compléter le round avec des matchs vides si nécessaire
            while (count($matchesData) < $expectedMatches) {
                $matchesData[] = [
                    'id' => null,
                    'team1' => 'En attente',
                    'team2' => 'En attente',
                    'score1' => null,
                    'score2' => null,
                    'state' => 'À venir',
                ];
            }

            $tree[] = [
                'round' => $round === $depth ? 'Finale' : "Round $round",
                'matches' => $matchesData,
            ];
        }

        return $tree;
    }
}
