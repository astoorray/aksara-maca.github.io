<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\FormToken;
use App\Core\Session;
use App\Core\Validator;
use App\Models\BookRecommendation;

final class BookRecommendationController extends Controller
{
    private const TOKEN_SCOPE = 'public-book-recommendation';

    public function handle(): void
    {
        if ($this->isPost()) {
            $this->verifyCsrf();
            if (!FormToken::consume(self::TOKEN_SCOPE, $_POST['submission_token'] ?? null)) {
                $this->flash('warning', 'Formulir ini sudah dikirim atau kedaluwarsa. Muat ulang halaman sebelum mencoba lagi.');
                $this->redirect('rekomendasi-buku.php');
            }
            $this->submit();
        }

        $user = Auth::check() ? Auth::user() : null;
        $this->view('requests/recommendation', [
            'title' => 'Rekomendasi Buku — Aksara Maca',
            'active' => '',
            'errors' => Session::pullErrors(),
            'submissionToken' => FormToken::issue(self::TOKEN_SCOPE),
            'suggestedName' => $user['name'] ?? '',
            'suggestedContact' => $user['email'] ?? '',
        ]);
        Session::clearOld();
    }

    private function submit(): void
    {
        $input = $this->input();
        $values = [
            'requester_name' => trim((string) ($input['requester_name'] ?? '')),
            'requester_contact' => trim((string) ($input['requester_contact'] ?? '')),
            'book_title' => trim((string) ($input['book_title'] ?? '')),
            'author' => trim((string) ($input['author'] ?? '')),
            'publisher' => trim((string) ($input['publisher'] ?? '')),
            'publication_year' => trim((string) ($input['publication_year'] ?? '')),
            'reason' => trim((string) ($input['reason'] ?? '')),
        ];
        $validator = Validator::make($values, [
            'requester_name' => 'required|max:100',
            'requester_contact' => 'max:120',
            'book_title' => 'required|max:200',
            'author' => 'required|max:150',
            'publisher' => 'max:150',
            'publication_year' => 'int',
            'reason' => 'required|max:2000',
        ], [
            'requester_name' => 'Nama pengusul',
            'requester_contact' => 'Kontak',
            'book_title' => 'Judul buku',
            'author' => 'Nama penulis',
            'publisher' => 'Penerbit',
            'publication_year' => 'Tahun terbit',
            'reason' => 'Alasan rekomendasi',
        ]);
        $errors = $validator->errors();

        if ($values['requester_contact'] !== '' && !$this->validContact($values['requester_contact'])) {
            $errors['requester_contact'] = 'Masukkan email yang valid atau nomor telepon minimal 8 digit.';
        }
        if ($values['publication_year'] !== '') {
            $year = filter_var($values['publication_year'], FILTER_VALIDATE_INT);
            if ($year !== false && ($year < 1000 || $year > (int) date('Y') + 1)) {
                $errors['publication_year'] = 'Tahun terbit harus antara 1000 dan tahun depan.';
            }
        }

        if ($errors) {
            Session::flashInput($values, $errors);
            $this->redirect('rekomendasi-buku.php');
        }

        $userId = Auth::check() ? Auth::id() : null;
        $id = (new BookRecommendation())->create([
            'user_id' => $userId,
            'requester_name' => $values['requester_name'],
            'requester_contact' => $values['requester_contact'] !== '' ? $values['requester_contact'] : null,
            'book_title' => $values['book_title'],
            'author' => $values['author'],
            'publisher' => $values['publisher'] !== '' ? $values['publisher'] : null,
            'publication_year' => $values['publication_year'] !== '' ? (int) $values['publication_year'] : null,
            'reason' => $values['reason'],
            'status' => 'pending',
        ]);
        if ($id < 1) {
            throw new \RuntimeException('Rekomendasi buku gagal disimpan.');
        }

        Session::clearOld();
        $this->flash('success', 'Rekomendasi buku berhasil dikirim dan menunggu peninjauan admin. Rekomendasi ini belum menjadi bagian dari katalog.');
        $this->redirect('rekomendasi-buku.php');
    }

    private function validContact(string $contact): bool
    {
        if (filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            return true;
        }
        $digits = preg_replace('/\D+/', '', $contact) ?? '';
        return preg_match('/^\+?[0-9()\s.-]{8,25}$/', $contact) === 1 && strlen($digits) >= 8;
    }
}
