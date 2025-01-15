<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Encounter;
use App\Entity\Tournament;
use App\Repository\UserRepository;
use App\Repository\EncounterRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;
use App\Repository\TeamRepository;
use App\Repository\TournamentRepository;
use App\Service\ScoreMatchService;
use App\Service\TournamentService;
use App\Form\NewTournamentFormType;
use App\Service\MatchGeneratorService;
use Monolog\Logger;
use Psr\Log\LoggerInterface;

class championnat extends AbstractController
{
    private TournamentService $tournamentService;

    public function __construct(TournamentService $tournamentService)
    {
        $this->tournamentService = $tournamentService;
    }

    #[Route('/championnat', name: 'app_championnat')]
    public function index(TournamentRepository $tournamentRepository): Response
    {
        $user = $this->getUser();
        $ingoingTournaments = $this->tournamentService->ongoingTournament($tournamentRepository);
        $endedTournaments = $this->tournamentService->endedTournament($tournamentRepository);
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('championnats/championnat.html.twig', [
            'controller_name' => 'ChampionnatController',
            'user' => $user,
            'ingoingTournaments' => $ingoingTournaments,
            'endedTournaments' => $endedTournaments
        ]);
    }

    #[Route('/tournois-dashboard/{id}', name: 'app_tournoisDashboard')]
    public function indexTournois(Request $request, $id, EncounterRepository $encounterRepository, EntityManagerInterface $entityManager,TournamentRepository $tournamentRepository): Response
    {
        $user = $this->getUser();
        $tournament = $tournamentRepository->find($id);
        $form = $this->createForm(NewTournamentFormType::class, $tournament);
        $teams = $tournament->getTeamId();
        $form->handleRequest($request);
        //$error = $authenticationUtils->getLastAuthenticationError();


        $encounters = $tournament->getEncounters();
        $hasEncounters = !$encounters->isEmpty();

        if ($form->isSubmitted() && $form->isValid()) {

            $entityManager->persist($tournament);
            $entityManager->flush();

            return $this->redirectToRoute('app_home');
        }

        return $this->render('championnats/tournoisDashBoard.html.twig', [
            'controller_name' => 'TournoisController',
            'user' => $user,
            'tournament' => $tournament,
            'teams' => $teams,
            'form' => $form,
            'hasEncounters' => $hasEncounters, 
            'encounters' => $encounters,

        ]);
    }

    #[Route('/tournois-nomtournois/{id}', name: 'app_tournois')]
public function indexTournoisDetails(
    int $id,
    TournamentRepository $tournamentRepository,
    TeamRepository $teamRepository,
    EncounterRepository $encounterRepository
): Response {
    $user = $this->getUser();
    $tournament = $tournamentRepository->find($id);

    // Récupérer les équipes
    $teams = $teamRepository->createQueryBuilder('t')
        ->where('t.tournament = :tournament')
        ->andWhere('t.status = :isApproved')
        ->setParameter('tournament', $tournament)
        ->setParameter('isApproved', 'approved')
        ->orderBy('t.totalPoint', 'DESC')
        ->getQuery()
        ->getResult();

    // Calculer les statistiques pour chaque équipe
    $teamStats = [];
    foreach ($teams as $team) {
        $goalScored = 0;
        $goalConceded = 0;

        // Matchs en tant qu'équipe verte
        foreach ($team->getEncounters() as $encounter) {
            if ($encounter->getState() === 'Terminé' && !$encounter->isForfeitGreen()) {
                $goalScored += $encounter->getScoreGreen() ?? 0;
                $goalConceded += $encounter->getScoreBlue() ?? 0;
            }
        }

        // Matchs en tant qu'équipe bleue
        foreach ($team->getBlueTeamEncounters() as $encounter) {
            if ($encounter->getState() === 'Terminé' && !$encounter->isForfeitBlue()) {
                $goalScored += $encounter->getScoreBlue() ?? 0;
                $goalConceded += $encounter->getScoreGreen() ?? 0;
            }
        }

        $teamStats[$team->getId()] = [
            'goalScored' => $goalScored,
            'goalConceded' => $goalConceded,
            'goalAverage' => $goalScored - $goalConceded
        ];
    }

    // Trier les équipes par points puis par goal average
    usort($teams, function ($a, $b) use ($teamStats) {
        if ($a->getTotalPoint() !== $b->getTotalPoint()) {
            return $b->getTotalPoint() - $a->getTotalPoint();
        }
        return $teamStats[$b->getId()]['goalAverage'] - $teamStats[$a->getId()]['goalAverage'];
    });

    // Récupérer les rencontres liées au tournoi
    $encounters = $encounterRepository->findBy(['tournament' => $tournament]);

    return $this->render('championnats/tournoiDetails.html.twig', [
        'controller_name' => 'TournoisController',
        'user' => $user,
        'tournament' => $tournament,
        'teams' => $teams,
        'teamStats' => $teamStats,
        'encounters' => $encounters, // Ajouter les rencontres au rendu
    ]);
}


    #[Route('/set-score-done/{tournamentId}', name: 'app_admin_set_score_done', methods: 'POST')]
    public function setScoreDone(
        Request $request,
        TeamRepository $teamRepository,
        TournamentRepository $tournamentRepository,
        EncounterRepository $encounterRepository,
        EntityManagerInterface $entityManager,
        int $tournamentId
    ): Response {

        $equipeBleueId = $request->request->get('id1');
        $equipeVerteId = $request->request->get('id2');
        $scoreBleu = $request->request->get('scoreBleu');
        $scoreVert = $request->request->get('scoreVert');

        $tournament = $tournamentRepository->find($tournamentId);
        $equipeBleue = $teamRepository->find($equipeBleueId);
        $equipeVerte = $teamRepository->find($equipeVerteId);

        if (!$tournament || !$equipeBleue || !$equipeVerte) {
            $this->addFlash('error', 'Données invalides.');
            return $this->redirectToRoute('app_tournoisDashboard', ['id' => $tournamentId]);
        }

        $is_knockout = $request->request->get('is_knockout');
        if($is_knockout == 'true'){

        $is_knockout = $request->request->get('is_knockout');
        if($is_knockout == 'true'){

            $encounter = $encounterRepository->findOneBy([
                'blueTeam' => $equipeBleue,
                'greenTeam' => $equipeVerte,
                'tournament' => $tournament,
                'is_knockout' => true,
            ]);
            $encounter = $encounterRepository->findOneBy([
                'blueTeam' => $equipeBleue,
                'greenTeam' => $equipeVerte,
                'tournament' => $tournament,
                'is_knockout' => true,
            ]);

            if (!$encounter) {
                $encounter = $encounterRepository->findOneBy([
                    'blueTeam' => $equipeVerte,
                    'greenTeam' => $equipeBleue,
                    'tournament' => $tournament,
                    'is_knockout' => true,
                ]);
                if ($encounter) {
                    $tempEquipe = $equipeBleue;
                    $equipeBleue = $equipeVerte;
                    $equipeVerte = $tempEquipe;
            if (!$encounter) {
                $encounter = $encounterRepository->findOneBy([
                    'blueTeam' => $equipeVerte,
                    'greenTeam' => $equipeBleue,
                    'tournament' => $tournament,
                    'is_knockout' => true,
                ]);
                if ($encounter) {
                    $tempEquipe = $equipeBleue;
                    $equipeBleue = $equipeVerte;
                    $equipeVerte = $tempEquipe;

                    $tempScore = $scoreBleu;
                    $scoreBleu = $scoreVert;
                    $scoreVert = $tempScore;
                }
            }
                    $tempScore = $scoreBleu;
                    $scoreBleu = $scoreVert;
                    $scoreVert = $tempScore;
                }
            }

            if (strtoupper($scoreBleu) === 'F' && strtoupper($scoreVert) === 'F') {
                $encounter->setScoreBlue(0);
                $encounter->setScoreGreen(0);
                $encounter->setForfeitBlue(true);
                $encounter->setForfeitGreen(true);
            } elseif (strtoupper($scoreBleu) === 'F') {
                $encounter->setScoreBlue(0);
                $encounter->setScoreGreen(0);
                $encounter->setForfeitBlue(true);
                $encounter->setForfeitGreen(false);
            } elseif (strtoupper($scoreVert) === 'F') {
                $encounter->setScoreBlue(0);
                $encounter->setScoreGreen(0);
                $encounter->setForfeitBlue(false);
                $encounter->setForfeitGreen(true);

            } else {
                $encounter->setScoreBlue((int)$scoreBleu);
                $encounter->setScoreGreen((int)$scoreVert);
                $encounter->setForfeitBlue(false);
                $encounter->setForfeitGreen(false);
            }
            $encounter->setState("Terminé");
            if (strtoupper($scoreBleu) === 'A' && strtoupper($scoreVert) === 'A'
            || strtoupper($scoreBleu) === 'F' && strtoupper($scoreVert) === 'F'){
                $encounter->setScoreBlue(0);
                $encounter->setScoreGreen(0);
                $encounter->setForfeitGreen(true);
                $encounter->setForfeitGreen(true);
                $encounter->setState("Annulé");
            }
            

            $entityManager->persist($encounter);
            $entityManager->persist($equipeBleue);
            $entityManager->persist($equipeVerte);
            $entityManager->flush();

            $this->addFlash('success', 'Les scores ont été mis à jour avec succès.');
            return $this->redirectToRoute('app_tournoisDashboard', ['id' => $tournamentId]);

        } else {
            
                $encounter = $encounterRepository->findOneBy([
                'blueTeam' => $equipeBleue,
                'greenTeam' => $equipeVerte,
                'tournament' => $tournament,
                'is_knockout' => false,
            ]);

            if (!$encounter) {
                $encounter = $encounterRepository->findOneBy([
                    'blueTeam' => $equipeVerte,
                    'greenTeam' => $equipeBleue,
                    'tournament' => $tournament,
                    'is_knockout' => false,
                ]);
                if ($encounter) {
                    $tempEquipe = $equipeBleue;
                    $equipeBleue = $equipeVerte;
                    $equipeVerte = $tempEquipe;

                    $tempScore = $scoreBleu;
                    $scoreBleu = $scoreVert;
                    $scoreVert = $tempScore;
                }
            }

            if (!$encounter) {
                $this->addFlash('error', 'Aucune rencontre trouvée pour ces équipes.');
                return $this->redirectToRoute('app_tournoisDashboard', ['id' => $tournamentId]);
            }

            $oldScoreBleu = $encounter->getScoreBlue();
            $oldScoreVert = $encounter->getScoreGreen();

            if ($oldScoreBleu !== null && $oldScoreVert !== null) {
                if ($oldScoreBleu === 'F') {
                    $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() + 1);
                    $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() - 1);
                } elseif ($oldScoreVert === 'F') {
                    $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() + 1);
                    $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() - 1);
                } elseif ($oldScoreBleu === $oldScoreVert) {
                    $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() - 1);
                    $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() - 1);
                } elseif ($oldScoreBleu > $oldScoreVert) {
                    $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() - 3);
                } else {
                    $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() - 3);
                }
            }

            if (strtoupper($scoreBleu) === 'F' && strtoupper($scoreVert) === 'F') {
                $encounter->setScoreBlue(0);
                $encounter->setScoreGreen(0);
                $encounter->setForfeitBlue(true);
                $encounter->setForfeitGreen(true);
                $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() - 1);
                $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() - 1);
            } elseif (strtoupper($scoreVert) === 'F') {
                $encounter->setScoreBlue(3);
                $encounter->setScoreGreen(0);
                $encounter->setForfeitBlue(false);
                $encounter->setForfeitGreen(true);
                $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() + 1);
                $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() - 1);
            } elseif (strtoupper($scoreBleu) === 'F') {
                $encounter->setScoreBlue(0);
                $encounter->setScoreGreen(3);
                $encounter->setForfeitBlue(true);
                $encounter->setForfeitGreen(false);
                $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() - 1);
                $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() + 1);
            } else {
                $encounter->setScoreBlue((int)$scoreBleu);
                $encounter->setScoreGreen((int)$scoreVert);
                $encounter->setForfeitBlue(false);
                $encounter->setForfeitGreen(false);
                if ($encounter->getScoreBlue() === $encounter->getScoreGreen()) {
                    $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() + 1);
                    $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() + 1);
                } elseif ($encounter->getScoreBlue() > $encounter->getScoreGreen()) {
                    $equipeBleue->setTotalPoint($equipeBleue->getTotalPoint() + 3);
                } else {
                    $equipeVerte->setTotalPoint($equipeVerte->getTotalPoint() + 3);
                }
            }
            $encounter->setState("Terminé");
            if (strtoupper($scoreBleu) === 'A' && strtoupper($scoreVert) === 'A') {
                $encounter->setForfeitBlue(false);
                $encounter->setForfeitGreen(false);
                $encounter->setState("Annulé");
            }

            $entityManager->persist($encounter);
            $entityManager->persist($equipeBleue);
            $entityManager->persist($equipeVerte);
            $entityManager->flush();

            $this->addFlash('success', 'Les scores ont été mis à jour avec succès.');
            return $this->redirectToRoute('app_tournoisDashboard', ['id' => $tournamentId]);
        }
    }

    #[Route('/generate-matches/{tournamentId}', name: 'app_generate_matches', methods: ['GET'])]
    public function generateMatches(int $tournamentId,TournamentRepository $tournamentRepository,MatchGeneratorService $matchGenerator,LoggerInterface $logger): JsonResponse {
        try {
            $tournament = $tournamentRepository->find($tournamentId);
            if (!$tournament) {
                return new JsonResponse(['error' => 'Tournament not found'], 404);
            }

            // Generate matches using the service
            $result = $matchGenerator->generateMatches($tournament, $logger);

            if (!$result['success']) {
                return new JsonResponse(['error' => $result['message']], 400);
            }

            // Return success response with generated matches
            return new JsonResponse([
                'success' => true,
                'message' => 'Matches generated successfully.',
                'matches' => $result['matches'] // Ensure this property exists
            ]);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Une erreur est survenue lors de la génération des matchs: ' . $e->getMessage()], 500);
        }
    }

    #[Route('/tournois-dashboard/{tournamentId}/change-team-status', name: 'app_change_team_status', methods: ['POST'])]
    public function changeTeamStatus(
        EntityManagerInterface $entityManager,
        Request $request,
        TeamRepository $teamRepository,
        $tournamentId
    ): Response {
        try {
            $data = json_decode($request->getContent(), true);

            if (!isset($data['teamId']) || !isset($data['status'])) {
                return new JsonResponse(['error' => 'Missing teamId or status'], 400);
            }

            $teamId = (int)$data['teamId'];
            $status = $data['status'];

            $team = $teamRepository->find($teamId);

            if (!$team) {
                return new JsonResponse(['error' => 'Team not found'], 404);
            }

            $team->setStatus($status);
            $entityManager->persist($team);
            $entityManager->flush();

            return new JsonResponse(['success' => true]);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
    }


    #[Route('/planning-tournament/{tournamentId}', name: 'app_planning_tournament')]
    public function getEncounter(
        int $tournamentId,
        TournamentRepository $tournamentRepository,
        EncounterRepository $encounterRepository
    ): Response {
        // Récupérer le tournoi
        $tournament = $tournamentRepository->find($tournamentId);

        if (!$tournament) {
            throw $this->createNotFoundException('Tournoi introuvable.');
        }

        // Récupérer les rencontres associées au tournoi
        $encounters = $encounterRepository->findBy(['tournament' => $tournament]);

        // Récupérer l'utilisateur
        $user = $this->getUser();

        // Transmettre les variables au template
        return $this->render('championnats/planningChampionnat.html.twig', [
            'tournament' => $tournament,
            'encounters' => $encounters,
            'user' => $user,
        ]);
    }
}
