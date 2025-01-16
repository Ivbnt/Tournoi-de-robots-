<?php

namespace App\Service;

use App\Entity\Encounter;
use App\Entity\Team;
use App\Entity\Tournament;
use App\Repository\EncounterRepository;
use App\Repository\TournamentRepository;
use Doctrine\Migrations\Version\State;
use Doctrine\ORM\EntityManager;

class TournamentService{

    public function ongoingTournament(TournamentRepository $tournamentRepository): array 
        {
            $qb = $tournamentRepository->createQueryBuilder('t')
            ->where('t.endDate >= :currentTime')
            ->setParameter('currentTime', new \DateTime())
            ->orderBy('t.startDate', 'ASC');
            return $qb->getQuery()->getResult() === null ? null : $qb->getQuery()->getResult();
        }

    public function endedTournament(TournamentRepository $tournamentRepository): array 
        {
            $qb = $tournamentRepository->createQueryBuilder('t')
            ->where('t.endDate < :currentTime')
            ->setParameter('currentTime', new \DateTime());
            return $qb->getQuery()->getResult();
        }
}