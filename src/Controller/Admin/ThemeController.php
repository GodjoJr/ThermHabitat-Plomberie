<?php

namespace App\Controller\Admin;

use App\Content\SiteContent;
use App\Entity\User;
use App\Enum\ButtonStyle;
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
            $buttons = ButtonStyle::tryFrom($request->request->getString('buttons'));
            if ((null === $theme && null === $buttons) || !$this->isCsrfTokenValid('theme', $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $settings->theme = $theme ?? $settings->theme;
            $settings->buttonStyle = $buttons ?? $settings->buttonStyle;
            $em->persist($settings);
            $em->flush();
            $this->addFlash('success', null !== $theme ? \sprintf('Le site utilise maintenant les couleurs « %s ».', $theme->label()) : \sprintf('Le site utilise maintenant les boutons « %s ».', $buttons->label()));

            return $this->redirectToRoute('admin_themes');
        }

        return $this->render('admin/themes.html.twig', ['themes' => Theme::cases(), 'current' => $settings->theme, 'button_styles' => ButtonStyle::cases(), 'current_buttons' => $settings->buttonStyle]);
    }

    #[AdminRoute('/couleurs/apercu/{theme}', name: 'theme_preview', options: ['methods' => ['GET']])]
    public function preview(Theme $theme, SiteContent $content, PreviewRenderer $renderer): Response
    {
        return $renderer->render($content->home(), $theme);
    }

    #[AdminRoute('/couleurs/boutons/{style}', name: 'buttons_preview', options: ['methods' => ['GET']])]
    public function previewButtons(ButtonStyle $style, SiteContent $content, PreviewRenderer $renderer): Response
    {
        return $renderer->render($content->home(), null, $style);
    }
}
