<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class BookRecommendation extends Model
{
    protected string $table = 'book_recommendations';
    protected array $fillable = [
        'user_id', 'requester_name', 'requester_contact', 'book_title', 'author',
        'publisher', 'publication_year', 'reason', 'status',
    ];

    public function adminList(string $status = ''): array
    {
        $allowedStatuses = ['pending', 'considering', 'accepted', 'rejected'];
        $where = '';
        $params = [];
        if (in_array($status, $allowedStatuses, true)) {
            $where = ' WHERE r.status = ?';
            $params[] = $status;
        }

        return $this->run(
            "SELECT r.*, linked_user.name AS linked_user_name, processor.name AS processor_name
               FROM book_recommendations r
               LEFT JOIN users linked_user ON linked_user.id = r.user_id
               LEFT JOIN users processor ON processor.id = r.processed_by
              $where
              ORDER BY (r.status = 'pending') DESC, r.created_at DESC, r.id DESC",
            $params
        )->fetchAll();
    }

    public function updateReview(int $id, string $status, string $note, int $adminId): bool
    {
        $this->run(
            'UPDATE book_recommendations
                SET status = ?, admin_note = ?, processed_by = ?, reviewed_at = NOW()
              WHERE id = ?',
            [$status, $note !== '' ? $note : null, $adminId, $id]
        );
        return $this->find($id) !== null;
    }
}
