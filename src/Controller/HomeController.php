<?php
namespace App\Controller;

final class HomeController
{
    public function index(): void
    {
        render('home', [
            'pageTitle' => 'Home',
        ]);
    }

    public function about(): void
    {
        render('about', [
            'pageTitle' => 'About',
        ]);
    }
}
