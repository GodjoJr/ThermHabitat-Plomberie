<?php

namespace App\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route('/gestion/connexion', name: 'admin_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $utils): Response
    {
        if (null !== $this->getUser()) {
            return $this->redirect('/gestion');
        }
        $error = $utils->getLastAuthenticationError();

        return $this->render('admin/security/login.html.twig', [
            'last_username' => $utils->getLastUsername(),
            'error' => match (true) {
                null === $error => null,
                $error instanceof TooManyLoginAttemptsAuthenticationException => 'Trop d’essais. Attendez 15 minutes avant de recommencer.',
                default => 'Adresse e-mail ou mot de passe incorrect.',
            },
        ], new Response(status: null === $error ? 200 : 422));
    }

    #[Route('/gestion/deconnexion', name: 'admin_logout', methods: ['GET', 'POST'])]
    public function logout(): never
    {
        throw new \LogicException('Route gérée par le pare-feu.');
    }
}
