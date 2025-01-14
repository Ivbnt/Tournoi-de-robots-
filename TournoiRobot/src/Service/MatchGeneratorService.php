<?php
namespace App\Service;

use App\Entity\Tournament;
use App\Entity\Encounter;
use App\Entity\Team;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Psr\Log\LoggerInterface;

class MatchGeneratorService
{
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public function generateMatches(Tournament $tournament, LoggerInterface $logger)
    {
        $logger->critical("################### TRY TRY TRY #############################");

        try {
            if ($tournament->getEncounters()->count() > 0) {
                $logger->critical("################### DES MATCHS EXISTE DEJA #############################");
                return [
                    'success' => false,
                    'message' => 'Des matchs existent déjà pour ce tournoi'
                ];
            }

            $teams = $tournament->getTeamId()->filter(function($team) {
                return $team->getStatus() === 'approved';
            })->toArray();

            foreach ($teams as $team) {
                $logger->critical("################### EQUIPE #############################");
                $logger->critical($team->getTeamName());
            }

            if (empty($teams)) {
                $logger->critical("################### EQUIPE N EXISTE PAS #############################");
                return [
                    'success' => false,
                    'message' => 'Aucune équipe approuvée trouvée'
                ];
            }

            if (count($teams) < 2) {
                $logger->critical("################### MOINS DE 2 EQUIPES #############################");
                return [
                    'success' => false,
                    'message' => 'Il faut au moins deux équipes pour générer des matchs'
                ];
            }

            $this->entityManager->beginTransaction();
            $logger->critical("########################## JE SAIS PAS MOI  ##################################");

            try {
                $encounters = [];
                $teamsCount = count($teams);
                $logger->critical("########################## AVANT LA BOUCLE  ##################################");
                $logger->critical("########################## ". $teamsCount ." ##################################");

                for ($i = 0; $i < $teamsCount; $i++) {
                    for ($j = $i + 1; $j < $teamsCount; $j++) {
                        if (!isset($teams[$i]) || !isset($teams[$j])) {
                            $logger->critical("########################## DANS BOUCLE DE BOUCLE  ##################################");
                            throw new Exception('Index d\'équipe invalide');
                        }

                        $encounter = new Encounter();
                        $encounter->setTournament($tournament);
                        $encounter->setBlueTeam($teams[$i]);
                        $encounter->setGreenTeam($teams[$j]);
                        $encounter->setState('A venir');
                        $encounter->setScoreBlue(null);
                        $encounter->setScoreGreen(null);
                        $encounter->setForfeitBlue(false);
                        $encounter->setForfeitGreen(false);

                        $this->entityManager->persist($encounter);
                        $encounters[] = $encounter;
                    }
                }

                $logger->critical("########################## AVANT LE FLUSH ##################################");
                $this->entityManager->flush();
                $this->entityManager->commit();

                // Map encounters to a format suitable for the response
                $matchesData = array_map(function($encounter) {
                    return [
                        'greenTeam' => $encounter->getGreenTeam()->getTeamName(),
                        'blueTeam' => $encounter->getBlueTeam()->getTeamName()
                    ];
                }, $encounters);

                return [
                    'success' => true,
                    'message' => 'Les matchs ont été générés avec succès',
                    'matches' => $matchesData // Return the generated matches
                ];

            } catch (Exception $e) {
                $logger->critical("################### PROBLEME DANS PROBLEME #############################");
                $this->entityManager->rollback();
                throw $e;
            }
        } catch (Exception $e) {
            $logger->critical("################### JUSTE PROBLEME #############################");
            return [
                'success' => false,
                'message' => 'Une erreur est survenue lors de la génération des matchs: ' . $e->getMessage()
            ];
        }
    }
}