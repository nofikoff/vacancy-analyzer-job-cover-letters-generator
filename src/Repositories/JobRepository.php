<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database\Connection;
use App\Models\JobVacancy;
use PDO;

class JobRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Connection::getInstance();
    }

    public function create(array $data): int
    {
        $sql = <<<SQL
            INSERT INTO job_vacancies (source_url, job_description, status, ai_response, user_comment)
            VALUES (:source_url, :job_description, :status, :ai_response, :user_comment)
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'source_url' => $data['source_url'],
            'job_description' => $data['job_description'],
            'status' => $data['status'],
            'ai_response' => json_encode($data['ai_response'], JSON_UNESCAPED_UNICODE),
            'user_comment' => $data['user_comment'] ?? null,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function findById(int $id): ?JobVacancy
    {
        $sql = 'SELECT * FROM job_vacancies WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);

        $row = $stmt->fetch();

        return $row ? JobVacancy::fromArray($row) : null;
    }

    public function findByUrl(string $url): ?JobVacancy
    {
        $sql = 'SELECT * FROM job_vacancies WHERE source_url = :url';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['url' => $url]);

        $row = $stmt->fetch();

        return $row ? JobVacancy::fromArray($row) : null;
    }

    /**
     * @return JobVacancy[]
     */
    public function findAll(array $filters = []): array
    {
        $sql = 'SELECT * FROM job_vacancies WHERE 1=1';
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= ' AND status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['date_from'])) {
            $sql .= ' AND created_at >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $sql .= ' AND created_at <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }

        if (!empty($filters['search'])) {
            $sql .= ' AND source_url LIKE :search';
            $params['search'] = '%' . $filters['search'] . '%';
        }

        $sql .= ' ORDER BY created_at DESC';

        if (!empty($filters['limit'])) {
            $sql .= ' LIMIT ' . (int)$filters['limit'];
            if (!empty($filters['offset'])) {
                $sql .= ' OFFSET ' . (int)$filters['offset'];
            }
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => JobVacancy::fromArray($row), $rows);
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = ['id' => $id];

        foreach ($data as $key => $value) {
            if ($key === 'ai_response' && is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
            }
            $fields[] = "{$key} = :{$key}";
            $params[$key] = $value;
        }

        if (empty($fields)) {
            return false;
        }

        $sql = 'UPDATE job_vacancies SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute($params);
    }

    public function updateComment(int $id, ?string $comment): bool
    {
        $sql = 'UPDATE job_vacancies SET user_comment = :comment WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute(['id' => $id, 'comment' => $comment]);
    }

    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM job_vacancies WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute(['id' => $id]);
    }

    public function getStatistics(): array
    {
        $sql = <<<SQL
            SELECT
                COUNT(*) as total,
                SUM(CASE WHEN status = 'match' THEN 1 ELSE 0 END) as match_count,
                SUM(CASE WHEN status = 'no_match' THEN 1 ELSE 0 END) as no_match_count,
                SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as error_count
            FROM job_vacancies
        SQL;

        $stmt = $this->pdo->query($sql);

        return $stmt->fetch();
    }

    public function count(array $filters = []): int
    {
        $sql = 'SELECT COUNT(*) FROM job_vacancies WHERE 1=1';
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= ' AND status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['date_from'])) {
            $sql .= ' AND created_at >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }

        if (!empty($filters['search'])) {
            $sql .= ' AND source_url LIKE :search';
            $params['search'] = '%' . $filters['search'] . '%';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    }
}
