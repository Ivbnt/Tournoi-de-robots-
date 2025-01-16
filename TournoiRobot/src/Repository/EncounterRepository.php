<?php

namespace App\Repository;

use App\Entity\Encounter;
use App\Entity\Team;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Tournament;

/**
 * @extends ServiceEntityRepository<Encounter>
 */
class EncounterRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Encounter::class);
    }

    public function save(Encounter $encounter, bool $flush = false): void
    {
        $this->getEntityManager()->persist($encounter);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findByTeamAndTournament(Team $team, Tournament $tournament): array
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.tournament = :tournament')
            ->andWhere('(e.greenTeam = :team OR e.blueTeam = :team)')
            ->setParameter('tournament', $tournament)
            ->setParameter('team', $team)
            ->getQuery()
            ->getResult();
    }

    //    /**
    //     * @return Encounter[] Returns an array of Encounter objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('e')
    //            ->andWhere('e.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('e.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Encounter
    //    {
    //        return $this->createQueryBuilder('e')
    //            ->andWhere('e.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
