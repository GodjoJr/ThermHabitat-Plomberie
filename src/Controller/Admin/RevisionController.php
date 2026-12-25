<?php

namespace App\Controller\Admin;

use App\Entity\ContentRevision;
use App\Entity\Page;
use App\Entity\User;
use App\Preview\PreviewRenderer;
use App\Revision\Revisable;
use App\Revision\RevisionRecorder;
use App\Security\PageVoter;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class RevisionController extends AbstractController
{
    /** Réglages réservés à l'administrateur, gardés tels quels quand l'artisan revient en arrière. */
    private const ADMIN_FIELDS = ['slug', 'seoTitle', 'seoDescription', 'shareImage', 'room', 'position', 'emergency'];

    /** Contenus que l'artisan peut modifier, donc restaurer. */
    private const ARTISAN = ['HomeContent', 'BusinessInfo', 'Presentation', 'Page', 'Trade', 'City', 'Project', 'Review', 'Intervention', 'EmergencyRate'];

    #[AdminRoute('/versions/{type}/{id}', name: 'revisions', options: ['requirements' => ['id' => '\d+'], 'methods' => ['GET']])]
    public function list(string $type, int $id, RevisionRecorder $recorder, EntityManagerInterface $em): Response
    {
        $class = 'App\\Entity\\'.$type;
        if (!\in_array($type, self::ARTISAN, true) || !is_subclass_of($class, Revisable::class) || null === $content = $em->find($class, $id)) {
            throw $this->createNotFoundException();
        }
        $this->checkAccess($content);

        return $this->render('admin/revisions.html.twig', ['content' => $content, 'revisions' => $recorder->history($content), 'can_preview' => PreviewRenderer::supports($class)]);
    }

    #[AdminRoute('/versions/{id}/restaurer', name: 'revision_restore', options: ['requirements' => ['id' => '\d+'], 'methods' => ['POST']])]
    public function restore(ContentRevision $revision, Request $request, RevisionRecorder $recorder): Response
    {
        $content = $recorder->content($revision) ?? throw $this->createNotFoundException();
        $this->checkAccess($content);
        if (!$this->isCsrfTokenValid('revision', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        /** @var User $user */
        $user = $this->getUser();
        try {
            $recorder->restore($revision, $user, $this->isGranted(User::ROLE_ADMIN) ? [] : self::ADMIN_FIELDS);
            $this->addFlash('success', 'Cette version est de nouveau en place.');
        } catch (UniqueConstraintViolationException) {
            $this->addFlash('danger', 'Cette version ne peut pas revenir : un autre contenu utilise maintenant son adresse ou sa pièce.');
        }

        return $this->redirectToRoute('admin_revisions', ['type' => $revision->contentClass, 'id' => $revision->contentId]);
    }

    #[AdminRoute('/versions/{id}/apercu', name: 'revision_preview', options: ['requirements' => ['id' => '\d+'], 'methods' => ['GET']])]
    public function preview(ContentRevision $revision, RevisionRecorder $recorder, PreviewRenderer $renderer): Response
    {
        $content = $recorder->content($revision) ?? throw $this->createNotFoundException();
        $this->checkAccess($content);
        $recorder->apply($content, $revision);

        return $renderer->render($content);
    }

    private function checkAccess(Revisable $content): void
    {
        if ($content instanceof Page) {
            $this->denyAccessUnlessGranted(PageVoter::EDIT, $content);
        }
    }
}
