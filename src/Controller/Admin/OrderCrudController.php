<?php

namespace App\Controller\Admin;

use App\Entity\Order;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class OrderCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Order::class;
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            // ...
            // this prevents creating or deleting entities in the backend
            ->disable(Action::NEW, Action::DELETE, Action::EDIT)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);

    }


    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id', 'Order ID'),
            DateTimeField::new('createdAt', 'Order Date'),
            NumberField::new('state', 'Status')
                ->setTemplatePath('admin/order_state.html.twig'),
            AssociationField::new('user', 'User information'),
            TextField::new('carrierName', 'Carrier')
                ->onlyOnDetail(),
            MoneyField::new('carrierPrice')
                ->setCurrency('EUR')
                ->onlyOnDetail(),
            CollectionField::new('orderDetails', 'Order items')
                ->onlyOnDetail()
                ->setTemplatepath('admin/order_details.html.twig'),
            NumberField::new('orderDetailsCount')
                ->onlyOnIndex(),

        ];
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setPaginatorPageSize(15)
            ->setEntityLabelInPlural('Orders')->setDefaultSort(['createdAt' => 'DESC']);
    }

}
