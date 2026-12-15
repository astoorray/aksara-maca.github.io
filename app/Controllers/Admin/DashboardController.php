<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\User;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $this->requireStaff();
        $loans = new Loan();
        $members = new Member();
        $this->view('admin/dashboard/index', [
            'title'     => 'Dasbor',
            'nav'       => 'dashboard',
            'bookStats' => (new Book())->stats(),
            'loanStats' => $loans->stats(),
            'members'   => $members->count(),
            'activeMembers' => $members->activeCount(),
            'pendingReservations' => (new Reservation())->pendingCount(),
            'accountStats' => (new User())->accountStats(),
            'isAdmin' => \App\Core\Auth::isAdmin(),
            'cats'      => (new Category())->count(),
            'recent'    => $loans->recent(6),
            'overdue'   => array_slice($loans->list('terlambat'), 0, 5),
            'loanActivity' => $loans->monthlyActivity(),
            'popularBooks' => $loans->popularBooks(),
        ], 'layouts/admin');
    }
}
