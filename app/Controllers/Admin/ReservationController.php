<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Reservation;

final class ReservationController extends Controller
{
    public function handle(): void
    {
        $this->requireStaff();
        $reservations = new Reservation();

        if ($this->isPost()) {
            $this->verifyCsrf();
            $reservationId = filter_var($_POST['reservation_id'] ?? null, FILTER_VALIDATE_INT);
            $decision = (string) ($_POST['decision'] ?? '');
            try {
                if (!$reservationId || $reservationId < 1) {
                    throw new \DomainException('Reservasi yang dipilih tidak valid.');
                }
                $reservations->process((int) $reservationId, (int) Auth::id(), $decision);
                $this->flash(
                    'success',
                    $decision === 'ready'
                        ? 'Koleksi disiapkan untuk pemustaka sesuai urutan antrean.'
                        : 'Reservasi berhasil dibatalkan.'
                );
            } catch (\DomainException $e) {
                $this->flash('error', $e->getMessage());
            }
            $this->redirect('admin/reservations.php');
        }

        $reservations->expireReadyReservations();
        $status = (string) ($_GET['status'] ?? 'active');
        if (!in_array($status, ['active', 'pending', 'ready', 'fulfilled', 'cancelled', 'expired'], true)) {
            $status = 'active';
        }
        $this->view('admin/reservations/index', [
            'title' => 'Reservasi Koleksi',
            'nav' => 'reservations',
            'status' => $status,
            'rows' => $reservations->forAdmin($status),
            'reservationDays' => (new \App\Models\LoanSetting())->days('reservation_days', 7),
        ], 'layouts/admin');
    }
}
