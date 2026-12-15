<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Member;

final class BorrowerMemberCardController extends Controller
{
    public function index(): void
    {
        $this->requireUser();
        $member = (new Member())->findForUser((int) Auth::id());

        $this->view('borrower/member-card', [
            'title' => 'Kartu Anggota Saya — Aksara Maca',
            'active' => '',
            'member' => $member,
        ]);
    }
}
