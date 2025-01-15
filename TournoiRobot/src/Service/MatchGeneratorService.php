<?php

namespace App\Service;

use App\Entity\Tournament;
use App\Entity\Encounter;
use App\Entity\Team;
use App\Repository\EncounterRepository;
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

    public function generateMatche(
        Tournament $tournament,
        EncounterRepository $encounterRepository,
        LoggerInterface $logger
    ) {
        try {
            if ($tournament->getEncounters()->count() === $tournament->getTeamId()->count() * ($tournament->getTeamId()->count() - 1) / 2) {
                $logger->critical("################### DES MATCHS EXISTE DEJA EVAN OU QUOICOUBEH UwU ><  #############################");
                return [
                    'success' => false,
                    'message' => 'Des matchs existent déjà pour ce tournoi'
                ];
            }

            $teams = $tournament->getTeamId()->filter(function ($team) {
                return $team->getStatus() === 'approved';
            })->toArray();


            $encounters = $encounterRepository->findByTournament($tournament);

            $teamsWithoutEncounter = [];
            $indexteamsWoutEncounter = [];
            $index = 0;
            foreach ($teams as $team) {
                $logger->critical($team->getTeamName());
                if (!$encounters->findByTeam($team)) {
                    $teamsWithoutEncounter[] = $team;
                    $indexteamsWoutEncounter[] = $index;
                }
                $index++;
            }

            if (empty($teams)) {
                return [
                    'success' => false,
                    'message' => 'Aucune équipe approuvée trouvée'
                ];
            }

            if (count($teams) < 2) {
                return [
                    'success' => false,
                    'message' => 'Il faut au moins deux équipes pour générer des matchs'
                ];
            }

            $this->entityManager->beginTransaction();

            if (!empty($teamsWithoutEncounter)) {
                try {
                    $teamsCount = count($teams);
                    $j = 0;
                    for ($i = 0; $i < $teamsCount; $i++) {
                        if ($i != $indexteamsWoutEncounter[$j]) {
                            $encounter = new Encounter();
                            $encounter->setTournament($tournament);
                            $encounter->setBlueTeam($teamsWithoutEncounter[$j]);
                            $encounter->setGreenTeam($teams[$i]);
                            $encounter->setState('A venir');
                            $encounter->setScoreBlue(null);
                            $encounter->setScoreGreen(null);
                            $encounter->setForfeitBlue(false);
                            $encounter->setForfeitGreen(false);

                            $this->entityManager->persist($encounter);
                            $encounters[] = $encounter;
                            $j++;
                        }
                    }
                    $this->entityManager->flush();
                    $this->entityManager->commit();

                    $matchesData = array_map(function ($encounter) {
                        return [
                            'greenTeam' => $encounter->getGreenTeam()->getTeamName(),
                            'blueTeam' => $encounter->getBlueTeam()->getTeamName()
                        ];
                    }, $encounters);


                    return [
                        'success' => true,
                        'message' => 'Les matchs des nouvelles equipes ont été générés avec succès',
                        'matches' => $matchesData
                    ];
                } catch (Exception $e) {
                    $this->entityManager->rollback();
                    throw $e;
                }
            } else {
                try {
                    $encounters = [];
                    $teamsCount = count($teams);

                    for ($i = 0; $i < $teamsCount; $i++) {
                        for ($j = $i + 1; $j < $teamsCount; $j++) {
                            if (!isset($teams[$i]) || !isset($teams[$j])) {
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

                    $this->entityManager->flush();
                    $this->entityManager->commit();


                    // Map encounters to a format suitable for the response
                    $matchesData = array_map(function ($encounter) {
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
                    $this->entityManager->rollback();
                    throw $e;
                }
            }
        } catch (Exception $e) {
            $logger->critical($e->getMessage());
            return [
                'success' => false,
                'message' => 'Une erreur est survenue lors de la génération des matchs: ' . $e->getMessage()
            ];
        }
    }
}
