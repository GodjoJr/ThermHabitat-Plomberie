<?php

namespace App\Seo;

use App\Entity\City;
use App\Entity\Project;
use App\Entity\Redirect;
use App\Entity\Trade;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Retient les adresses modifiées et redirige les anciennes en une seule étape. */
#[AsDoctrineListener(Events::onFlush)]
final readonly class SlugRedirector
{
    public function __construct(private EntityManagerInterface $em, private PageUrls $urls)
    {
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $em = $args->getObjectManager();
        $work = $em->getUnitOfWork();
        $meta = $em->getClassMetadata(Redirect::class);
        foreach ($work->getScheduledEntityUpdates() as $entity) {
            $change = $work->getEntityChangeSet($entity)['slug'] ?? null;
            if (null === $change || $change[0] === $change[1] || !($entity instanceof Trade || $entity instanceof City || $entity instanceof Project)) {
                continue;
            }
            $new = $this->urls->url($entity);
            $previous = clone $entity;
            $previous->slug = $change[0];
            $old = $this->urls->url($previous);

            foreach ($em->getRepository(Redirect::class)->findBy(['toPath' => $old]) as $redirect) {
                if ($redirect->fromPath === $new) {
                    continue;
                }
                $redirect->toPath = $new;
                $work->recomputeSingleEntityChangeSet($meta, $redirect);
            }
            if (null !== $reused = $em->getRepository(Redirect::class)->findOneBy(['fromPath' => $new])) {
                $em->remove($reused);
            }
            $redirect = $em->getRepository(Redirect::class)->findOneBy(['fromPath' => $old]);
            if (null === $redirect) {
                $em->persist($redirect = new Redirect($old, $new));
                $work->computeChangeSet($meta, $redirect);
            } else {
                $redirect->toPath = $new;
                $work->recomputeSingleEntityChangeSet($meta, $redirect);
            }
        }
    }

    #[AsEventListener(priority: 100)]
    public function onException(ExceptionEvent $event): void
    {
        if (!$event->isMainRequest() || !$event->getThrowable() instanceof NotFoundHttpException) {
            return;
        }
        $redirect = $this->em->getRepository(Redirect::class)->findOneBy(['fromPath' => $event->getRequest()->getPathInfo()]);
        if (null !== $redirect) {
            $event->allowCustomResponseCode();
            $event->setResponse(new RedirectResponse($redirect->toPath, 301));
        }
    }
}
