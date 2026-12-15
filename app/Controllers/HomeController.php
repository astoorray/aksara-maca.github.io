<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\LoanExtension;
use App\Models\Loan;
use App\Models\Book;
use App\Models\Category;
use App\Models\LoanSetting;
use App\Models\Member;

final class HomeController extends Controller
{
    public function index(): void
    {
        $books = new Book();
        $loanSettings = new LoanSetting();
        $loanDays = array_values(array_unique(array_map(
            static fn(array $rule): int => (int) $rule['loan_days'],
            $loanSettings->rules()
        )));
        sort($loanDays);
        $renewalNotifications = [];
        if (Auth::check() && (Auth::user()['role'] ?? '') === 'user') {
            $renewalNotifications = array_slice(array_values(array_filter(
                (new LoanExtension())->requestsForUser((int) Auth::id()),
                static fn(array $request): bool => in_array($request['status'], ['approved', 'rejected'], true)
            )), 0, 3);
        }
        $this->view('home/index', [
            'title'      => 'Aksara Maca — ruang baca, ruang bertumbuh',
            'active'     => 'home',
            'categories' => (new Category())->popular(4),
            'latest'     => $books->latest(4),
            'popularBooks' => (new Loan())->popularBooks(4),
            'stats'      => $books->stats() + ['categories' => (new Category())->count(), 'members' => (new Member())->count("status = 'aktif'")],
            'renewalNotifications' => $renewalNotifications,
            'loanDays' => $loanDays ?: [$loanSettings->days('loan_days', 7)],
            'loanRules' => $loanSettings->rules(),
            'reservationDays' => $loanSettings->days('reservation_days', 7),
            'maxExtensionDays' => $loanSettings->days('max_extension_days', 14),
            'maxExtensionsPerLoan' => $loanSettings->days('max_extensions_per_loan', 1),
        ]);
    }
}
