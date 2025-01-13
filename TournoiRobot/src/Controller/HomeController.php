<?php

namespace App\Controller;

use App\Repository\TeamRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\TournamentService;
use App\Repository\TournamentRepository;
use Symfony\Component\Validator\Constraints\Length;

class HomeController extends AbstractController
{

    private TournamentService $tournamentService;

    public function __construct(TournamentService $tournamentService)
    {
        $this->tournamentService = $tournamentService;
    }


    #[Route('', name: 'app_home_redirection')]
    public function redirectionHome(): Response
    {
        return $this->redirectToRoute('app_home');
    }

    #[Route('/home', name: 'app_home')]
    public function index(TournamentRepository $tournamentRepository, TeamRepository $teamRepository): Response
    {
        $user = $this->getUser();
        $ingoingTournaments = $this->tournamentService->ongoingTournament($tournamentRepository);
        //$error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('home/index.html.twig', [
            'controller_name' => 'TournoisController',
            'user' => $user,
            'tournaments' => $ingoingTournaments
        ]);
    }
}
