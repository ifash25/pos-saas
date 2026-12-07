<?php
namespace App\Controllers;

class LandingController
{
    public function index(): void
    {
        view('landing.index', ['title' => 'POS Modern untuk Cafe & Resto'], 'layouts/public');
    }
}
