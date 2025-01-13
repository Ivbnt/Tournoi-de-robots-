<?php

namespace App\Repository;

use App\Entity\Team;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\User;

/**
 * @extends ServiceEntityRepository<Team>
 */
class TeamRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Team::class);
    }

    public function findMembersByCreator(User $creator): array
    {
        $qb = $this->createQueryBuilder('t')
            ->innerJoin('t.members', 'm')
            ->where('t.creator = :creator')
            ->setParameter('creator', $creator)
            ->select('m.email') // or `m` if you need full objects
            ->getQuery();

        return $qb->getResult();
    }

    public function getTeamGoalsStats(): array
    {
        return $this->createQueryBuilder('t')
            ->select(
                't.teamName',
                'SUM(
                    CASE 
                        WHEN e.state = :state AND t = e.greenTeam AND e.isForfeitGreen = false 
                        THEN e.scoreGreen 
                        WHEN e.state = :state AND t = e.blueTeam AND e.isForfeitBlue = false 
                        THEN e.scoreBlue 
                        ELSE 0 
                    END
                ) as totalGoals'
            )
            ->leftJoin('t.encounters', 'e')
            ->leftJoin('t.blueTeamEncounters', 'be')
            ->setParameter('state', 'Terminé')
            ->groupBy('t.id')
            ->getQuery()
            ->getResult();
    }

    //    /**
    //     * @return Team[] Returns an array of Team objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('t')
    //            ->andWhere('t.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('t.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Team
    //    {
    //        return $this->createQueryBuilder('t')
    //            ->andWhere('t.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
