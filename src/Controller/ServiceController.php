<?php

namespace App\Controller;

use App\Repository\ServiceRepository;
use DateTimeImmutable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/service')]
class ServiceController extends AbstractController
{
    #[Route('/', name: 'app_service_list')]
    public function list(ServiceRepository $serviceRepository): Response
    {
        $services = $serviceRepository->findAll();

        return $this->render('service/list.html.twig', [
            'services' => $services,
        ]);
    }

    #[Route('/{id}', name: 'app_service_detail')]
    public function detail($id, ServiceRepository $serviceRepository): Response
    {
        $service = $serviceRepository->find($id);

        if (!$service) {
            throw $this->createNotFoundException('Service non trouvé');
        }

        $today = new DateTimeImmutable();

        return $this->render('service/detail.html.twig', [
            'service' => $service,
            'todayDate' => $today->format('Y-m-d'),
        ]);
    }
}
