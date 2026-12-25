<?php

namespace App\Form;

use App\Entity\Intervention;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AbstractType<Intervention> */
final class InterventionPriceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $price = ['required' => false, 'attr' => ['min' => 1, 'inputmode' => 'numeric'], 'invalid_message' => 'Indiquez un prix en euros, sans centimes.'];
        $builder
            ->add('priceMin', IntegerType::class, ['label' => 'De'] + $price)
            ->add('priceMax', IntegerType::class, ['label' => 'à'] + $price)
            ->add('quoteOnly', CheckboxType::class, ['label' => 'Sur devis', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Intervention::class]);
    }
}
