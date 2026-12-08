<?php
namespace App\Repositories\Support;


use App\Repositories\System\AdminRepository;
use App\Core\Database;
use App\Models\ContactMessage;

/** SQL của bảng contacts (tin nhắn từ trang Liên hệ). */
class ContactRepository extends AdminRepository
{
    public function insert(string $name, string $email, ?string $phone, string $message): int
    {
        Database::run(
            'INSERT INTO contacts (name, email, phone, message) VALUES (?, ?, ?, ?)',
            [$name, $email, $phone, $message]
        );
        return $this->lastInsertId();
    }

    /** @return ContactMessage[] mới nhất trước */
    public function search(?string $status, string $keyword, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($status, $keyword);
        $rows = Database::run(
            "SELECT * FROM contacts WHERE $where ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();
        return array_map([ContactMessage::class, 'fromRow'], $rows);
    }

    public function count(?string $status, string $keyword): int
    {
        [$where, $params] = $this->filter($status, $keyword);
        return (int) Database::run("SELECT COUNT(*) FROM contacts WHERE $where", $params)->fetchColumn();
    }

    private function filter(?string $status, string $keyword): array
    {
        $where  = ['1 = 1'];
        $params = [];
        if ($status !== null) {
            $where[]  = 'status = ?';
            $params[] = $status;
        }
        if ($keyword !== '') {
            $like     = $this->likePattern($keyword);
            $where[]  = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR message LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        return [implode(' AND ', $where), $params];
    }

    public function countNew(): int
    {
        return (int) Database::run("SELECT COUNT(*) FROM contacts WHERE status = 'new'")->fetchColumn();
    }

    public function find(int $id): ?ContactMessage
    {
        $row = Database::run('SELECT * FROM contacts WHERE id = ?', [$id])->fetch();
        return $row ? ContactMessage::fromRow($row) : null;
    }

    public function setStatus(int $id, string $status): void
    {
        Database::run('UPDATE contacts SET status = ? WHERE id = ?', [$status, $id]);
    }

    public function delete(int $id): void
    {
        Database::run('DELETE FROM contacts WHERE id = ?', [$id]);
    }
}
