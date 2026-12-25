<?php

namespace App\Controller\Admin;

use App\Entity\TradeSection;
use App\Enum\SceneSpot;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;

/** @extends AbstractContentCrudController<TradeSection> */
#[AdminRoute('/metiers-parties', name: 'trade_sections')]
final class TradeSectionCrudController extends AbstractContentCrudController
{
    // Écran utilisé seulement à l'intérieur d'un métier
    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::INDEX, Action::NEW, Action::EDIT, Action::DELETE, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield $this->text('title', 'Titre');
        yield $this->richText('body', 'Texte');
        yield $this->image('image', 'Image');
        yield ChoiceField::new('spot', 'Élément du dessin à mettre en avant')->setFormTypeOption('choice_label', static fn (SceneSpot $spot) => $spot->label())->setRequired(false)->setColumns(9)->setHelp('Le visiteur touche cet élément en haut de la page.');
        yield IntegerField::new('position', 'Ordre')->setColumns(3);
    }

    public static function getEntityFqcn(): string
    {
        return TradeSection::class;
    }
}
