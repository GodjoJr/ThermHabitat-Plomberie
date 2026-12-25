<?php

namespace App\Controller\Admin;

use App\Entity\EmergencyRate;
use App\Entity\Intervention;
use App\Entity\User;
use App\Form\EmergencyRateType;
use App\Form\InterventionPriceType;
use App\Revision\RevisionRecorder;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/** Tous les prix sur un seul écran. */
final class PriceController extends AbstractController
{
    #[AdminRoute('/prix', name: 'prices')]
    public function __invoke(Request $request, EntityManagerInterface $em, RevisionRecorder $revisions): Response
    {
        $interventions = $em->getRepository(Intervention::class)->createQueryBuilder('i')->join('i.trade', 't')->addSelect('t')
            ->where('i.active = true')->orderBy('t.position')->addOrderBy('i.position')->addOrderBy('i.id')->getQuery()->getResult();
        $rates = $em->getRepository(EmergencyRate::class)->findBy([], ['position' => 'ASC', 'id' => 'ASC']);
        $before = array_map($this->prices(...), [...$interventions, ...$rates]);

        $form = $this->createFormBuilder(['interventions' => $interventions, 'rates' => $rates])
            ->add('interventions', CollectionType::class, ['entry_type' => InterventionPriceType::class, 'label' => false])
            ->add('rates', CollectionType::class, ['entry_type' => EmergencyRateType::class, 'label' => false])
            ->add('save', SubmitType::class, ['label' => 'Enregistrer mes prix', 'attr' => ['class' => 'btn-primary']])
            ->add('confirm', SubmitType::class, ['label' => 'Tout enregistrer et confirmer les prix d’exemple', 'attr' => ['class' => 'btn-secondary']])
            ->getForm()->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $confirm = $form->get('confirm');
            $all = $confirm instanceof \Symfony\Component\Form\SubmitButton && $confirm->isClicked();
            $changed = [];
            foreach ([...$interventions, ...$rates] as $i => $item) {
                if ($all || $this->prices($item) !== $before[$i]) {
                    $item->isDemo = false;
                    $changed[] = $item;
                }
            }
            $em->flush();
            /** @var User $user */
            $user = $this->getUser();
            foreach ($changed as $item) {
                $revisions->record($item, $user);
            }
            $this->addFlash('success', 'Vos prix sont enregistrés et visibles sur le site.');

            return $this->redirectToRoute('admin_prices');
        }

        return $this->render('admin/prices.html.twig', [
            'form' => $form,
            'has_demo' => array_any([...$interventions, ...$rates], static fn (Intervention|EmergencyRate $item) => $item->isDemo),
        ]);
    }

    /** @return list<mixed> */
    private function prices(Intervention|EmergencyRate $item): array
    {
        return $item instanceof Intervention ? [$item->priceMin, $item->priceMax, $item->quoteOnly] : [null === $item->amount ? null : (float) $item->amount];
    }
}
