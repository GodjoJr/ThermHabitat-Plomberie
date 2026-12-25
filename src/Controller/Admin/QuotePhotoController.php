<?php

namespace App\Controller\Admin;

use App\Entity\QuoteRequestPhoto;
use App\Quote\QuotePhotoStorage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Routing\Attribute\Route;

final class QuotePhotoController
{
    #[Route('/gestion/demandes/photo/{token:photo}', name: 'admin_quote_photo', requirements: ['token' => '[a-f0-9]{32}'], methods: ['GET'])]
    public function __invoke(QuoteRequestPhoto $photo, QuotePhotoStorage $storage): BinaryFileResponse
    {
        return new BinaryFileResponse($storage->path($photo), headers: ['Content-Type' => 'image/jpeg', 'X-Content-Type-Options' => 'nosniff'], public: false);
    }
}
