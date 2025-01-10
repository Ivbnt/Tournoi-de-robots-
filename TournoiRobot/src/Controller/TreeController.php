<?php

namespace App\Controller;

use App\Form\ArbreForm;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use App\Entity\Arbre;
use App\Entity\Encounter;
use App\Form\ArbreFormType;
use App\Form\TreeForm;
use App\Repository\TournamentRepository;
use App\Repository\TeamRepository;
use App\Repository\EncounterRepository;
use Doctrine\ORM\EntityManagerInterface;


class TreeController extends AbstractController
{
    #[Route('/select-tournament', name: 'select_tournament')]
    public function selectTournament(TournamentRepository $tournamentRepository, Request $request): Response
    {
        $tournaments = $tournamentRepository->findAll();

        if ($request->isMethod('POST')) {
            $selectedTournamentId = $request->request->get('tournamentId');
            $treeDepth = (int) $request->request->get('treeDepth');

            if ($treeDepth === 0) {
                $this->addFlash('warning', 'La profondeur est 0, aucun arbre ne sera généré.');
                return $this->redirectToRoute('select_tournament');
            }

            if ($treeDepth < 1 || $treeDepth > 5) {
                $this->addFlash('error', 'La profondeur doit être comprise entre 1 et 5.');
                return $this->redirectToRoute('select_tournament');
            }

            if ($selectedTournamentId) {
                return $this->redirectToRoute('tournament_tree', [
                    'id' => $selectedTournamentId,
                    'depth' => $treeDepth,
                ]);
            }
        }

        return $this->render('tournament/select.html.twig', [
            'tournaments' => $tournaments,
        ]);
    }

    #[Route('/tournament/{id}/tree/{depth}', name: 'tournament_tree')]
    public function generateTree(int $id, int $depth, TournamentRepository $tournamentRepository): Response
    {
        $tournament = $tournamentRepository->find($id);

        if (!$tournament) {
            throw $this->createNotFoundException('Le tournoi n\'existe pas.');
        }

        $tree = $this->generateTournamentTree($tournament, $depth,"","");

        return $this->render('tournament/tree.html.twig', [
            'tournament' => $tournament,
            'tree' => $tree,
        ]);
    }

    private function generateTournamentTree($tournament, int $depth, string $team1,string $team2, matches $match ): array
    {
        $initialParticipants = pow(2, $depth);
        $tree = [];
        if($team1 == "" && $team2 == ""){
            $team1 = "Equipe 1";
            $team2 = "Equipe 2";
        }else{
            if()
        }
        // Générer les rounds et les matchs
        $participants = range(1, $initialParticipants); 
        for ($round = 1; $round <= $depth; $round++) {
            $matches = [];
            for ($i = 0; $i < count($participants) / 2; $i++) {
                $matches[] = [
                    'team1' => $team1,
                    'team2' => $team2, 
                    'winner' => null,
                ];
            }

            $tree[] = [
                'round' => $round === $depth ? 'Finale' : "Round $round",
                'matches' => $matches,
            ];

            // Réduire les participants pour le prochain round
            $participants = array_fill(0, count($participants) / 2, null);
        }

        return $tree;
    }

    #[Route('/tournament/{id}/add-teams', name: 'add_teams_to_tournament', methods: ['POST'])]
    public function addTeamsToTournament(int $id, TournamentRepository $tournamentRepository, TeamRepository $teamRepository, EncounterRepository $encounterRepository, EntityManagerInterface $entityManager): Response
    {
        $tournament = $tournamentRepository->find($id);

        if (!$tournament) {
            throw $this->createNotFoundException('Le tournoi sélectionné n\'existe pas.');
        }

        // Récupérer les équipes associées au tournoi et les trier par score décroissant
        $teams = $teamRepository->findBy(['tournament' => $tournament], ['totalPoint' => 'DESC']);
        $numTeams = count($teams);

        // Calculer la profondeur maximale possible avec les équipes disponibles
        $depth = 1;
        while (pow(2, $depth) <= $numTeams) {
            $depth++;
        }
        $depth--; // La profondeur doit être inférieure à celle calculée

        // Nombre maximum d'équipes pour la profondeur
        $maxTeams = pow(2, $depth);

        // Prendre uniquement les meilleures équipes si elles sont trop nombreuses
        $teams = array_slice($teams, 0, $maxTeams);

        // Ajouter des équipes fantômes si nécessaire
        while (count($teams) < $maxTeams) {
            $teams[] = null; // Équipe fantôme
        }

        // Supprimer les rencontres existantes pour ce tournoi
        foreach ($tournament->getEncounters() as $encounter) {
            $entityManager->remove($encounter);
        }
        $entityManager->flush();

        // Générer les rencontres
        $matches = [];
        for ($round = 1; $round <= $depth; $round++) {
            $roundTeams = array_chunk($teams, 2); // Paires d'équipes pour chaque match
            $teams = array_map(fn($pair) => $pair[0], $roundTeams); // Les gagnants avancent

            foreach ($roundTeams as $pair) {
                $match = new Encounter();
                $match->setTournament($tournament);
                $match->setRoundNumber($round);

                $match->setGreenTeam($pair[0] ?? null);
                $match->setBlueTeam($pair[1] ?? null);
                $match->setState("À venir");

                $entityManager->persist($match);
                $matches[] = $match;
            }
        }



        $entityManager->flush();

        $this->addFlash('success', 'Les équipes ont été ajoutées au tournoi avec succès.');

        return $this->redirectToRoute('tournament_tree', ['id' => $id, 'depth' => $depth]);
    }

    

}

