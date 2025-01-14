<?php

namespace App\Controller;

use App\Entity\KnockoutTournament;
use App\Entity\Encounter;
use App\Entity\Tournament;
use App\Entity\Team;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\TournamentRepository;
use App\Repository\TeamRepository;
use App\Repository\KnockoutTournamentRepository;
use App\Repository\EncounterRepository;
use Doctrine\ORM\EntityManagerInterface;

class TreeController extends AbstractController
{

    #[Route('/tournament/{id}/tree/{depth}', name: 'tournament_tree')]
    public function showTree(
        int $id,
        int $depth,
        TournamentRepository $tournamentRepository,
        KnockoutTournamentRepository $knockoutRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $tournament = $tournamentRepository->find($id);
        if (!$tournament) {
            throw $this->createNotFoundException('Tournament not found.');
        }

        $knockout = $knockoutRepository->findOneBy(['tournament' => $tournament]);

        if (!$knockout) {
            // Création de l'arbre vide
            $knockout = new KnockoutTournament();
            $knockout->setDepth($depth);
            $knockout->setTournament($tournament);
            $entityManager->persist($knockout);

            // Créer tous les matchs vides pour chaque round
            $this->createFirstRoundOnly($tournament, $knockout, $entityManager);

            $entityManager->flush();
        }

        $matches = $knockout->getMatches();
        $tree = $this->buildTreeStructure($matches->toArray(), $knockout->getDepth());

        return $this->render('tournament/tree.html.twig', [
            'tournament' => $tournament,
            'tree' => $tree,
            'knockout' => $knockout
        ]);
    }

    #[Route('/tournament/{id}/add-teams', name: 'add_teams_to_tournament')]
    public function addTeamsToTournament(
        int $id,
        TournamentRepository $tournamentRepository,
        KnockoutTournamentRepository $knockoutRepository,
        EncounterRepository $encounterRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $tournament = $tournamentRepository->find($id);
        if (!$tournament) {
            throw $this->createNotFoundException('Tournament not found.');
        }

        $knockout = $knockoutRepository->findOneBy(['tournament' => $tournament]);
        if (!$knockout) {
            throw $this->createNotFoundException('Knockout tournament not found.');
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
            if ($match->getState() === 'fini') {
                continue;
            }

            // Équipe verte (première équipe du match)
            if (isset($teams[$index * 2])) {
                $match->setGreenTeam($teams[$index * 2]);

                // Équipe bleue (deuxième équipe du match)
                if (isset($teams[$index * 2 + 1])) {
                    $match->setBlueTeam($teams[$index * 2 + 1]);
                    if ($match->getState() !== 'fini') {
                        $match->setState('À venir');
                    }
                } else {
                    // Victoire par forfait si pas d'adversaire
                    if ($match->getState() !== 'fini') {
                        $match->setState('fini');
                        $match->setScoreGreen(1);
                        $match->setScoreBlue(0);
                    }
                }
            } else {
                // Si pas d'équipe verte, le match est automatiquement fini
                $match->setGreenTeam(null);
                $match->setBlueTeam(null);
                $match->setState('fini');
                $match->setScoreGreen(0);
                $match->setScoreBlue(0);
            }
        }

        $entityManager->flush();

        return $this->redirectToRoute('tournament_tree', [
            'id' => $id,
            'depth' => $knockout->getDepth()
        ]);
    }

    #[Route('/select-tournament', name: 'select_tournament')]
    public function selectTournament(
        TournamentRepository $tournamentRepository,
        KnockoutTournamentRepository $knockoutRepository,
        Request $request
    ): Response {
        $tournaments = $tournamentRepository->findAll();

        if ($request->isMethod('POST')) {
            $selectedTournamentId = $request->request->get('tournamentId');
            $requestedDepth = (int) $request->request->get('treeDepth');
            $tournament = $tournamentRepository->find($selectedTournamentId);

            if (!$tournament) {
                $this->addFlash('error', 'Tournament not found.');
                return $this->redirectToRoute('select_tournament');
            }

            $existingKnockout = $knockoutRepository->findOneBy([
                'tournament' => $tournament
            ]);

            if ($existingKnockout) {
                return $this->redirectToRoute('tournament_tree', [
                    'id' => $selectedTournamentId,
                    'depth' => $existingKnockout->getDepth()
                ]);
            }

            $teams = array_filter($tournament->getTeamId()->toArray(), fn($team) => $team->getStatus() === 'approved');

            $teamCount = count($teams);

            if ($teamCount < 2) {
                $this->addFlash('error', 'Il faut au moins 2 équipes pour créer un tournoi knockout.');
                return $this->redirectToRoute('select_tournament');
            }
            if ($requestedDepth === 1 && $teamCount < 2) {
                $this->addFlash('error', 'Il faut au moins 2 équipes pour une finale.');
                return $this->redirectToRoute('select_tournament');
            }

            return $this->redirectToRoute('tournament_tree', [
                'id' => $selectedTournamentId,
                'depth' => $requestedDepth
            ]);
        }

        return $this->render('tournament/select.html.twig', [
            'tournaments' => $tournaments,
        ]);
    }

    private function createNextRoundMatches(
        Tournament $tournament,
        KnockoutTournament $knockout,
        array $winners,
        int $nextRound,
        EncounterRepository $encounterRepository,
        EntityManagerInterface $entityManager
    ): void{
        // Vérifier si des matchs existent déjà pour ce round

        $existingMatches = $encounterRepository->findBy([
            'knockoutTournament' => $knockout,
            'roundNumber' => $nextRound,
        ]);

        if (!empty($existingMatches)) {
            // Si des matchs existent déjà, ne pas recréer
            return;
        }

        // Ajouter des équipes fantômes pour compléter les paires
        $numMatches = ceil(count($winners) / 2);
        while (count($winners) < $numMatches * 2) {
            $winners[] = null;
        }

        if (count($winners) === 2 && $nextRound === $knockout->getDepth()) {
            // Créer un seul match pour la finale
            $encounter = new Encounter();
            $encounter->setTournament($tournament)
                ->setKnockoutTournament($knockout)
                ->setRoundNumber($nextRound)
                ->setGreenTeam($winners[0])
                ->setBlueTeam($winners[1])
                ->setState('À venir');
            $entityManager->persist($encounter);
            $entityManager->flush();
            return;
        } else {
            // Créer des matchs pour le prochain round
            $pairs = array_chunk($winners, 2);
            foreach ($pairs as $pair) {
                $encounter = new Encounter();
                $encounter->setTournament($tournament)
                    ->setKnockoutTournament($knockout)
                    ->setRoundNumber($nextRound)
                    ->setGreenTeam($pair[0] ?? null)
                    ->setBlueTeam($pair[1] ?? null)
                    ->setState($pair[1] === null ? 'fini' : 'À venir');

                if ($pair[1] === null && $pair[0] !== null) {
                    // Si l'équipe verte joue contre une équipe fantôme
                    $encounter->setScoreGreen(1);
                    $encounter->setScoreBlue(0);
                }

                $entityManager->persist($encounter);
            }

            $entityManager->flush();
        }
    }

    private function buildTreeStructure(array $matches, int $depth): array
    {
        $tree = [];
        // Générer les rounds et les matchs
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

            // Ajouter des matchs vides si nécessaire pour compléter le round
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


    #[Route('/tournament/tree', name: 'tournament_tree_setup', methods: ['GET', 'POST'])]
    public function setupTree(
        Request $request,
        TournamentRepository $tournamentRepository,
        KnockoutTournamentRepository $knockoutRepository,
        EntityManagerInterface $entityManager
    ): Response {
        // Toujours récupérer tous les tournois
        $tournaments = $tournamentRepository->findAll();
        $selectedTournament = null;
        $knockout = null;
        $tree = null;

        if ($request->isMethod('POST')) {
            $tournamentId = $request->request->get('tournamentId');
            $treeDepth = (int) $request->request->get('treeDepth');

            $selectedTournament = $tournamentRepository->find($tournamentId);
            if (!$selectedTournament) {
                $this->addFlash('error', 'Tournament not found');
                return $this->redirectToRoute('tournament_tree_setup');
            }

            // Vérifier si un knockout existe déjà
            $knockout = $knockoutRepository->findOneBy(['tournament' => $selectedTournament]);

            if (!$knockout) {
                $knockout = new KnockoutTournament();
                $knockout->setDepth($treeDepth);
                $knockout->setTournament($selectedTournament);
                $entityManager->persist($knockout);
                $entityManager->flush();
            } else {
                if ($knockout->getDepth() !== $treeDepth) {
                    $knockout->setDepth($treeDepth);
                    $entityManager->flush();
                }
            }

            $tree = $this->buildTreeStructure($knockout->getMatches()->toArray(), $treeDepth);
        }

        return $this->render('tournament/tree.html.twig', [
            'tournaments' => $tournaments,
            'selectedTournament' => $selectedTournament,
            'knockout' => $knockout,
            'tree' => $tree,
        ]);
    }

    private function getOptimalDepth(int $teamCount): int
    {
        // On compte le nombre de tours nécessaires
        return max(1, ceil(log($teamCount, 2)));
    }

    #[Route('/tournament/{id}/delTree', name: 'delete_tournament_tree')]
    public function delTree(
        int $id,
        TournamentRepository $tournamentRepository,
        KnockoutTournamentRepository $knockoutRepository,
        EncounterRepository $encounterRepository,
        EntityManagerInterface $entityManager
    ): Response {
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

            $this->addFlash('success', 'Knockout tournament and its encounters have been deleted.');
        } else {
            $this->addFlash('error', 'No knockout tournament found for this tournament.');
        }

        return $this->redirectToRoute('select_tournament');
    }





    #[Route('/tournament/{id}/adjust-tree', name: 'adjust_tournament_tree')]
    public function adjustTrees(
        int $id,
        TournamentRepository $tournamentRepository,
        KnockoutTournamentRepository $knockoutRepository,
        EncounterRepository $encounterRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $tournament = $tournamentRepository->find($id);
        if (!$tournament) {
        }

        $knockout = $knockoutRepository->findOneBy(['tournament' => $tournament]);
        if (!$knockout) {
            $this->addFlash('error', 'No knockout tournament found for this tournament.');
            return $this->redirectToRoute('select_tournament');
        }

        $teams = array_filter($tournament->getTeamId()->toArray(), fn($team) => $team->getStatus() === 'approved');
        $optimalDepth = $this->getOptimalDepth(count($teams));

        if ($knockout->getDepth() !== $optimalDepth) {
            // Supprimer tous les matchs existants
            $encounters = $encounterRepository->findBy(['knockoutTournament' => $knockout]);
            foreach ($encounters as $encounter) {
                $entityManager->remove($encounter);
            }

            // Mettre à jour la profondeur
            $knockout->setDepth($optimalDepth);

            // Créer UNIQUEMENT le premier round
            $this->createFirstRoundOnly($tournament, $knockout, $entityManager);

            $entityManager->flush();

            $this->addFlash('success', 'Tournament tree depth has been adjusted.');

            // Rediriger vers add-teams pour réassigner les équipes
            return $this->redirectToRoute('add_teams_to_tournament', [
                'id' => $id
            ]);
        }

        $this->addFlash('info', 'Tournament tree depth is already optimal.');
        return $this->redirectToRoute('tournament_tree', [
            'id' => $id,
            'depth' => $knockout->getDepth(),
        ]);
    }

    private function getWinnersFromRound(
        array $matches
    ): array {
        $winners = [];
        foreach ($matches as $match) {
            if ($match->getState() === 'fini') {
                if ($match->getScoreGreen() > $match->getScoreBlue()) {
                    $winner = $match->getGreenTeam();
                } elseif ($match->getScoreGreen() < $match->getScoreBlue()) {
                    $winner = $match->getBlueTeam();
                } else {
                    // En cas d'égalité, utiliser les points totaux
                    $greenTeam = $match->getGreenTeam();
                    $blueTeam = $match->getBlueTeam();
                    $winner = ($greenTeam && $blueTeam && $greenTeam->getTotalPoint() > $blueTeam->getTotalPoint())
                        ? $greenTeam
                        : $blueTeam;
                }

                if ($winner && $winner->getStatus() === 'approved') {
                    $winners[] = $winner;
                }
            }
        }
        return $winners;
    }

    #[Route('/tournament/{id}/next-round', name: 'tournament_next_round')]
    public function nextRound(
        int $id,
        TournamentRepository $tournamentRepository,
        KnockoutTournamentRepository $knockoutRepository,
        EncounterRepository $encounterRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $tournament = $tournamentRepository->find($id);
        if (!$tournament) {
            throw $this->createNotFoundException('Tournament not found.');
        }

        $knockout = $knockoutRepository->findOneBy(['tournament' => $tournament]);
        if (!$knockout) {
            throw $this->createNotFoundException('Knockout tournament not found.');
        }

        // Récupérer tous les matchs par round
        $allMatches = $encounterRepository->findBy(
            ['knockoutTournament' => $knockout],
            ['roundNumber' => 'ASC']
        );
        $matchesByRound = [];
        foreach ($allMatches as $match) {
            $round = $match->getRoundNumber();
            if (!isset($matchesByRound[$round])) {
                $matchesByRound[$round] = [];
            }
            $matchesByRound[$round][] = $match;
        }

        // Trouver le premier round non terminé
        $currentRound = null;
        ksort($matchesByRound); // Trier les rounds par numéro
        foreach ($matchesByRound as $round => $matches) {
            $allFinished = true;
            foreach ($matches as $match) {
                if ($match->getState() !== 'fini') {
                    $allFinished = false;
                    break;
                }
            }
            if (!$allFinished) {
                // On a trouvé le premier round non terminé
                break;
            }
            $currentRound = $round;
        }

        if ($currentRound === null) {
            $this->addFlash('error', 'Aucun round terminé trouvé.');
            return $this->redirectToRoute('tournament_tree', [
                'id' => $id,
                'depth' => $knockout->getDepth()
            ]);
        }

        // Si c'est le dernier round
        if ($currentRound === $knockout->getDepth()) {
            $this->addFlash('info', 'Le tournoi est terminé.');
            return $this->redirectToRoute('tournament_tree', [
                'id' => $id,
                'depth' => $knockout->getDepth()
            ]);
        }

        // Récupérer les gagnants du round actuel
        $winners = $this->getWinnersFromRound($matchesByRound[$currentRound]);
        if (count($winners) < 2) {
            $this->addFlash('error', 'Pas assez de gagnants pour le prochain round.');
            return $this->redirectToRoute('tournament_tree', [
                'id' => $id,
                'depth' => $knockout->getDepth()
            ]);
        }

        // Créer les matchs du prochain round
        $this->createNextRoundMatches(
            $tournament,
            $knockout,
            $winners,
            $currentRound + 1,
            $encounterRepository,
            $entityManager
        );

        return $this->redirectToRoute('tournament_tree', [
            'id' => $id,
            'depth' => $knockout->getDepth()
        ]);
    }

    private function createFirstRoundOnly(
        Tournament $tournament,
        KnockoutTournament $knockout,
        EntityManagerInterface $entityManager
    ): void {
        // Créer seulement le premier round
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
    }

    #[Route('/tournament/{id}/adjust-tree', name: 'adjust_tournament_tree')]
    public function adjustTree(
        int $id,
        TournamentRepository $tournamentRepository,
        KnockoutTournamentRepository $knockoutRepository,
        EncounterRepository $encounterRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $tournament = $tournamentRepository->find($id);
        if (!$tournament) {
            throw $this->createNotFoundException('Tournament not found.');
        }

        $knockout = $knockoutRepository->findOneBy(['tournament' => $tournament]);
        if (!$knockout) {
            $this->addFlash('error', 'No knockout tournament found for this tournament.');
            return $this->redirectToRoute('select_tournament');
        }

        $tournament = $tournamentRepository->find($id);
        if (!$tournament) {
            throw $this->createNotFoundException('Tournament not found.');
        }

        $knockout = $knockoutRepository->findOneBy(['tournament' => $tournament]);
        if (!$knockout) {
            $this->addFlash('error', 'No knockout tournament found for this tournament.');
            return $this->redirectToRoute('select_tournament');
        }

        // Vérifier s'il y a au moins une équipe dans l'arbre
        $matches = $encounterRepository->findBy(['knockoutTournament' => $knockout]);
        $hasTeams = false;
        foreach ($matches as $match) {
            if ($match->getGreenTeam() !== null || $match->getBlueTeam() !== null) {
                $hasTeams = true;
                break;
            }
        }

        if (!$hasTeams) {
            $this->addFlash('error', 'Impossible d\'ajuster l\'arbre car aucune équipe n\'y est présente.');
            return $this->redirectToRoute('tournament_tree', [
                'id' => $id,
                'depth' => $knockout->getDepth(),
            ]);
        }

        $teams = array_filter($tournament->getTeamId()->toArray(), fn($team) => $team->getStatus() === 'approved');
        $optimalDepth = $this->getOptimalDepth(count($teams));

        if ($knockout->getDepth() !== $optimalDepth) {
            // Supprimer uniquement les matchs du premier round où deux équipes fantômes s'affrontent
            $firstRoundMatches = $encounterRepository->findBy([
                'knockoutTournament' => $knockout,
                'roundNumber' => 1
            ]);

            foreach ($firstRoundMatches as $match) {
                if ($match->getGreenTeam() === null && $match->getBlueTeam() === null) {
                    $entityManager->remove($match);
                }
            }

            // Mettre à jour la profondeur
            $knockout->setDepth($optimalDepth);

            $entityManager->flush();

            $this->addFlash('success', 'Tournament tree depth has been adjusted.');

            // Rediriger vers add-teams pour réassigner les équipes
            return $this->redirectToRoute('add_teams_to_tournament', [
                'id' => $id
            ]);
        }

        $this->addFlash('info', 'Tournament tree depth is already optimal.');
        return $this->redirectToRoute('tournament_tree', [
            'id' => $id,
            'depth' => $knockout->getDepth(),
        ]);
    }
}
