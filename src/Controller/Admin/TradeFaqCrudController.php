<?php

namespace App\Controller\Admin;

use App\Entity\TradeFaq;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;

/** @extends AbstractContentCrudController<TradeFaq> */
#[AdminRoute('/metiers-questions', name: 'trade_faqs')]
final class TradeFaqCrudController extends AbstractContentCrudController
{
    // Écran utilisé seulement à l'intérieur d'un métier
    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::INDEX, Action::NEW, Action::EDIT, Action::DELETE, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield $this->text('question', 'Question');
        yield $this->longText('answer', 'Réponse');
        yield IntegerField::new('position', 'Ordre')->setColumns(3);
    }

    public static function getEntityFqcn(): string
    {
        return TradeFaq::class;
    }
}
