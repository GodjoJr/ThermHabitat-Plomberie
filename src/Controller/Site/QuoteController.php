<?php

namespace App\Controller\Site;

use App\Audience\VisitCounter;
use App\Entity\Intervention;
use App\Entity\QuoteRequest;
use App\Form\QuoteType;
use App\Media\InvalidImage;
use App\Quote\FormTiming;
use App\Quote\QuoteSubmitter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

final class QuoteController extends AbstractController
{
    private const SUCCESS = 'Votre demande est bien envoyée. Nous vous rappellerons au numéro indiqué.';

    #[Route('/devis', name: 'quote_submit', methods: ['POST'])]
    public function submit(Request $request, QuoteSubmitter $submitter, FormTiming $timing, VisitCounter $counter, #[Autowire(service: 'limiter.quote')] RateLimiterFactoryInterface $limiter): Response
    {
        $postMax = $this->bytes((string) \ini_get('post_max_size'));
        if ($postMax > 0 && (int) $request->server->get('CONTENT_LENGTH') > $postMax) {
            return $this->failure($request, 'Vos photos sont trop lourdes. Envoyez-en moins, ou choisissez des images plus légères.', 413);
        }

        $quote = new QuoteRequest();
        $form = $this->createForm(QuoteType::class, $quote)->handleRequest($request);
        if (!$form->isSubmitted()) {
            return $this->failure($request, 'Votre demande n’a pas pu être envoyée. Réessayez ou appelez-nous directement.', 400);
        }

        // Robot : on répond comme si tout allait bien, sans rien enregistrer.
        if ('' !== (string) $form->get(QuoteType::HONEYPOT)->getData() || !$timing->isHuman((string) $form->get('stamp')->getData())) {
            return $this->success($request);
        }

        if ($form->isValid()) {
            if (!$limiter->create($request->getClientIp())->consume()->isAccepted()) {
                return $this->failure($request, 'Vous avez envoyé plusieurs demandes en peu de temps. Réessayez dans une heure ou appelez-nous.', 429, $form);
            }
            $intervention = $form->get('intervention')->getData();
            $quote->chooseIntervention($intervention instanceof Intervention ? $intervention : null);
            /** @var list<UploadedFile> $files */
            $files = array_values($form->get('photos')->getData() ?? []);
            try {
                $submitter->submit($quote, $files, $this->origin($request, $counter));

                return $this->success($request);
            } catch (InvalidImage $e) {
                $form->get('photos')->addError(new FormError($e->getMessage()));
            }
        }

        if ($this->wantsJson($request)) {
            return $this->json(['errors' => $this->errors($form)], 422);
        }

        return $this->render('site/quote_page.html.twig', ['form' => $form], new Response(status: 422));
    }

    #[Route('/devis', name: 'quote_done', methods: ['GET'])]
    public function done(Request $request): Response
    {
        return null === $request->getSession()->remove('quote_sent') ? $this->redirectToRoute('estimate') : $this->render('site/quote_page.html.twig', ['form' => null, 'message' => self::SUCCESS]);
    }

    /** Page d'où part la demande, pour savoir lesquelles sont utiles. */
    private function origin(Request $request, VisitCounter $counter): string
    {
        $path = (string) parse_url((string) $request->headers->get('Referer'), \PHP_URL_PATH);

        return isset($counter->pages()[$path]) ? $path : '/devis';
    }

    private function success(Request $request): Response
    {
        if ($this->wantsJson($request)) {
            return $this->json(['message' => self::SUCCESS], 201);
        }
        $request->getSession()->set('quote_sent', true);

        return $this->redirectToRoute('quote_done', status: 303);
    }

    /** @param FormInterface<mixed>|null $form saisie à garder à l'écran */
    private function failure(Request $request, string $message, int $status, ?FormInterface $form = null): Response
    {
        return $this->wantsJson($request)
            ? $this->json(['message' => $message], $status)
            : $this->render('site/quote_page.html.twig', ['form' => $form ?? $this->createForm(QuoteType::class), 'error' => $message], new Response(status: $status));
    }

    private function wantsJson(Request $request): bool
    {
        return str_contains((string) $request->headers->get('Accept'), 'application/json');
    }

    /**
     * @param FormInterface<mixed> $form
     *
     * @return array<string, string> premier message de chaque champ
     */
    private function errors(FormInterface $form): array
    {
        $errors = [];
        foreach ($form->getErrors(true) as $error) {
            $field = $error instanceof FormError ? $error->getOrigin() : null;
            while (null !== $field?->getParent()?->getParent()) {
                $field = $field->getParent();
            }
            $errors[null === $field || $field->isRoot() ? 'form' : $field->getName()] ??= $error instanceof FormError ? $error->getMessage() : '';
        }

        return $errors;
    }

    private function bytes(string $size): int
    {
        return (int) $size * match (strtoupper(substr(trim($size), -1))) {
            'G' => 1024 ** 3, 'M' => 1024 ** 2, 'K' => 1024, default => 1,
        };
    }
}
