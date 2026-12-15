<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Reservation;

final class ReservationController extends Controller
{
    public function handle(): void
    {
        $this->requireUser();
        $reservations = new Reservation();

        if ($this->isPost()) {
            $this->verifyCsrf();
            $action = (string) ($_POST['action'] ?? '');
            try {
                if ($action === 'reserve') {
                    $bookId = filter_var($_POST['book_id'] ?? null, FILTER_VALIDATE_INT);
                    if (!$bookId || $bookId < 1) {
                        throw new \DomainException('Pilih koleksi yang valid untuk direservasi.');
                    }
                    $reservations->createForUser((int) Auth::id(), (int) $bookId);
                    $this->flash('success', 'Reservasi berhasil diajukan dan masuk antrean petugas.');
                } elseif ($action === 'cancel') {
                    $reservationId = filter_var($_POST['reservation_id'] ?? null, FILTER_VALIDATE_INT);
                    if (!$reservationId || $reservationId < 1) {
                        throw new \DomainException('Reservasi yang dipilih tidak valid.');
                    }
                    $reservations->cancelForUser((int) $reservationId, (int) Auth::id());
                    $this->flash('success', 'Reservasi berhasil dibatalkan.');
                } else {
                    throw new \DomainException('Tindakan reservasi tidak valid.');
                }
            } catch (\DomainException $e) {
                $this->flash('error', $e->getMessage());
            }
            $this->redirect('reservasi.php');
        }

        $reservations->expireReadyReservations();
        $query = trim((string) ($_GET['q'] ?? ''));
        if (text_length($query) > 100) {
            $this->flash('error', 'Pencarian koleksi maksimal 100 karakter.');
            $this->redirect('reservasi.php');
        }
        $access = $reservations->accessForUser((int) Auth::id());
        $this->view('borrower/reservations', [
            'title' => 'Reservasi Koleksi — Aksara Maca',
            'active' => '',
            'query' => $query,
            'canReserve' => $access['can_reserve'],
            'accessMessage' => $access['message'],
            'books' => $access['can_reserve'] ? $reservations->reservableBooks((int) Auth::id(), $query) : [],
            'reservations' => $reservations->forUser((int) Auth::id()),
            'reservationDays' => (new \App\Models\LoanSetting())->days('reservation_days', 7),
        ]);
    }
}
