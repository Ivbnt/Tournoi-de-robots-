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
use App\Entity\Member;
use App\Repository\TeamRepository;
use App\Repository\TournamentRepository;
use App\Service\ScoreMatchService;
use App\Service\TournamentService;
use App\Form\NewTournamentFormType;
use App\Service\MatchGeneratorService;
use Monolog\Logger;
use Psr\Log\LoggerInterface;
use App\Entity\KnockoutTournament;
use App\Repository\KnockoutTournamentRepository;
use Doctrine\ORM\Mapping\Id;
use Symfony\Component\HttpKernel\KernelInterface;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Symfony\Component\HttpKernel\KernelInterface;

class championnat extends AbstractController
{
    private TournamentService $tournamentService;
    private string $projectDir;

    private string $projectDir;

    public function __construct(KernelInterface $kernel, TournamentService $tournamentService)
    {
        $this->tournamentService = $tournamentService;
        $this->projectDir = $kernel->getProjectDir();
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
    public function indexTournois(Request $request, $id, EncounterRepository $encounterRepository, EntityManagerInterface $entityManager, TournamentRepository $tournamentRepository): Response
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

        $jsonFilePath = $this->projectDir . '/public/schedules/tournament_' . $id . '.json';
        $isScheduleGenerated = file_exists($jsonFilePath);

        // Si le fichier JSON existe, chargez les données pour les afficher
        $schedule = null;
        if ($isScheduleGenerated) {
            $schedule = json_decode(file_get_contents($jsonFilePath), true);
        }


        return $this->render('championnats/tournoisDashBoard.html.twig', [
            'controller_name' => 'TournoisController',
            'user' => $user,
            'tournament' => $tournament,
            'teams' => $teams,
            'form' => $form,
            'hasEncounters' => $hasEncounters,
            'encounters' => $encounters,
            'schedule' => $schedule,
            'isScheduleGenerated' => $isScheduleGenerated,


        ]);
    }

    #[Route('/tournois-nomtournois/{id}', name: 'app_tournois')]
    public function indexTournoisDetails(
        int $id,
        TournamentRepository $tournamentRepository,
        TeamRepository $teamRepository,
        KnockoutTournamentRepository $knockoutRepository,
        EncounterRepository $encounterRepository,
        string $projectDir = null,
    ): Response {
        $user = $this->getUser();
        $tournament = $tournamentRepository->find($id);

        if (!$tournament) {
            throw $this->createNotFoundException('Tournoi non trouvé.');
        }

        // Récupération des équipes approuvées
        $teams = $teamRepository->createQueryBuilder('t')
            ->where('t.tournament = :tournament')
            ->andWhere('t.status = :isApproved')
            ->setParameter('tournament', $tournament)
            ->setParameter('isApproved', 'approved')
            ->orderBy('t.totalPoint', 'DESC')
            ->getQuery()
            ->getResult();

        // Calcul des statistiques des équipes
        $teamStats = [];
        foreach ($teams as $team) {
            $goalScored = 0;
            $goalConceded = 0;

            foreach ($team->getEncounters() as $encounter) {
                if ($encounter->getState() === 'Terminé' && !$encounter->isForfeitGreen()) {
                    $goalScored += $encounter->getScoreGreen() ?? 0;
                    $goalConceded += $encounter->getScoreBlue() ?? 0;
                }
            }

            foreach ($team->getBlueTeamEncounters() as $encounter) {
                if ($encounter->getState() === 'Terminé' && !$encounter->isForfeitBlue()) {
                    $goalScored += $encounter->getScoreBlue() ?? 0;
                    $goalConceded += $encounter->getScoreGreen() ?? 0;
                }
            }

            $teamStats[$team->getId()] = [
                'goalScored' => $goalScored,
                'goalConceded' => $goalConceded,
                'goalAverage' => $goalScored - $goalConceded,
            ];
        }

        usort($teams, function ($a, $b) use ($teamStats) {
            if ($a->getTotalPoint() !== $b->getTotalPoint()) {
                return $b->getTotalPoint() - $a->getTotalPoint();
            }
            return $teamStats[$b->getId()]['goalAverage'] - $teamStats[$a->getId()]['goalAverage'];
        });


        // Vérifiez si un arbre existe sans le créer
        $knockout = $knockoutRepository->findOneBy(['tournament' => $tournament]);
        $encounters = $encounterRepository->findBy(['tournament' => $tournament]);

        // Passez l'arbre seulement s'il existe
        $tree = $knockout ? $this->buildTreeStructure($knockout->getMatches()->toArray(), $knockout->getDepth()) : null;




        $matches = $encounterRepository->findBy(['tournament' => $tournament, 'roundNumber' => 1]);
        $hasOneMatch = false;
        foreach ($matches as $match) {
            if ($match->getGreenTeam() && $match->getBlueTeam()) {
                $hasOneMatch = true;
                break;
            }
        }

        $hasCompletedMatch = false;

        foreach ($matches as $match) {
            if ($match->getState() === 'Terminé' && $match->getGreenTeam() && $match->getBlueTeam()) {
                $hasCompletedMatch = true;
                break;
            }
        }

        $showNextRoundButton = false;
        if ($knockout) {
            $matchesByRound = [];
            $allMatches = $encounterRepository->findBy(['knockoutTournament' => $knockout], ['roundNumber' => 'ASC']);
            foreach ($allMatches as $match) {
                $round = $match->getRoundNumber();
                if (!isset($matchesByRound[$round])) {
                    $matchesByRound[$round] = [];
                }
                $matchesByRound[$round][] = $match;
            }

            // Vérifier le premier round non terminé
            foreach ($matchesByRound as $roundNumber => $matches) {
                $allFinished = true;
                foreach ($matches as $match) {
                    if ($match->getState() !== 'Terminé') {
                        $allFinished = false;
                        break;
                    }
                }
                if ($allFinished) {
                    continue; // Round terminé, passe au suivant
                }

                // Round non terminé trouvé : on ne montre pas le bouton
                $showNextRoundButton = false;
                break;
            }

            // Si tous les matchs d'un round sont terminés, afficher le bouton pour le round suivant
            $showNextRoundButton = $allFinished;
        }

        $showAdjustButton = false;

        if ($knockout) {
            // Récupérer les matchs du premier round
            $firstRoundMatches = $encounterRepository->findBy([
                'knockoutTournament' => $knockout,
                'roundNumber' => 1,
            ]);

            // Vérifier la profondeur optimale
            $optimalDepth = $this->getOptimalDepth(count($teams));

            if ($tree && !empty($firstRoundMatches) && $knockout->getDepth() !== $optimalDepth && $hasOneMatch) {
                $showAdjustButton = true;
            }
        }


        $jsonFilePath = $this->projectDir . '/public/schedules/tournament_' . $id . '.json';
        $isScheduleGenerated = file_exists($jsonFilePath);

        // Si le fichier JSON existe, chargez les données pour les afficher
        $schedule = null;
        if ($isScheduleGenerated) {
            $schedule = json_decode(file_get_contents($jsonFilePath), true);
        }

        $jsonFilePath = $this->projectDir . '/public/schedules/tournament_' . $id . '.json';
        $isScheduleGenerated = file_exists($jsonFilePath);

        // Si le fichier JSON existe, chargez les données pour les afficher
        $schedule = null;
        if ($isScheduleGenerated) {
            $schedule = json_decode(file_get_contents($jsonFilePath), true);
        }

        return $this->render('championnats/tournoiDetails.html.twig', [
            'controller_name' => 'TournoisController',
            'user' => $user,
            'tournament' => $tournament,
            'teams' => $teams,
            'teamStats' => $teamStats,
            'encounters' => $encounters,
            'tree' => $tree,
            'matches' => $matches,
            'hasCompletedMatch' => $hasCompletedMatch,
            'showAdjustButton' => $knockout && $tree && $showAdjustButton,
            'showNextRoundButton' => $showNextRoundButton,
            'schedule' => $schedule,
            'isScheduleGenerated' => $isScheduleGenerated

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
            return $this->redirectToRoute('app_tournoisDashboard', ['id' => $tournamentId]);
        }

        $is_knockout = $request->request->get('isKnockout');
        if ($is_knockout == 'true') {

            $encounter = $encounterRepository->findOneBy([
                'blueTeam' => $equipeBleue,
                'greenTeam' => $equipeVerte,
                'tournament' => $tournament,
                'isKnockout' => true,
            ]);

            if (!$encounter) {
                $encounter = $encounterRepository->findOneBy([
                    'blueTeam' => $equipeVerte,
                    'greenTeam' => $equipeBleue,
                    'tournament' => $tournament,
                    'isKnockout' => true,
                ]);
                if ($encounter) {
                    $tempEquipe = $equipeBleue;
                    $equipeBleue = $equipeVerte;
                    $equipeVerte = $tempEquipe;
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
            if (
                strtoupper($scoreBleu) === 'A' && strtoupper($scoreVert) === 'A'
                || strtoupper($scoreBleu) === 'F' && strtoupper($scoreVert) === 'F'
            ) {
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
                'isKnockout' => false,
            ]);

            if (!$encounter) {
                $encounter = $encounterRepository->findOneBy([
                    'blueTeam' => $equipeVerte,
                    'greenTeam' => $equipeBleue,
                    'tournament' => $tournament,
                    'isKnockout' => false,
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
        }
        return $this->redirectToRoute('app_tournoisDashboard', ['id' => $tournamentId]);
    }

    #[Route('/generate-matches/{tournamentId}', name: 'app_generate_matches', methods: ['GET'])]
    public function generateMatches(
        int $tournamentId,
        TournamentRepository $tournamentRepository,
        MatchGeneratorService $matchGenerator,
        LoggerInterface $logger,
        EncounterRepository $encounterRepository
    ): JsonResponse {
        try {
            $tournament = $tournamentRepository->find($tournamentId);
            if (!$tournament) {
                return new JsonResponse(['error' => 'Tournament not found'], 404);
            }

            $result = $matchGenerator->generateMatche($tournament, $encounterRepository, $logger);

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

    #[Route('/tournoi/{id}', name: 'app_tournoi')]
    public function showTournamentTree(
        int $id,
        TournamentRepository $tournamentRepository,
        KnockoutTournamentRepository $knockoutRepository,
        EncounterRepository $encounterRepository,
        EntityManagerInterface $entityManager,
        Request $request
    ): Response {
        $tournament = $tournamentRepository->find($id);
        if (!$tournament) {
            throw $this->createNotFoundException('Tournoi non trouvé.');
        }

        $knockout = $knockoutRepository->findOneBy(['tournament' => $tournament]);

        // Créer l'arbre s'il n'existe pas
        if (!$knockout) {
            $knockout = new KnockoutTournament();
            $knockout->setTournament($tournament);
            $knockout->setDepth(3); // Exemple : profondeur par défaut
            $entityManager->persist($knockout);
            $entityManager->flush();

            // Créer les rencontres du premier round
            $this->createFirstRoundOnly($tournament, $knockout, $entityManager);
        }

        // Générer la structure de l'arbre
        $tree = $this->buildTreeStructure($knockout->getMatches()->toArray(), $knockout->getDepth());

        return $this->render('championnats/tournoi.html.twig', [
            'tournament' => $tournament,
            'tree' => $tree,
            'knockout' => $knockout,
            'encounters' => $encounters,
            'user' => $user,
        ]);
    }

    private function createFirstRoundOnly(
        Tournament $tournament,
        KnockoutTournament $knockout,
        EntityManagerInterface $entityManager
    ): void {
        $numMatches = pow(2, $knockout->getDepth() - 1);

        for ($i = 0; $i < $numMatches; $i++) {
            $encounter = new Encounter();
            $encounter->setTournament($tournament)
                ->setKnockoutTournament($knockout)
                ->setRoundNumber(1)
                ->setKnockout(true)
                ->setState('À venir')
                ->setGreenTeam(null)
                ->setBlueTeam(null);

            $entityManager->persist($encounter);
        }
        $entityManager->flush();
    }

    private function buildTreeStructure(array $matches, int $depth): array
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
                    'state' => $match->getState()
                ];
            }

            while (count($matchesData) < $expectedMatches) {
                $matchesData[] = [
                    'id' => null,
                    'team1' => 'En attente',
                    'team2' => 'En attente',
                    'score1' => null,
                    'score2' => null,
                    'state' => 'À venir'
                ];
            }

            $tree[] = [
                'round' => $round === $depth ? 'Finale' : "Round $round",
                'matches' => $matchesData
            ];
        }

        return $tree;
    }

    #[Route('/tournois-nomtournois/{id}/create-tree', name: 'create_knockout_tournament', methods: ['POST'])]
    public function createKnockoutTournament(
        int $id,
        Request $request,
        TournamentRepository $tournamentRepository,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$request->isMethod('POST')) {
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_ORGANIZER')) {
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }
        $tournament = $tournamentRepository->find($id);

        if (!$tournament) {
            throw $this->createNotFoundException('Tournoi non trouvé.');
        }

        $existingKnockout = $entityManager->getRepository(KnockoutTournament::class)->findOneBy(['tournament' => $tournament]);
        if ($existingKnockout) {
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }
        // Récupérer la profondeur choisie dans le formulaire
        $depth = (int) $request->request->get('treeDepth', 0);

        if ($depth < 1 || $depth > 5) {
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }

        // Créer le KnockoutTournament
        $knockout = new KnockoutTournament();
        $knockout->setTournament($tournament);
        $knockout->setDepth($depth);
        $entityManager->persist($knockout);
        $entityManager->flush();

        // Ajouter les rencontres du premier round uniquement
        $numMatches = pow(2, $depth - 1);
        for ($i = 0; $i < $numMatches; $i++) {
            $encounter = new Encounter();
            $encounter->setTournament($tournament)
                ->setKnockoutTournament($knockout)
                ->setRoundNumber(1)
                ->setKnockout(true)
                ->setState('À venir')
                ->setGreenTeam(null)
                ->setBlueTeam(null);

            $entityManager->persist($encounter);
        }

        $entityManager->flush();

        return $this->redirectToRoute('app_tournois', ['id' => $id]);
    }

    #[Route('tournois-nomtournois/{id}/delete-tree', name: 'delete_tournament_tree')]
    public function delTree(
        int $id,
        TournamentRepository $tournamentRepository,
        KnockoutTournamentRepository $knockoutRepository,
        EncounterRepository $encounterRepository,
        EntityManagerInterface $entityManager
    ): Response {

        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_ORGANIZER')) {
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }
        $tournament = $tournamentRepository->find($id);

        if (!$tournament) {
            throw $this->createNotFoundException('Tournament not found.');
        }

        $knockout = $knockoutRepository->findOneBy(['tournament' => $tournament]);

        if ($knockout) {
            // Delete all encounters related to the knockout tournament
            $encounters = $encounterRepository->findBy(['knockoutTournament' => $knockout]);
            foreach ($encounters as $encounter) {
                $entityManager->remove($encounter);
            }

            // Delete the knockout tournament
            $entityManager->remove($knockout);
            $entityManager->flush();
        } else {
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }

        return $this->redirectToRoute('app_tournois', ['id' => $id]);
    }

    #[Route('tournois-nomtournois/{id}/add-tree', name: 'add_teams_to_tournament')]
    public function addTeamsToTournament(
        int $id,
        TournamentRepository $tournamentRepository,
        KnockoutTournamentRepository $knockoutRepository,
        EncounterRepository $encounterRepository,
        EntityManagerInterface $entityManager
    ): Response {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_ORGANISATEUR')) {
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }
        $tournament = $tournamentRepository->find($id);
        if (!$tournament) {
            throw $this->createNotFoundException('Tournament not found.');
        }

        $knockout = $knockoutRepository->findOneBy(['tournament' => $tournament]);
        if (!$knockout) {
            throw $this->createNotFoundException('Knockout tournament not found.');
        }
        $firstRoundMatches = $encounterRepository->findBy([
            'knockoutTournament' => $knockout,
            'roundNumber' => 1
        ]);

        foreach ($firstRoundMatches as $match) {
            if ($match->getGreenTeam() || $match->getBlueTeam()) {
                return $this->redirectToRoute('app_tournois', ['id' => $id]);
            }
        }

        // Récupérer les équipes approuvées et les trier par points
        $teams = array_filter(
            $tournament->getTeamId()->toArray(),
            fn($team) => $team->getStatus() === 'approved'
        );
        usort($teams, fn($a, $b) => $b->getTotalPoint() <=> $a->getTotalPoint());

        // Récupérer les matchs du premier round
        $firstRoundMatches = $encounterRepository->findBy([
            'knockoutTournament' => $knockout,
            'roundNumber' => 1
        ]);

        // Assigner les équipes aux matchs existants
        foreach ($firstRoundMatches as $index => $match) {
            // Si le match est déjà terminé, on ne le modifie pas
            if ($match->getState() === 'Terminé') {
                continue;
            }

            // Équipe verte (première équipe du match)
            if (isset($teams[$index * 2])) {
                $match->setGreenTeam($teams[$index * 2]);

                // Équipe bleue (deuxième équipe du match)
                if (isset($teams[$index * 2 + 1])) {
                    $match->setBlueTeam($teams[$index * 2 + 1]);
                    if ($match->getState() !== 'Terminé') {
                        $match->setState('À venir');
                    }
                } else {
                    // Victoire par forfait si pas d'adversaire
                    if ($match->getState() !== 'Terminé') {
                        $match->setState('Terminé');
                        $match->setScoreGreen(1);
                        $match->setScoreBlue(0);
                    }
                }
            } else {
                // Si pas d'équipe verte, le match est automatiquement fini
                $match->setGreenTeam(null);
                $match->setBlueTeam(null);
                $match->setState('Terminé');
                $match->setScoreGreen(0);
                $match->setScoreBlue(0);
            }
        }

        $entityManager->flush();

        return $this->redirectToRoute('app_tournois', ['id' => $id]);
    }

    #[Route('/tournois-nomtournois/{id}/adjust-tree', name: 'adjust_tournament_tree')]
    public function adjustTree(
        int $id,
        TournamentRepository $tournamentRepository,
        KnockoutTournamentRepository $knockoutRepository,
        EncounterRepository $encounterRepository,
        EntityManagerInterface $entityManager
    ): Response {

        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_ORGANISATEUR')) {
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }
        $tournament = $tournamentRepository->find($id);
        if (!$tournament) {
            throw $this->createNotFoundException('Tournament not found.');
        }

        $knockout = $knockoutRepository->findOneBy(['tournament' => $tournament]);
        if (!$knockout) {
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }


        $teams = array_filter($tournament->getTeamId()->toArray(), fn($team) => $team->getStatus() === 'approved');
        $optimalDepth = $this->getOptimalDepth(count($teams));

        if ($knockout->getDepth() !== $optimalDepth) {
            // Supprimer uniquement les matchs du premier round où deux équipes fantômes s'affrontent
            $firstRoundMatches = $encounterRepository->findBy([
                'knockoutTournament' => $knockout,
                'roundNumber' => 1
            ]);


            $hasOneMatch = false;
            foreach ($firstRoundMatches as $match) {
                if ($match->getGreenTeam() && $match->getBlueTeam()) {
                    $hasOneMatch = true;
                    break;
                }
            }

            if (!$hasOneMatch) {
                return $this->redirectToRoute('app_tournois', ['id' => $id]);
            }

            foreach ($firstRoundMatches as $match) {
                if ($match->getGreenTeam() === null && $match->getBlueTeam() === null) {
                    $entityManager->remove($match);
                }
            }

            // Mettre à jour la profondeur
            $knockout->setDepth($optimalDepth);

            $entityManager->flush();

            // Rediriger vers add-teams pour réassigner les équipes
            return $this->redirectToRoute('add_teams_to_tournament', [
                'id' => $id
            ]);
        }
        return $this->redirectToRoute('app_tournois', ['id' => $id]);
    }

    private function getOptimalDepth(int $teamCount): int
    {
        // On compte le nombre de tours nécessaires
        return max(1, ceil(log($teamCount, 2)));
    }

    #[Route('/tournois-nomtournois/{id}/next-tree', name: 'tournament_next_round')]
    public function nextRound(
        int $id,
        TournamentRepository $tournamentRepository,
        KnockoutTournamentRepository $knockoutRepository,
        EncounterRepository $encounterRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $tournament = $tournamentRepository->find($id);
        if (!$tournament) {
            $this->addFlash('error', 'Tournoi non trouvé.');
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }

        $knockout = $knockoutRepository->findOneBy(['tournament' => $tournament]);
        if (!$knockout) {
            $this->addFlash('error', 'Arbre de tournoi non trouvé.');
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }

        $allMatches = $encounterRepository->findBy(
            ['knockoutTournament' => $knockout],
            ['roundNumber' => 'ASC']
        );

        // Regrouper les matches par round
        $matchesByRound = [];
        foreach ($allMatches as $match) {
            $round = $match->getRoundNumber();
            if (!isset($matchesByRound[$round])) {
                $matchesByRound[$round] = [];
            }
            $matchesByRound[$round][] = $match;
        }

        $currentRound = null;
        ksort($matchesByRound);

        foreach ($matchesByRound as $round => $matches) {
            $allFinished = true;
            foreach ($matches as $match) {
                if ($match->getState() !== 'Terminé' && $match->getState() !== 'Annulé') {
                    $allFinished = false;
                    break;
                }
            }

            if ($allFinished) {
                $currentRound = $round;
            } else {
                break;
            }
        }

        if ($currentRound === null) {
            $this->addFlash('error', 'Aucun round terminé trouvé.');
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }

        // Si on atteint le dernier round
        if ($currentRound === $knockout->getDepth()) {
            $this->addFlash('info', 'Le tournoi est terminé.');
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }

        // Créer les matchs du prochain round
        $winners = $this->getWinnersFromRound($matchesByRound[$currentRound]);
        if (count($winners) < 2) {
            $this->addFlash('error', 'Pas assez de gagnants pour le prochain round.');
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }

        $this->createNextRoundMatches(
            $tournament,
            $knockout,
            $winners,
            $currentRound + 1,
            $encounterRepository,
            $entityManager
        );

        return $this->redirectToRoute('app_tournois', ['id' => $id]);
    }





    private function getWinnersFromRound(array $matches): array
    {
        $winners = [];
        foreach ($matches as $match) {
            if ($match->getState() === 'Terminé') {
                $greenTeam = $match->getGreenTeam();
                $blueTeam = $match->getBlueTeam();

                // Gagnant automatique si le match est contre une équipe fantôme
                if ($greenTeam && $blueTeam === null) {
                    $winners[] = $greenTeam;
                    continue;
                }

                if ($blueTeam && $greenTeam === null) {
                    $winners[] = $blueTeam;
                    continue;
                }

                // Cas où les deux équipes sont présentes
                if ($greenTeam && $blueTeam) {
                    // Gestion des forfaits
                    if ($match->isForfeitGreen() && !$match->isForfeitBlue()) {
                        $winners[] = $blueTeam; // Équipe bleue gagne car équipe verte forfait
                    } elseif ($match->isForfeitBlue() && !$match->isForfeitGreen()) {
                        $winners[] = $greenTeam; // Équipe verte gagne car équipe bleue forfait
                    } elseif ($match->isForfeitGreen() && $match->isForfeitBlue()) {
                        $winners[] = null; // Aucun gagnant, match annulé ou équipe fantôme gagnante
                    } else {
                        // Pas de forfaits, appliquer les règles normales
                        if ($match->getScoreGreen() > $match->getScoreBlue()) {
                            $winners[] = $greenTeam;
                        } elseif ($match->getScoreGreen() < $match->getScoreBlue()) {
                            $winners[] = $blueTeam;
                        } else {
                            // En cas d'égalité, comparer les points totaux
                            $winner = ($greenTeam->getTotalPoint() > $blueTeam->getTotalPoint())
                                ? $greenTeam
                                : $blueTeam;
                            $winners[] = $winner;
                        }
                    }
                }
            }
        }
        return $winners;
    }



    private function createNextRoundMatches(
        Tournament $tournament,
        KnockoutTournament $knockout,
        array $winners,
        int $nextRound,
        EncounterRepository $encounterRepository,
        EntityManagerInterface $entityManager
    ): void {
        $existingMatches = $encounterRepository->findBy([
            'knockoutTournament' => $knockout,
            'roundNumber' => $nextRound,
        ]);

        if (!empty($existingMatches)) {
            dump("Matches for round $nextRound already exist");
            return;
        }

        $numMatches = ceil(count($winners) / 2);
        while (count($winners) < $numMatches * 2) {
            $winners[] = null;
        }

        $pairs = array_chunk($winners, 2);
        foreach ($pairs as $pair) {
            $encounter = new Encounter();
            $encounter->setTournament($tournament)
                ->setKnockoutTournament($knockout)
                ->setRoundNumber($nextRound)
                ->setKnockout(true)
                ->setGreenTeam($pair[0] ?? null)
                ->setBlueTeam($pair[1] ?? null)
                ->setState($pair[1] === null ? 'Terminé' : 'À venir');

            if ($pair[1] === null && $pair[0] !== null) {
                $encounter->setScoreGreen(1);
                $encounter->setScoreBlue(0);
            }

            $entityManager->persist($encounter);
        }

        $entityManager->flush();
    }


    #[Route('/tournois-dashboard/{tournamentId}/delete-tournament', name: 'app_delete_tournament', methods: ['POST'])]
    public function deleteTournament(
        EntityManagerInterface $entityManager,
        Request $request,
        TournamentRepository $tournamentRepository,
        int $tournamentId
    ): JsonResponse {
        try {
            // Find the tournament
            $tournament = $tournamentRepository->find($tournamentId);

            if (!$tournament) {
                return new JsonResponse(['error' => 'Tournament not found'], 404);
            }

            // Start a transaction
            $entityManager->beginTransaction();

            // Step 1: Delete related knockout tournaments
            $knockoutTournaments = $tournament->getKnockoutTournaments();
            foreach ($knockoutTournaments as $knockoutTournament) {
                $entityManager->remove($knockoutTournament);
            }

            // Step 2: Delete related encounters
            $encounters = $tournament->getEncounters();
            foreach ($encounters as $encounter) {
                $entityManager->remove($encounter);
            }

            // Step 3: Delete related teams
            $teams = $tournament->getTeamId();
            foreach ($teams as $team) {
                $entityManager->remove($team);
            }

            // Step 4: Delete the tournament
            $entityManager->remove($tournament);

            // Commit the transaction
            $entityManager->flush();
            $entityManager->commit();

            return new JsonResponse(['success' => true]);
        } catch (\Exception $e) {
            // Rollback the transaction on error
            if ($entityManager->getConnection()->isTransactionActive()) {
                $entityManager->rollback();
            }

            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
    }

    #[Route('/generate-schedule/{id}', name: 'app_generate_schedule', methods: ['POST'])]
    public function generateSchedule(
        int $id,
        Request $request,
        TournamentRepository $tournamentRepository,
        EncounterRepository $encounterRepository
    ): Response {
        $tournament = $tournamentRepository->find($id);

        if (!$tournament) {
            throw $this->createNotFoundException('Tournoi non trouvé.');
        }

        // Récupérer les paramètres du formulaire
        $dayStart = $request->request->get('dayStart', '09:00');
        $dayEnd = $request->request->get('dayEnd', '18:00');
        $matchDuration = (int) $request->request->get('matchDuration', 60); // en minutes
        $numberOfDays = (int) $request->request->get('numberOfDays', 1);

        // Récupérer les rencontres
        $encounters = $encounterRepository->findBy(['tournament' => $tournament]);

        $currentDay = $tournament->getStartDate();
        $currentTime = new \DateTime($dayStart);
        $dayEndTime = new \DateTime($dayEnd);
        $scheduleMatches = [];

        foreach ($encounters as $encounter) {
            // Ignorer les matchs entre deux équipes null
            if ($encounter->getBlueTeam() === null && $encounter->getGreenTeam() === null) {
                continue;
            }

            // Passer à un nouveau jour si l'heure dépasse la fin de la journée
            if ($currentTime >= $dayEndTime) {
                $currentTime = new \DateTime($dayStart);
                $currentDay->modify('+1 day');
                if (--$numberOfDays < 0) {
                    break;
                }
            }

            // Ajouter une pause déjeuner à 12:00
            if ($currentTime->format('H:i') === '12:00') {
                $scheduleMatches[] = [
                    'time' => $currentDay->format('Y-m-d') . ' 12:00',
                    'blueTeam' => null,
                    'greenTeam' => null,
                    'state' => 'Pause déjeuner',
                ];
                $currentTime->modify('+120 minutes'); // Pause de 2 heures
            }

            // Ajouter le match (sans les scores)
            $scheduleMatches[] = [
                'time' => $currentDay->format('Y-m-d') . ' ' . $currentTime->format('H:i'),
                'blueTeam' => $encounter->getBlueTeam()?->getTeamName(),
                'greenTeam' => $encounter->getGreenTeam()?->getTeamName(),
                'state' => $encounter->getState(),
                'roundNumber' => $encounter->getRoundNumber(),
            ];

            // Avancer l'heure pour le prochain match
            $currentTime->modify("+{$matchDuration} minutes");
        }

        $schedule = [
            'dayStart' => $dayStart,
            'dayEnd' => $dayEnd,
            'matchDuration' => $matchDuration,
            'numberOfDays' => $numberOfDays,
            'matches' => $scheduleMatches,
        ];

        $jsonFilePath = $this->projectDir . '/public/schedules/tournament_' . $id . '.json';
        file_put_contents($jsonFilePath, json_encode($schedule, JSON_PRETTY_PRINT));

        return $this->redirectToRoute('app_tournois', ['id' => $id]);
    }

    #[Route('/update-schedule/{id}', name: 'app_update_schedule', methods: ['POST'])]
    public function updateSchedule(
        int $id,
        TournamentRepository $tournamentRepository,
        EncounterRepository $encounterRepository
    ): Response {
        $tournament = $tournamentRepository->find($id);

        if (!$tournament) {
            throw $this->createNotFoundException('Tournoi non trouvé.');
        }

        $jsonFilePath = $this->projectDir . '/public/schedules/tournament_' . $id . '.json';

        if (!file_exists($jsonFilePath)) {
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }

        // Charger les paramètres existants du planning
        $existingSchedule = json_decode(file_get_contents($jsonFilePath), true);
        $dayStart = $existingSchedule['dayStart'];
        $dayEnd = $existingSchedule['dayEnd'];
        $matchDuration = $existingSchedule['matchDuration'];
        $numberOfDays = $existingSchedule['numberOfDays'];

        // Supprimer l'ancien planning pour le remplacer
        $scheduleMatches = [];

        $currentDay = $tournament->getStartDate();
        $currentTime = new \DateTime($dayStart);
        $dayEndTime = new \DateTime($dayEnd);

        $allEncounters = $encounterRepository->findBy(['tournament' => $tournament]);

        foreach ($allEncounters as $encounter) {
            // Ignorer les matchs entre deux équipes null
            if ($encounter->getBlueTeam() === null && $encounter->getGreenTeam() === null) {
                continue;
            }

            // Passer à un nouveau jour si l'heure dépasse la fin de la journée
            if ($currentTime >= $dayEndTime) {
                $currentTime = new \DateTime($dayStart);
                $currentDay->modify('+1 day');
                if (--$numberOfDays < 0) {
                    break;
                }
            }

            // Ajouter une pause déjeuner à 12:00
            if ($currentTime->format('H:i') === '12:00') {
                $scheduleMatches[] = [
                    'time' => $currentDay->format('Y-m-d') . ' 12:00',
                    'blueTeam' => null,
                    'greenTeam' => null,
                    'state' => 'Pause déjeuner',
                ];
                $currentTime->modify('+120 minutes'); // Pause de 2 heures
            }

            // Ajouter le match (sans les scores)
            $scheduleMatches[] = [
                'time' => $currentDay->format('Y-m-d') . ' ' . $currentTime->format('H:i'),
                'blueTeam' => $encounter->getBlueTeam()?->getTeamName(),
                'greenTeam' => $encounter->getGreenTeam()?->getTeamName(),
                'state' => $encounter->getState(),
                'roundNumber' => $encounter->getRoundNumber(),
            ];

            // Avancer l'heure pour le prochain match
            $currentTime->modify("+{$matchDuration} minutes");
        }

        // Créer le nouveau planning
        $updatedSchedule = [
            'dayStart' => $dayStart,
            'dayEnd' => $dayEnd,
            'matchDuration' => $matchDuration,
            'numberOfDays' => $numberOfDays,
            'matches' => $scheduleMatches,
        ];

        // Écraser l'ancien JSON avec le nouveau planning
        file_put_contents($jsonFilePath, json_encode($updatedSchedule, JSON_PRETTY_PRINT));

        return $this->redirectToRoute('app_tournois', ['id' => $id]);
    }

    #[Route('/import-schedule/{id}', name: 'app_import_schedule', methods: ['POST'])]
    public function importSchedule(
        int $id,
        Request $request,
        TournamentRepository $tournamentRepository
    ): Response {
        $tournament = $tournamentRepository->find($id);

        if (!$tournament) {
            throw $this->createNotFoundException('Tournoi non trouvé.');
        }

        $jsonFilePath = $this->projectDir . '/public/schedules/tournament_' . $id . '.json';

        // Vérifier si un planning existe déjà
        if (file_exists($jsonFilePath)) {
            $this->addFlash('error', 'Un planning existe déjà pour ce tournoi.');
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }

        // Récupérer le fichier téléchargé
        $uploadedFile = $request->files->get('scheduleFile');

        if (!$uploadedFile || $uploadedFile->getClientOriginalExtension() !== 'json') {
            $this->addFlash('error', 'Veuillez importer un fichier JSON valide.');
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }

        // Valider et sauvegarder le fichier
        try {
            $scheduleData = json_decode(file_get_contents($uploadedFile->getPathname()), true);

            // Valider la structure du JSON
            if (!isset($scheduleData['matches'], $scheduleData['dayStart'], $scheduleData['dayEnd'], $scheduleData['matchDuration'], $scheduleData['numberOfDays'])) {
                $this->addFlash('error', 'Fichier JSON invalide ou structure incorrecte.');
                return $this->redirectToRoute('app_tournois', ['id' => $id]);
            }

            // Enregistrer le fichier dans le dossier des plannings
            file_put_contents($jsonFilePath, json_encode($scheduleData, JSON_PRETTY_PRINT));

            $this->addFlash('success', 'Le planning a été importé avec succès.');
        } catch (\Exception $e) {
            $this->addFlash('error', 'Une erreur est survenue lors de l\'importation : ' . $e->getMessage());
        }

        return $this->redirectToRoute('app_tournois', ['id' => $id]);
    }

    #[Route('/delete-schedule/{id}', name: 'app_delete_schedule', methods: ['POST'])]
    public function deleteSchedule(
        int $id,
        TournamentRepository $tournamentRepository
    ): Response {
        $tournament = $tournamentRepository->find($id);

        if (!$tournament) {
            throw $this->createNotFoundException('Tournoi non trouvé.');
        }

        $jsonFilePath = $this->projectDir . '/public/schedules/tournament_' . $id . '.json';

        // Vérifier si le fichier existe
        if (!file_exists($jsonFilePath)) {
            $this->addFlash('error', 'Aucun planning trouvé pour ce tournoi.');
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }

        try {
            // Supprimer le fichier
            unlink($jsonFilePath);
            $this->addFlash('success', 'Le planning a été supprimé avec succès.');
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de la suppression du planning : ' . $e->getMessage());
        }

        return $this->redirectToRoute('app_tournois', ['id' => $id]);
    }

    #[Route('/export-ical/{id}', name: 'app_export_ical', methods: ['GET'])]
    public function exportIcal(int $id, TournamentRepository $tournamentRepository): Response
    {
        $tournament = $tournamentRepository->find($id);

        if (!$tournament) {
            throw $this->createNotFoundException('Tournoi non trouvé.');
        }

        $jsonFilePath = $this->projectDir . '/public/schedules/tournament_' . $id . '.json';

        if (!file_exists($jsonFilePath)) {
            $this->addFlash('error', 'Aucun planning trouvé pour ce tournoi.');
            return $this->redirectToRoute('app_tournois', ['id' => $id]);
        }

        $schedule = json_decode(file_get_contents($jsonFilePath), true);
        $events = $schedule['matches'] ?? [];

        // Construire le contenu iCal
        $ical = "BEGIN:VCALENDAR\r\n";
        $ical .= "VERSION:2.0\r\n";
        $ical .= "PRODID:-//VotreOrganisation//NONSGML v1.0//EN\r\n";

        foreach ($events as $event) {
            if (isset($event['time'], $event['blueTeam'], $event['greenTeam']) && $event['blueTeam'] && $event['greenTeam']) {
                $startTime = new \DateTime($event['time']);
                $endTime = clone $startTime;
                $endTime->modify('+60 minutes'); // Durée par défaut de 1 heure, ajustez si nécessaire

                $ical .= "BEGIN:VEVENT\r\n";
                $ical .= "UID:" . uniqid() . "@votreorganisation.com\r\n";
                $ical .= "DTSTAMP:" . $startTime->format('Ymd\THis\Z') . "\r\n";
                $ical .= "DTSTART:" . $startTime->format('Ymd\THis\Z') . "\r\n";
                $ical .= "DTEND:" . $endTime->format('Ymd\THis\Z') . "\r\n";
                $ical .= "SUMMARY:Match: " . $event['blueTeam'] . " vs " . $event['greenTeam'] . "\r\n";
                $ical .= "DESCRIPTION:État: " . ($event['state'] ?? 'À venir') . "\r\n";
                $ical .= "END:VEVENT\r\n";
            }
        }

        $ical .= "END:VCALENDAR\r\n";

        // Retourner le fichier iCal en réponse
        $response = new Response($ical);
        $response->headers->set('Content-Type', 'text/calendar');
        $response->headers->set('Content-Disposition', 'attachment; filename="tournament_' . $id . '.ics"');

        return $response;
    }
}
