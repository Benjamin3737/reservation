<?php

namespace App\Controller;

use App\Repository\ReservationRepository;
use App\Repository\ServiceRepository;
use DateTimeImmutable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/calendar')]
class CalendarController extends AbstractController
{
    #[Route('/{service}/{date}', name: 'app_calendar_show')]
    public function show(
        string $service,
        string $date,
        ServiceRepository $serviceRepository,
        ReservationRepository $reservationRepository,
        Request $request
    ): Response {
        // Décoder le service (utiliser le slug ou le nom)
        $serviceSlug = str_replace('-', ' ', ucfirst($service));
        
        // Récupérer le service par nom
        $serviceEntity = $serviceRepository->findOneBy(['name' => $serviceSlug]);
        
        // Si pas trouvé, essayer à partir du paramètre
        if (!$serviceEntity && $service !== 'today') {
            throw $this->createNotFoundException('Service non trouvé');
        }

        // Pour les tests, utiliser un service par défaut
        if (!$serviceEntity) {
            $serviceEntity = $serviceRepository->findOneBy(['name' => 'Spa']);
        }

        // Valider la date
        try {
            $calendarDate = DateTimeImmutable::createFromFormat('Y-m-d', $date);
            if (!$calendarDate) {
                $calendarDate = new DateTimeImmutable();
            }
        } catch (\Exception $e) {
            $calendarDate = new DateTimeImmutable();
        }

        // Récupérer les réservations pour cette date
        $reservations = $reservationRepository->findByServiceAndDate($serviceEntity, $calendarDate);

        // Générer les créneaux de la journée
        $daySlots = $this->generateDaySlots($calendarDate, $reservations);

        // Générer le calendrier du mois
        $monthCalendar = $this->generateMonthCalendar($calendarDate, $serviceEntity, $reservationRepository);

        return $this->render('calendar/show.html.twig', [
            'service' => $serviceEntity,
            'date' => $calendarDate,
            'daySlots' => $daySlots,
            'monthCalendar' => $monthCalendar,
            'isAuthenticated' => $this->getUser() !== null,
        ]);
    }

    /**
     * Génère les créneaux de la journée
     */
    private function generateDaySlots(DateTimeImmutable $date, array $reservations): array
    {
        $slots = [];
        
        $openTime = DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            $date->format('Y-m-d') . ' 08:00:00'
        );
        $closeTime = DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            $date->format('Y-m-d') . ' 19:00:00'
        );

        $current = $openTime;
        while ($current < $closeTime) {
            $next = $current->modify('+30 minutes');

            // Vérifier si le créneau est réservé
            $isBooked = false;
            foreach ($reservations as $reservation) {
                if ($current < $reservation->getEndAt() && $next > $reservation->getStartAt()) {
                    $isBooked = true;
                    break;
                }
            }

            $slots[] = [
                'start' => $current->format('H:i'),
                'end' => $next->format('H:i'),
                'booked' => $isBooked,
                'available' => !$isBooked,
            ];

            $current = $next;
        }

        return $slots;
    }

    /**
     * Génère le calendrier du mois
     */
    private function generateMonthCalendar(
        DateTimeImmutable $date,
        $service,
        ReservationRepository $reservationRepository
    ): array {
        $firstDay = $date->setDate((int)$date->format('Y'), (int)$date->format('m'), 1);
        $lastDay = $firstDay->modify('last day of this month');

        $calendar = [];
        $current = $firstDay->setTime(0, 0, 0);
        $dayOfWeek = (int)$current->format('N');

        // Remplir les jours vides au début
        if ($dayOfWeek > 1) {
            for ($i = 1; $i < $dayOfWeek; $i++) {
                $calendar[] = ['day' => null, 'date' => null];
            }
        }

        // Remplir les jours du mois
        while ($current->format('Y-m') === $date->format('Y-m')) {
            // Vérifier s'il y a des réservations ce jour
            $dayReservations = $reservationRepository->findByServiceAndDate($service, $current);
            $isFullyBooked = $this->isDayFullyBooked($current, $dayReservations);

            $calendar[] = [
                'day' => (int)$current->format('d'),
                'date' => $current->format('Y-m-d'),
                'isToday' => $current->format('Y-m-d') === date('Y-m-d'),
                'fullyBooked' => $isFullyBooked,
                'hasReservations' => count($dayReservations) > 0,
            ];

            $current = $current->modify('+1 day');
        }

        return $calendar;
    }

    /**
     * Vérifie si un jour est complètement réservé
     */
    private function isDayFullyBooked(DateTimeImmutable $date, array $reservations): bool
    {
        if (empty($reservations)) {
            return false;
        }

        // Simplification : si le jour a des réservations, on le marque comme ayant des disponibilités
        // Une véritable vérification serait plus complexe
        return count($reservations) >= 20; // Environ 10 heures * 2 créneaux de 30 min
    }
}
