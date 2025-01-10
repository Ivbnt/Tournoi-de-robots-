<?php

namespace App\Service;

use App\Entity\Encounter;
use App\Entity\Team;
use App\Entity\Tournament;
use App\Repository\EncounterRepository;
use Doctrine\Migrations\Version\State;
use Doctrine\ORM\EntityManager;

class ScoreMatchService{

    public function ongoingMatch(EncounterRepository $encounterRepository): array 
    {
        $qb = $encounterRepository->createQueryBuilder('q')
            ->join('q.tournament', 't')
            ->where('t.startDate > :currentTime')
            ->andWhere('t.endDate > :currentTime')
            ->andWhere('q.state = :state')
            ->setParameter('currentTime', new \DateTime())
            ->setParameter('state', 'En cours');
        return $qb->getQuery()->getResult();
    }
}