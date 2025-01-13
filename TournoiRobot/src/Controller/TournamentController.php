<?php

namespace App\Controller;

use App\Entity\Tournament;
use App\Service\MatchGeneratorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class TournamentController extends AbstractController
{
    private $matchGenerator;

    public function __construct(MatchGeneratorService $matchGenerator)
    {
        $this->matchGenerator = $matchGenerator;
    }

    #[Route('/tournois-dashboard/{tournamentId}/generate-matches', name: 'app_tournament_generate_matches', methods: ['POST'])]
    public function generateMatches(Tournament $tournament): JsonResponse
    {
        $result = $this->matchGenerator->generateMatches($tournament);

        if (!$result['success']) {
            return new JsonResponse(['error' => $result['message']], 400);
        }

        return new JsonResponse(['message' => $result['message']]);
    }
}