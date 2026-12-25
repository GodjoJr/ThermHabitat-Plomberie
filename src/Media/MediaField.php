<?php

namespace App\Media;

use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Field\FieldTrait;
use Symfony\Contracts\Translation\TranslatableInterface;

/** Champ EasyAdmin : choisir une image de la bibliothèque ou en ajouter une. */
final class MediaField implements FieldInterface
{
    use FieldTrait;

    public static function new(string $propertyName, TranslatableInterface|string|bool|null $label = null): self
    {
        return (new self())
            ->setProperty($propertyName)
            ->setLabel($label)
            ->setTemplatePath('admin/media/field.html.twig')
            ->setFormType(MediaPickerType::class)
            ->setRequired(false);
    }
}
