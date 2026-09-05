<?php

namespace App\Http\Controllers;

use App\Support\LbData;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        return view('pages.home', ['pageTitle' => null]);
    }

    public function catalog(): View
    {
        return view('pages.catalog', ['pageTitle' => 'Acervo']);
    }

    public function work(string $slug): View
    {
        $work = LbData::workBySlug($slug);

        return view('pages.work', [
            'pageTitle' => $work ? $work['title'] : 'Obra não encontrada',
            'slug' => $slug,
        ]);
    }

    public function myShelf(): View
    {
        return view('pages.my-shelf', ['pageTitle' => 'Minha estante']);
    }

    public function howItWorks(): View
    {
        return view('pages.how-it-works', ['pageTitle' => 'Como funciona']);
    }
}
