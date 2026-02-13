<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class ApiController
{
    #[Route('/status', name: 'api_status', methods: ['GET'])]
    public function status(): JsonResponse
    {
        return new JsonResponse([
            'status' => 'ok',
            'version' => '1.0.0',
            'services' => [
                'Spa',
                'Massage',
                'Salle de sport',
                'Espace détente',
            ],
            'business_hours' => [
                'open' => '08:00',
                'close' => '19:00',
                'days' => 'Monday to Saturday',
            ],
            'slot_duration' => '30 minutes',
            'max_duration' => '4 hours',
        ]);
    }
}
