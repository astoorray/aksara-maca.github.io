<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class LiteracyActivitiesController extends Controller
{
    public function index(): void
    {
        $this->view('literacy/activities', [
            'title' => 'Kegiatan Literasi Informasi — Aksara Maca',
            'active' => 'literacy',
        ]);
    }
}
