<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Models\Member;

final class MemberCardController extends Controller
{
    public function index(): void
    {
        $this->requireStaff();
        $query = trim((string) ($_GET['q'] ?? ''));
        if (strlen($query) > 50) {
            $query = substr($query, 0, 50);
        }
        $member = $query !== '' ? (new Member())->findByIdentity($query) : null;
        $this->view('admin/members/card', [
            'title' => 'Cetak Kartu Anggota',
            'nav' => 'members',
            'query' => $query,
            'member' => $member,
        ], 'layouts/admin');
    }
}
