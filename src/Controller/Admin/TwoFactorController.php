<?php

namespace App\Controller\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Totp\TotpAuthenticatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(User::ROLE_ADMIN)]
final class TwoFactorController extends AbstractController
{
    private const SESSION_KEY = 'totp_setup_secret';

    #[Route('/gestion/double-authentification', name: 'admin_two_factor_setup', methods: ['GET', 'POST'])]
    public function setup(Request $request, TotpAuthenticatorInterface $totp, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        if ($user->isTotpAuthenticationEnabled()) {
            return $this->redirect('/gestion');
        }

        $session = $request->getSession();
        $secret = $session->get(self::SESSION_KEY) ?? $totp->generateSecret();
        $session->set(self::SESSION_KEY, $secret);

        // Copie en mémoire : le secret n'est enregistré qu'une fois le code vérifié.
        $candidate = (clone $user)->setTotpSecret($secret);
        $error = null;
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('two_factor_setup', $request->request->getString('_token'))) {
                $error = 'La page a expiré. Recommencez.';
            } elseif (!$totp->checkCode($candidate, preg_replace('/\D/', '', $request->request->getString('code')) ?? '')) {
                $error = 'Ce code n’est pas valide. Vérifiez l’heure de votre téléphone et réessayez.';
            } else {
                $codes = array_map(static fn () => implode('-', str_split(bin2hex(random_bytes(6)), 4)), range(1, 10));
                $user->setTotpSecret($secret)->setBackupCodes($codes);
                $em->flush();
                $session->remove(self::SESSION_KEY);

                return $this->render('admin/security/backup_codes.html.twig', ['codes' => $codes]);
            }
        }

        return $this->render('admin/security/two_factor_setup.html.twig', [
            'qr' => (new Builder(writer: new SvgWriter(), data: $totp->getQRContent($candidate), size: 240, margin: 8))->build()->getDataUri(),
            'secret' => trim(chunk_split($secret, 4, ' ')),
            'error' => $error,
        ], new Response(status: null === $error ? 200 : 422));
    }
}
