<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return $this->redirectToRoute('admin_user_index');
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setDefaultColorScheme('dark')
            ->setTitle('La boutique française');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Dashboard', 'fa fa-home');
        yield MenuItem::linkTo(UserCrudController::class, 'Users', 'fas fa-list');
        yield MenuItem::linkTo(CategoryCrudController::class, 'Categories', 'fas fa-list');
        yield MenuItem::linkTo(ProductCrudController::class, 'Products', 'fas fa-list');
        yield MenuItem::linkTo(CarrierCrudController::class, 'Carriers', 'fas fa-list');
        yield MenuItem::linkTo(OrderCrudController::class, 'Orders', 'fas fa-list');
    }
}
