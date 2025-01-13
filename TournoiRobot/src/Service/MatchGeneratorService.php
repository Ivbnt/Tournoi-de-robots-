<?php

namespace App\Service;

use App\Entity\Tournament;
use App\Entity\Encounter;
use App\Entity\Team;
use Doctrine\ORM\EntityManagerInterface;

class MatchGeneratorService
{
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public function generateMatches(Tournament $tournament): array
    {
        // Vérifie si des matchs existent déjà
        if ($tournament->getEncounters()->count() > 0) {
            return ['success' => false, 'message' => 'Des matchs existent déjà pour ce tournoi'];
        }

        // Récupère toutes les équipes approuvées
        $teams = $tournament->getTeamId()->filter(function($team) {
            return $team->getStatus() === 'approved';
        })->toArray();

        if (count($teams) < 2) {
            return ['success' => false, 'message' => 'Il faut au moins deux équipes pour générer des matchs'];
        }

        // Génère tous les matchs possibles (chaque équipe contre chaque autre équipe)
        $encounters = [];
        for ($i = 0; $i < count($teams); $i++) {
            for ($j = $i + 1; $j < count($teams); $j++) {
                $encounter = new Encounter();
                $encounter->setTournament($tournament);
                $encounter->setBlueTeam($teams[$i]);
                $encounter->setGreenTeam($teams[$j]);
                $encounter->setState('pending');
                $encounter->setScoreBlue(null);
                $encounter->setScoreGreen(null);
                $encounter->setForfeitBlue(false);
                $encounter->setForfeitGreen(false);

                $this->entityManager->persist($encounter);
                $encounters[] = $encounter;
            }
        }

        try {
            $this->entityManager->flush();
            return [
                'success' => true,
                'message' => 'Les matchs ont été générés avec succès',
                'encounters' => $encounters
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Une erreur est survenue lors de la génération des matchs: ' . $e->getMessage()
            ];
        }
    }
}