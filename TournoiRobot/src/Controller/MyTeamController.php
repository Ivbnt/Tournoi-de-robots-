<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\TeamRepository;

class MyTeamController extends AbstractController
{
    #[Route('/my-team', name: 'app_my_team')]
    public function myTeam(TeamRepository $teamRepository): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_home');
        }

        $members = $teamRepository->findMembersByCreator($user);

        return $this->render('my-team/members.html.twig', [
            'members' => $members,
        ]);
    }


}