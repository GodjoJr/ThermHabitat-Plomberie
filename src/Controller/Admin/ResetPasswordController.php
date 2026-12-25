<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Mail\SiteMailer;
use App\Repository\UserRepository;
use App\Security\PasswordRules;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

final class ResetPasswordController extends AbstractController
{
    private const SESSION_KEY = 'reset_password_token';

    public function __construct(private readonly ResetPasswordHelperInterface $helper)
    {
    }

    #[Route('/gestion/mot-de-passe-oublie', name: 'admin_password_forgotten', methods: ['GET', 'POST'])]
    public function request(Request $request, UserRepository $users, SiteMailer $mailer, LoggerInterface $logger, #[Autowire(service: 'limiter.password_reset')] RateLimiterFactoryInterface $limiter): Response
    {
        $sent = false;
        if ($request->isMethod('POST') && $this->isCsrfTokenValid('password_forgotten', $request->request->getString('_token'))) {
            // Même réponse dans tous les cas : rien ne révèle si le compte existe.
            $sent = true;
            $user = $users->findByEmail($request->request->getString('email'));
            if (null !== $user && $limiter->create($request->getClientIp())->consume()->isAccepted()) {
                try {
                    $token = $this->helper->generateResetToken($user);
                    $mailer->send($user->getEmail(), 'Choisir un nouveau mot de passe', 'mot_de_passe', ['token' => $token->getToken()]);
                } catch (ResetPasswordExceptionInterface|TransportExceptionInterface $e) {
                    $logger->warning('Réinitialisation du mot de passe non envoyée : {reason}', ['reason' => $e::class]);
                }
            }
        }

        return $this->render('admin/security/password_forgotten.html.twig', ['sent' => $sent]);
    }

    #[Route('/gestion/mot-de-passe/{token}', name: 'admin_password_reset', methods: ['GET', 'POST'], defaults: ['token' => null])]
    public function reset(Request $request, ?string $token, UserPasswordHasherInterface $hasher, ValidatorInterface $validator, EntityManagerInterface $em): Response
    {
        // Le jeton quitte l'adresse pour ne pas rester dans l'historique.
        if (null !== $token) {
            $request->getSession()->set(self::SESSION_KEY, $token);

            return $this->redirectToRoute('admin_password_reset');
        }

        $token = $request->getSession()->get(self::SESSION_KEY);
        try {
            if (null === $token) {
                throw $this->createNotFoundException();
            }
            /** @var User $user */
            $user = $this->helper->validateTokenAndFetchUser($token);
        } catch (ResetPasswordExceptionInterface) {
            return $this->render('admin/security/password_reset.html.twig', ['expired' => true, 'errors' => []], new Response(status: 410));
        }

        $errors = [];
        if ($request->isMethod('POST')) {
            $password = $request->request->getString('password');
            foreach ($validator->validate($password, PasswordRules::constraints()) as $violation) {
                $errors[] = (string) $violation->getMessage();
            }
            if ($password !== $request->request->getString('confirmation')) {
                $errors[] = 'Les deux mots de passe sont différents.';
            }
            if (!$this->isCsrfTokenValid('password_reset', $request->request->getString('_token'))) {
                $errors[] = 'La page a expiré. Recommencez.';
            }
            if ([] === $errors) {
                $this->helper->removeResetRequest($token);
                $user->setPassword($hasher->hashPassword($user, $password));
                $em->flush();
                $request->getSession()->remove(self::SESSION_KEY);
                $this->addFlash('success', 'Votre mot de passe est changé. Vous pouvez vous connecter.');

                return $this->redirectToRoute('admin_login');
            }
        }

        return $this->render('admin/security/password_reset.html.twig', ['expired' => false, 'errors' => $errors], new Response(status: [] === $errors ? 200 : 422));
    }
}
