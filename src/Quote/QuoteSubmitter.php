<?php

namespace App\Quote;

use App\Audience\VisitCounter;
use App\Audience\VisitEvent;
use App\Entity\QuoteRequest;
use App\Media\InvalidImage;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Uid\Uuid;

final readonly class QuoteSubmitter
{
    public function __construct(private EntityManagerInterface $em, private ManagerRegistry $registry, private QuotePhotoStorage $photos, private QuoteNotifier $notifier, private VisitCounter $counter)
    {
    }

    /**
     * Enregistre la demande, puis prévient par e-mail.
     *
     * @param list<UploadedFile> $files
     *
     * @throws InvalidImage
     */
    public function submit(QuoteRequest $request, array $files, string $page = '/devis'): void
    {
        $existing = $this->em->getRepository(QuoteRequest::class)->findOneBy(['submissionKey' => $request->submissionKey]);
        if (null !== $existing) {
            if ([$existing->phone, $existing->message, $existing->email, $existing->town, $existing->name] === [$request->phone, $request->message, $request->email, $request->town, $request->name]) {
                return; // Double clic ou page renvoyée
            }
            $request->submissionKey = Uuid::v4()->toRfc4122(); // Nouvelle demande depuis la même page
        }

        try {
            foreach ($files as $file) {
                $this->photos->store($request, $file);
            }
            $this->em->persist($request);
            $this->em->flush();
        } catch (UniqueConstraintViolationException) {
            // Les deux envois sont arrivés en même temps : le premier est enregistré.
            $this->photos->delete($request);
            $this->registry->resetManager();

            return;
        } catch (\Throwable $e) {
            $this->photos->delete($request);
            throw $e;
        }

        $this->counter->add(VisitEvent::Quote, $page);
        $this->notifier->notify($request);
    }
}
