<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\FormToken;
use App\Core\Session;
use App\Core\Validator;
use App\Models\FeedbackMessage;

final class FeedbackController extends Controller
{
    private const TOKEN_SCOPE = 'public-feedback';

    private const CATEGORIES = [
        'library_service',
        'book_collection',
        'website_design',
        'website_feature',
        'other',
    ];

    public function handle(): void
    {
        if ($this->isPost()) {
            $this->verifyCsrf();
            if (!FormToken::consume(self::TOKEN_SCOPE, $_POST['submission_token'] ?? null)) {
                $this->flash('warning', 'Formulir ini sudah dikirim atau kedaluwarsa. Muat ulang halaman sebelum mencoba lagi.');
                $this->redirect('kritik-saran.php');
            }
            $this->submit();
        }

        $user = Auth::check() ? Auth::user() : null;
        $this->view('requests/feedback', [
            'title' => 'Kritik dan Saran — Aksara Maca',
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
            'sender_name' => trim((string) ($input['sender_name'] ?? '')),
            'sender_contact' => trim((string) ($input['sender_contact'] ?? '')),
            'category' => trim((string) ($input['category'] ?? '')),
            'message' => trim((string) ($input['message'] ?? '')),
        ];
        $errors = Validator::make($values, [
            'sender_name' => 'max:100',
            'sender_contact' => 'max:120',
            'category' => 'required|in:' . implode(',', self::CATEGORIES),
            'message' => 'required|max:5000',
        ], [
            'sender_name' => 'Nama pengirim',
            'sender_contact' => 'Kontak',
            'category' => 'Kategori masukan',
            'message' => 'Isi kritik dan saran',
        ])->errors();

        if ($values['sender_contact'] !== '' && !$this->validContact($values['sender_contact'])) {
            $errors['sender_contact'] = 'Masukkan email yang valid atau nomor telepon minimal 8 digit.';
        }
        if ($errors) {
            Session::flashInput($values, $errors);
            $this->redirect('kritik-saran.php');
        }

        $userId = Auth::check() ? Auth::id() : null;
        $id = (new FeedbackMessage())->create([
            'user_id' => $userId,
            'sender_name' => $values['sender_name'] !== '' ? $values['sender_name'] : null,
            'sender_contact' => $values['sender_contact'] !== '' ? $values['sender_contact'] : null,
            'category' => $values['category'],
            'message' => $values['message'],
            'status' => 'unread',
        ]);
        if ($id < 1) {
            throw new \RuntimeException('Kritik dan saran gagal disimpan.');
        }

        Session::clearOld();
        $this->flash('success', 'Kritik dan saran berhasil dikirim. Informasi pengirim hanya dapat dilihat admin.');
        $this->redirect('kritik-saran.php');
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
