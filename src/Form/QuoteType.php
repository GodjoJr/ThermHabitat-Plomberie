<?php

namespace App\Form;

use App\Entity\Intervention;
use App\Entity\QuoteRequest;
use App\Quote\FormTiming;
use App\Quote\PhoneNormalizer;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/** @extends AbstractType<QuoteRequest> */
final class QuoteType extends AbstractType
{
    public const HONEYPOT = 'site_web';

    public function __construct(private readonly FormTiming $timing)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('intervention', EntityType::class, [
                'class' => Intervention::class, 'label' => 'Intervention', 'required' => false, 'mapped' => false, 'placeholder' => 'Autre demande',
                'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('i')->join('i.trade', 't')->addSelect('t')->where('i.active = true AND t.published = true')->orderBy('t.position')->addOrderBy('i.position'),
                'group_by' => 'trade.name', 'choice_label' => 'name', 'invalid_message' => 'Choisissez une intervention dans la liste.',
            ])
            ->add('name', TextType::class, ['label' => 'Nom', 'attr' => ['autocomplete' => 'name', 'maxlength' => 100]])
            ->add('phone', TelType::class, ['label' => 'Téléphone', 'attr' => ['autocomplete' => 'tel', 'maxlength' => 25], 'invalid_message' => 'Indiquez un numéro de téléphone à dix chiffres, par exemple 06 12 34 56 78.'])
            ->add('email', EmailType::class, ['label' => 'E-mail (facultatif)', 'required' => false, 'attr' => ['autocomplete' => 'email', 'maxlength' => 180]])
            ->add('town', TextType::class, ['label' => 'Commune des travaux', 'attr' => ['autocomplete' => 'address-level2', 'maxlength' => 100]])
            ->add('message', TextareaType::class, ['label' => 'Décrivez votre besoin', 'attr' => ['rows' => 5, 'maxlength' => 3000]])
            ->add('photos', FileType::class, [
                'label' => 'Ajouter des photos (facultatif, 3 au maximum)', 'required' => false, 'mapped' => false, 'multiple' => true,
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp,image/heic,image/heif'],
                'constraints' => [
                    new Assert\Count(max: QuoteRequest::MAX_PHOTOS, maxMessage: 'Choisissez 3 photos au maximum.'),
                    new Assert\All([new Assert\File(
                        maxSize: '8M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif'],
                        maxSizeMessage: self::PHOTO_ERROR, mimeTypesMessage: self::PHOTO_ERROR, uploadIniSizeErrorMessage: self::PHOTO_ERROR, uploadErrorMessage: 'Cette photo n’a pas été reçue. Réessayez.',
                    )]),
                ],
            ])
            ->add(self::HONEYPOT, TextType::class, ['label' => 'Ne pas remplir', 'required' => false, 'mapped' => false, 'attr' => ['tabindex' => -1, 'autocomplete' => 'off']])
            ->add('stamp', HiddenType::class, ['mapped' => false, 'data' => $this->timing->stamp()])
            ->add('submissionKey', HiddenType::class, ['data' => Uuid::v4()->toRfc4122(), 'constraints' => [new Assert\NotBlank(), new Assert\Uuid()]]);

        $builder->get('phone')->addModelTransformer(new CallbackTransformer(
            static fn (?string $phone) => $phone,
            static fn (?string $raw) => null === $raw ? null : (PhoneNormalizer::normalize($raw) ?? throw new TransformationFailedException('Numéro invalide.')),
        ));
    }

    public const PHOTO_ERROR = 'Cette photo ne peut pas être ajoutée. Choisissez une image JPEG, PNG ou WebP de 8 Mo au maximum.';

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => QuoteRequest::class, 'csrf_message' => 'La page a expiré. Envoyez de nouveau votre demande.', 'attr' => ['novalidate' => 'novalidate']]);
    }

    public function getBlockPrefix(): string
    {
        return 'devis';
    }
}
