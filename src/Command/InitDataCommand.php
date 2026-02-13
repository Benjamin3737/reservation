<?php

namespace App\Command;

use App\Entity\Service;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:init-data',
    description: 'Initialise les données de base de l\'application',
)]
class InitDataCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            // Créer les services
            $services = [
                ['name' => 'Spa', 'description' => 'Détente et relaxation au spa'],
                ['name' => 'Massage', 'description' => 'Massage thérapeutique professionnel'],
                ['name' => 'Salle de sport', 'description' => 'Accès complet à la salle de sport'],
                ['name' => 'Espace détente', 'description' => 'Accès privatif à un espace détente'],
            ];

            foreach ($services as $serviceData) {
                $existing = $this->em->getRepository(Service::class)->findOneBy(['name' => $serviceData['name']]);
                if (!$existing) {
                    $service = new Service();
                    $service->setName($serviceData['name']);
                    $service->setDescription($serviceData['description']);
                    $this->em->persist($service);
                    $output->writeln('✓ Service créé: ' . $serviceData['name']);
                }
            }

            // Créer un utilisateur de test
            $testEmail = 'test@example.com';
            $existing = $this->em->getRepository(User::class)->findOneBy(['email' => $testEmail]);
            if (!$existing) {
                $user = new User();
                $user->setEmail($testEmail);
                $user->setPassword($this->passwordHasher->hashPassword($user, 'password123'));
                $user->setRoles('["ROLE_USER"]');
                $this->em->persist($user);
                $output->writeln('✓ Utilisateur de test créé: ' . $testEmail . ' (mdp: password123)');
            }

            $this->em->flush();
            $output->writeln("\n✓ Initialisation terminée!");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $output->writeln("✗ Erreur: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
