<?php
namespace App\Controller;

final class HomeController
{
    public function index(): void
    {
        render('home', [
            'pageTitle'     => 'givemegifts — Your wedding wishlist, shared with one link',
            'layoutMode'    => 'scroll',
            'scrollVariant' => 'home',
            'hideFooter'    => true,
            'activeNav'     => 'home',
        ]);
    }

    public function about(): void
    {
        render('about', [
            'pageTitle' => 'About',
            'activeNav' => 'about',
        ]);
    }
}
