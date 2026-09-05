<?php

namespace App\Http\Controllers;

use App\Support\LbData;
use Illuminate\View\View;

class AppController extends Controller
{
    public function dashboard(): View
    {
        return view('pages.app.dashboard', ['pageTitle' => 'Visão geral']);
    }

    public function circulation(): View
    {
        return view('pages.app.circulation', ['pageTitle' => 'Circulação']);
    }

    public function collection(): View
    {
        return view('pages.app.collection', ['pageTitle' => 'Acervo']);
    }

    public function work(string $id): View
    {
        $work = LbData::workById((int) $id);

        return view('pages.app.work', [
            'pageTitle' => $work ? $work['title'] : 'Obra não encontrada',
            'workId' => (int) $id,
        ]);
    }

    public function readers(): View
    {
        return view('pages.app.readers', ['pageTitle' => 'Leitores']);
    }

    public function holds(): View
    {
        return view('pages.app.holds', ['pageTitle' => 'Reservas']);
    }

    public function fines(): View
    {
        return view('pages.app.fines', ['pageTitle' => 'Multas']);
    }

    public function reports(): View
    {
        return view('pages.app.reports', ['pageTitle' => 'Relatórios']);
    }

    public function settings(): View
    {
        return view('pages.app.settings', ['pageTitle' => 'Configurações']);
    }
}
