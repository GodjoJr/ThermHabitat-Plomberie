<?php

namespace App\Controller\Admin;

use App\Entity\Media;
use App\Media\InvalidImage;
use App\Media\MediaStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MediaPickerController extends AbstractController
{
    private const MAX_BYTES = 15 * 1024 * 1024;

    #[Route('/gestion/images-a-choisir', name: 'admin_media_picker', methods: ['GET'])]
    public function pick(Request $request, EntityManagerInterface $em): Response
    {
        $query = trim($request->query->getString('q'));
        $qb = $em->getRepository(Media::class)->createQueryBuilder('m')->orderBy('m.id', 'DESC')->setMaxResults(60);
        if ('' !== $query) {
            $qb->andWhere('m.alt LIKE :q')->setParameter('q', '%'.addcslashes($query, '%_\\').'%');
        }

        return $this->render($request->query->has('q') ? 'admin/media/_results.html.twig' : 'admin/media/picker.html.twig', ['medias' => $qb->getQuery()->getResult(), 'query' => $query]);
    }

    #[Route('/gestion/images-a-choisir/envoyer', name: 'admin_media_upload', methods: ['POST'])]
    public function upload(Request $request, MediaStorage $storage, EntityManagerInterface $em): JsonResponse
    {
        $file = $request->files->get('file');
        $alt = trim($request->request->getString('alt'));
        $error = match (true) {
            [] === $request->request->all() && 0 === $request->files->count(), $file instanceof UploadedFile && ($file->getSize() > self::MAX_BYTES || \UPLOAD_ERR_INI_SIZE === $file->getError()) => 'Cette photo est trop lourde. Choisissez une image de 15 Mo au maximum.',
            !$this->isCsrfTokenValid('media_upload', $request->request->getString('_token')) => 'La page a expiré. Rechargez-la et recommencez.',
            !$file instanceof UploadedFile || !$file->isValid() => 'La photo n’a pas été reçue. Réessayez.',
            '' === $alt || mb_strlen($alt) > 200 => 'Décrivez la photo en quelques mots.',
            default => null,
        };
        if (null === $error) {
            try {
                $media = $storage->store($file, $alt);
                $em->flush();

                return $this->json(['id' => $media->id, 'thumbnail' => $media->thumbnail(), 'alt' => $media->alt], 201);
            } catch (InvalidImage $e) {
                $error = $e->getMessage();
            }
        }

        return $this->json(['message' => $error], 422);
    }
}
