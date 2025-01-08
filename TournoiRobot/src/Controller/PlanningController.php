<?php

namespace App\Controller;

use App\Service\MatchSchedulerService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PlanningController extends AbstractController
{
    private MatchSchedulerService $schedulerService;

    public function __construct(MatchSchedulerService $schedulerService)
    {
        $this->schedulerService = $schedulerService;
    }

    #[Route('/planning', name: 'app_match_schedule')]
    public function index(): Response
    {
        $teams = ['LEGRO', 'P.Diddy Lovers', 'MAERI', 'Kanye Best', 'MegaByte', 'Tech-ila', 'Gru Min G'];
        $user = $this->getUser();

        $pairs = $this->schedulerService->generateMaxPairs($teams);
        $schedule = $this->schedulerService->generateMatchSchedule($pairs, '2025-01-06', '09:00');

        return $this->render('planning/planning.html.twig', [
            'schedule' => $schedule , 'user' => $user
        ]);
    }
}
