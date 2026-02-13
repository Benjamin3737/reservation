<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\Service;
use App\Repository\ReservationRepository;
use App\Repository\ServiceRepository;
use App\Service\ReservationValidator;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/reservation')]
#[IsGranted('ROLE_USER')]
class ReservationController extends AbstractController
{
    #[Route('/', name: 'app_reservation_list')]
    public function index(ReservationRepository $reservationRepository): Response
    {
        $user = $this->getUser();
        $reservations = $reservationRepository->findByUser($user);

        return $this->render('reservation/index.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route('/create/{service}/{date}', name: 'app_reservation_create', methods: ['GET', 'POST'])]
    public function create(
        Request $request,
        Service $service,
        string $date,
        EntityManagerInterface $em,
        ReservationValidator $validator
    ): Response {
        $error = null;

        try {
            $reservationDate = DateTimeImmutable::createFromFormat('Y-m-d', $date);
            if (!$reservationDate) {
                throw new InvalidArgumentException('Date invalide');
            }
        } catch (\Exception $e) {
            throw new InvalidArgumentException('Format de date invalide');
        }

        if ($request->isMethod('POST')) {
            $startTime = $request->request->get('start_time');
            $endTime = $request->request->get('end_time');

            try {
                $start = DateTimeImmutable::createFromFormat(
                    'Y-m-d H:i',
                    $date . ' ' . $startTime
                );
                $end = DateTimeImmutable::createFromFormat(
                    'Y-m-d H:i',
                    $date . ' ' . $endTime
                );

                if (!$start || !$end) {
                    throw new InvalidArgumentException('Heures invalides');
                }

                $reservation = new Reservation();
                $reservation->setUser($this->getUser());
                $reservation->setService($service);
                $reservation->setStartAt($start);
                $reservation->setEndAt($end);
                $reservation->setCreatedAt(new DateTimeImmutable());

                // Valider
                $validator->validate($reservation);

                // Persister
                $em->persist($reservation);
                $em->flush();

                $this->addFlash('success', 'Réservation créée avec succès');
                return $this->redirectToRoute('app_reservation_list');
            } catch (InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        // Générer les créneaux disponibles
        $slots = $this->generateAvailableSlots($service, $reservationDate, $reservationRepository);

        return $this->render('reservation/create.html.twig', [
            'service' => $service,
            'date' => $date,
            'slots' => $slots,
            'error' => $error,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_reservation_edit', methods: ['GET', 'POST'])]
    public function edit(
        Reservation $reservation,
        Request $request,
        EntityManagerInterface $em,
        ReservationValidator $validator
    ): Response {
        $error = null;

        // Vérifier que c'est la réservation de l'utilisateur
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($request->isMethod('POST')) {
            $date = $request->request->get('date');
            $startTime = $request->request->get('start_time');
            $endTime = $request->request->get('end_time');

            try {
                $start = DateTimeImmutable::createFromFormat('Y-m-d H:i', $date . ' ' . $startTime);
                $end = DateTimeImmutable::createFromFormat('Y-m-d H:i', $date . ' ' . $endTime);

                if (!$start || !$end) {
                    throw new InvalidArgumentException('Heures invalides');
                }

                $reservation->setStartAt($start);
                $reservation->setEndAt($end);

                // Valider
                $validator->validate($reservation);

                $em->flush();
                $this->addFlash('success', 'Réservation modifiée avec succès');
                return $this->redirectToRoute('app_reservation_list');
            } catch (InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('reservation/edit.html.twig', [
            'reservation' => $reservation,
            'error' => $error,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_reservation_delete', methods: ['POST'])]
    public function delete(
        Reservation $reservation,
        EntityManagerInterface $em,
        Request $request
    ): Response {
        // Vérifier le token CSRF
        if (!$this->isCsrfTokenValid('delete' . $reservation->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token invalide');
        }

        // Vérifier que c'est la réservation de l'utilisateur
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        $em->remove($reservation);
        $em->flush();

        $this->addFlash('success', 'Réservation supprimée avec succès');
        return $this->redirectToRoute('app_reservation_list');
    }

    /**
     * Génère les créneaux disponibles pour un service à une date donnée
     */
    private function generateAvailableSlots(
        Service $service,
        DateTimeImmutable $date,
        ReservationRepository $reservationRepository
    ): array {
        $slots = [];
        
        // Récupérer les réservations existantes
        $reservations = $reservationRepository->findByServiceAndDate($service, $date);

        // Créer les heures de début et fin
        $openTime = DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            $date->format('Y-m-d') . ' 08:00:00'
        );
        $closeTime = DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            $date->format('Y-m-d') . ' 19:00:00'
        );

        // Générer les créneaux de 30 minutes
        $current = $openTime;
        while ($current < $closeTime) {
            $next = $current->modify('+30 minutes');

            // Vérifier si le créneau est libre
            $isFree = true;
            foreach ($reservations as $reservation) {
                if ($current < $reservation->getEndAt() && $next > $reservation->getStartAt()) {
                    $isFree = false;
                    break;
                }
            }

            if ($isFree) {
                $slots[] = [
                    'start' => $current->format('H:i'),
                    'end' => $next->format('H:i'),
                    'available' => true,
                ];
            }

            $current = $next;
        }

        return $slots;
    }
}
