<?php

namespace App\Repository;

use App\Entity\Reservation;
use App\Entity\Service;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use DateTimeImmutable;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /**
     * Trouve les réservations qui chevauchent avec le créneau donné
     * @return Reservation[]
     */
    public function findOverlappingReservations(
        Service $service,
        DateTimeImmutable $startAt,
        DateTimeImmutable $endAt,
        ?int $excludeReservationId = null
    ): array {
        $qb = $this->createQueryBuilder('r')
            ->andWhere('r.service = :service')
            ->setParameter('service', $service)
            // Chevauchement si : (startAt < endAt) AND (endAt > startAt)
            ->andWhere('r.startAt < :endAt')
            ->andWhere('r.endAt > :startAt')
            ->setParameter('startAt', $startAt)
            ->setParameter('endAt', $endAt);

        if ($excludeReservationId) {
            $qb->andWhere('r.id != :excludeId')
                ->setParameter('excludeId', $excludeReservationId);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Trouve les réservations d'un utilisateur
     * @return Reservation[]
     */
    public function findByUser($user): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.user = :user')
            ->setParameter('user', $user)
            ->orderBy('r.startAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les réservations d'un service à une date donnée
     * @return Reservation[]
     */
    public function findByServiceAndDate(Service $service, DateTimeImmutable $date): array
    {
        $startOfDay = $date->setTime(0, 0, 0);
        $endOfDay = $date->setTime(23, 59, 59);

    }

//    /**
//     * @return Reservation[] Returns an array of Reservation objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('r')
//            ->andWhere('r.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('r.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Reservation
//    {
//        return $this->createQueryBuilder('r')
//            ->andWhere('r.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
