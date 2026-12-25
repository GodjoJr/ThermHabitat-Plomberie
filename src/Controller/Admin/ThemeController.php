<?php

namespace App\Controller\Admin;

use App\Content\SiteContent;
use App\Entity\User;
use App\Enum\Theme;
use App\Preview\PreviewRenderer;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(User::ROLE_ADMIN)]
final class ThemeController extends AbstractController
{
    #[AdminRoute('/couleurs', name: 'themes', options: ['methods' => ['GET', 'POST']])]
    public function __invoke(Request $request, SiteContent $content, EntityManagerInterface $em): Response
    {
        $settings = $content->settings();
        if ($request->isMethod('POST')) {
            $theme = Theme::tryFrom($request->request->getString('theme'));
            if (null === $theme || !$this->isCsrfTokenValid('theme', $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $settings->theme = $theme;
            $em->persist($settings);
            $em->flush();
            $this->addFlash('success', \sprintf('Le site utilise maintenant les couleurs « %s ».', $theme->label()));

            return $this->redirectToRoute('admin_themes');
        }

        return $this->render('admin/themes.html.twig', ['themes' => Theme::cases(), 'current' => $settings->theme]);
    }

    #[AdminRoute('/couleurs/apercu/{theme}', name: 'theme_preview', options: ['methods' => ['GET']])]
    public function preview(Theme $theme, SiteContent $content, PreviewRenderer $renderer): Response
    {
        return $renderer->render($content->home(), $theme);
    }
}
