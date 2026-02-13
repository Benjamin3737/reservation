<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[Route]
class AuthController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function home(): Response
    {
        return $this->render('home.html.twig');
    }

    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $em,
        ValidatorInterface $validator,
        UserRepository $userRepository
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $error = null;

        if ($request->isMethod('POST')) {
            $email = $request->request->get('email');
            $password = $request->request->get('password');
            $confirmPassword = $request->request->get('confirm_password');

            // Validation basique
            $constraints = new Assert\Collection([
                'email' => [
                    new Assert\NotBlank(),
                    new Assert\Email(),
                ],
                'password' => [
                    new Assert\NotBlank(),
                    new Assert\Length(['min' => 6]),
                ],
                'confirm_password' => [
                    new Assert\NotBlank(),
                ],
            ]);

            $data = [
                'email' => $email,
                'password' => $password,
                'confirm_password' => $confirmPassword,
            ];

            $errors = $validator->validate($data, $constraints);

            if (count($errors) === 0 && $password === $confirmPassword) {
                // Vérifier si l'utilisateur existe déjà
                if ($userRepository->findOneBy(['email' => $email])) {
                    $error = 'Cet email est déjà utilisé';
                } else {
                    $user = new User();
                    $user->setEmail($email);
                    $user->setPassword($passwordHasher->hashPassword($user, $password));
                    $user->setRoles('["ROLE_USER"]');

                    $em->persist($user);
                    $em->flush();

                    $this->addFlash('success', 'Inscription réussie. Veuillez vous connecter.');
                    return $this->redirectToRoute('app_login');
                }
            } elseif ($password !== $confirmPassword) {
                $error = 'Les mots de passe ne correspondent pas';
            } else {
                $error = 'Erreur lors de la validation du formulaire';
            }
        }

        return $this->render('auth/register.html.twig', ['error' => $error]);
    }

    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        // get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();
        // last username entered by the user
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('auth/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(): Response
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}
