<?php

namespace App\Media;

use App\Entity\Media;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<Media>
 *
 * @implements DataTransformerInterface<Media, string>
 */
final class MediaPickerType extends AbstractType implements DataTransformerInterface
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addModelTransformer($this);
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $data = $form->getData();
        $view->vars['media'] = $data instanceof Media ? $data : null;
    }

    public function transform(mixed $value): string
    {
        return $value instanceof Media ? (string) $value->id : '';
    }

    public function reverseTransform(mixed $value): ?Media
    {
        if (null === $value || '' === $value) {
            return null;
        }

        return $this->em->find(Media::class, (int) $value) ?? throw new TransformationFailedException('Image introuvable.', invalidMessage: 'Cette image n’existe plus. Choisissez-en une autre.');
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['compound' => false, 'required' => false]);
    }

    public function getParent(): string
    {
        return TextType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'media_picker';
    }
}
