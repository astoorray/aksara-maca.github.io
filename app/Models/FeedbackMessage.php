<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class FeedbackMessage extends Model
{
    protected string $table = 'feedback_messages';
    protected array $fillable = [
        'user_id', 'sender_name', 'sender_contact', 'category', 'message', 'status',
    ];

    public function adminList(string $status = ''): array
    {
        $allowedStatuses = ['unread', 'reviewing', 'completed'];
        $where = '';
        $params = [];
        if (in_array($status, $allowedStatuses, true)) {
            $where = ' WHERE f.status = ?';
            $params[] = $status;
        }

        return $this->run(
            "SELECT f.*, linked_user.name AS linked_user_name, processor.name AS processor_name
               FROM feedback_messages f
               LEFT JOIN users linked_user ON linked_user.id = f.user_id
               LEFT JOIN users processor ON processor.id = f.processed_by
              $where
              ORDER BY (f.status = 'unread') DESC, f.created_at DESC, f.id DESC",
            $params
        )->fetchAll();
    }

    public function updateReview(int $id, string $status, string $response, int $adminId): bool
    {
        $this->run(
            'UPDATE feedback_messages
                SET status = ?, admin_response = ?, processed_by = ?, reviewed_at = NOW()
              WHERE id = ?',
            [$status, $response !== '' ? $response : null, $adminId, $id]
        );
        return $this->find($id) !== null;
    }
}
