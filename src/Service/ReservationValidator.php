<?php

namespace App\Service;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use DateTimeImmutable;
use InvalidArgumentException;

class ReservationValidator
{
    private const MAX_DURATION_HOURS = 4;
    private const MIN_DURATION_MINUTES = 30;
    private const SERVICE_OPEN_TIME = '08:00';
    private const SERVICE_CLOSE_TIME = '19:00';
    private const SLOT_DURATION_MINUTES = 30;

    public function __construct(private ReservationRepository $reservationRepository)
    {
    }

    /**
     * Valide une réservation selon les règles métier
     * @throws InvalidArgumentException
     */
    public function validate(Reservation $reservation): bool
    {
        $this->validateEndTimeAfterStartTime($reservation);
        $this->validateDuration($reservation);
        $this->validateNotInPast($reservation);
        $this->validateBusinessHours($reservation);
        $this->validateSlotAlignment($reservation);
        $this->validateNoOverlap($reservation);

        return true;
    }

    /**
     * endAt doit être strictement supérieur à startAt
     */
    private function validateEndTimeAfterStartTime(Reservation $reservation): void
    {
        if ($reservation->getEndAt() <= $reservation->getStartAt()) {
            throw new InvalidArgumentException('L\'heure de fin doit être strictement supérieure à l\'heure de début');
        }
    }

    /**
     * Durée maximale : 4 heures
     * Durée minimale : 30 minutes
     */
    private function validateDuration(Reservation $reservation): void
    {
        $interval = $reservation->getStartAt()->diff($reservation->getEndAt());
        $hours = $interval->h + ($interval->days * 24);
        $minutes = $interval->i + ($hours * 60);

        if ($minutes < self::MIN_DURATION_MINUTES) {
            throw new InvalidArgumentException(
                sprintf('La durée minimale est de %d minutes', self::MIN_DURATION_MINUTES)
            );
        }

        $totalHours = $minutes / 60;
        if ($totalHours > self::MAX_DURATION_HOURS) {
            throw new InvalidArgumentException(
                sprintf('La durée maximale est de %d heures', self::MAX_DURATION_HOURS)
            );
        }
    }

    /**
     * Impossible de réserver un créneau dans le passé
     */
    private function validateNotInPast(Reservation $reservation): void
    {
        $now = new DateTimeImmutable();
        if ($reservation->getStartAt() <= $now) {
            throw new InvalidArgumentException('Impossible de réserver un créneau dans le passé');
        }
    }

    /**
     * Les services sont disponibles :
     * - De 08h00 à 19h00
     * - Du lundi au samedi
     * - Toute l'année
     */
    private function validateBusinessHours(Reservation $reservation): void
    {
        $startTime = $reservation->getStartAt();
        $endTime = $reservation->getEndAt();

        // Vérifier les jours de la semaine (lundi-samedi)
        $dayOfWeek = (int)$startTime->format('N');
        if ($dayOfWeek === 7) { // Dimanche
            throw new InvalidArgumentException('Les réservations ne sont pas possibles le dimanche');
        }

        $dayOfWeekEnd = (int)$endTime->format('N');
        if ($dayOfWeekEnd === 7) {
            throw new InvalidArgumentException('La réservation ne peut pas se terminer le dimanche');
        }

        // Vérifier les heures d'ouverture
        $openTime = DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            $startTime->format('Y-m-d') . ' ' . self::SERVICE_OPEN_TIME . ':00',
            $startTime->getTimezone()
        );
        $closeTime = DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            $startTime->format('Y-m-d') . ' ' . self::SERVICE_CLOSE_TIME . ':00',
            $startTime->getTimezone()
        );

        if ($startTime < $openTime) {
            throw new InvalidArgumentException('La réservation doit commencer à partir de 08h00');
        }

        if ($endTime > $closeTime) {
            throw new InvalidArgumentException('La réservation doit se terminer avant 19h00');
        }
    }

    /**
     * Les créneaux doivent être alignés sur des tranches de 30 minutes
     */
    private function validateSlotAlignment(Reservation $reservation): void
    {
        $start = $reservation->getStartAt();
        $end = $reservation->getEndAt();

        // Vérifier que les minutes sont 0 ou 30
        $startMinutes = (int)$start->format('i');
        $endMinutes = (int)$end->format('i');

        if ($startMinutes !== 0 && $startMinutes !== 30) {
            throw new InvalidArgumentException('Les heures de début doivent être alignées sur des tranches de 30 minutes');
        }

        if ($endMinutes !== 0 && $endMinutes !== 30) {
            throw new InvalidArgumentException('Les heures de fin doivent être alignées sur des tranches de 30 minutes');
        }
    }

    /**
     * Aucun chevauchement autorisé
     */
    private function validateNoOverlap(Reservation $reservation): void
    {
        $overlapping = $this->reservationRepository->findOverlappingReservations(
            $reservation->getService(),
            $reservation->getStartAt(),
            $reservation->getEndAt(),
            $reservation->getId()
        );

        if (count($overlapping) > 0) {
            throw new InvalidArgumentException('Ce créneau chevauche une réservation existante');
        }
    }
}
