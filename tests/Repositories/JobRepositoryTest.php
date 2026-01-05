<?php

declare(strict_types=1);

namespace Tests\Repositories;

use App\Repositories\JobRepository;
use PDO;
use PDOStatement;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class JobRepositoryTest extends TestCase
{
    private PDO&MockObject $pdo;
    private PDOStatement&MockObject $stmt;
    private JobRepository $repository;

    protected function setUp(): void
    {
        $this->pdo = $this->createMock(PDO::class);
        $this->stmt = $this->createMock(PDOStatement::class);
        $this->repository = new JobRepository($this->pdo);
    }

    public function testCreateReturnsInsertedId(): void
    {
        $this->pdo->method('prepare')->willReturn($this->stmt);
        $this->stmt->method('execute')->willReturn(true);
        $this->pdo->method('lastInsertId')->willReturn('42');

        $data = [
            'source_url' => 'https://example.com/job',
            'job_description' => 'Test description',
            'status' => 'match',
            'ai_response' => ['match' => true],
        ];

        $id = $this->repository->create($data);

        $this->assertEquals(42, $id);
    }

    public function testFindByIdReturnsVacancy(): void
    {
        $row = [
            'id' => 1,
            'source_url' => 'https://example.com/job',
            'job_description' => 'Test',
            'status' => 'match',
            'ai_response' => '{"match": true}',
            'user_comment' => null,
            'created_at' => '2025-01-01 12:00:00',
            'updated_at' => '2025-01-01 12:00:00',
        ];

        $this->pdo->method('prepare')->willReturn($this->stmt);
        $this->stmt->method('execute')->willReturn(true);
        $this->stmt->method('fetch')->willReturn($row);

        $vacancy = $this->repository->findById(1);

        $this->assertNotNull($vacancy);
        $this->assertEquals(1, $vacancy->getId());
        $this->assertEquals('https://example.com/job', $vacancy->getSourceUrl());
    }

    public function testFindByIdReturnsNullWhenNotFound(): void
    {
        $this->pdo->method('prepare')->willReturn($this->stmt);
        $this->stmt->method('execute')->willReturn(true);
        $this->stmt->method('fetch')->willReturn(false);

        $vacancy = $this->repository->findById(999);

        $this->assertNull($vacancy);
    }

    public function testFindByUrlReturnsVacancy(): void
    {
        $row = [
            'id' => 1,
            'source_url' => 'https://example.com/job',
            'job_description' => 'Test',
            'status' => 'match',
            'ai_response' => '{"match": true}',
            'user_comment' => null,
            'created_at' => '2025-01-01 12:00:00',
            'updated_at' => '2025-01-01 12:00:00',
        ];

        $this->pdo->method('prepare')->willReturn($this->stmt);
        $this->stmt->method('execute')->willReturn(true);
        $this->stmt->method('fetch')->willReturn($row);

        $vacancy = $this->repository->findByUrl('https://example.com/job');

        $this->assertNotNull($vacancy);
        $this->assertEquals('https://example.com/job', $vacancy->getSourceUrl());
    }

    public function testFindAllReturnsArrayOfVacancies(): void
    {
        $rows = [
            [
                'id' => 1,
                'source_url' => 'https://example.com/job1',
                'job_description' => 'Test 1',
                'status' => 'match',
                'ai_response' => '{"match": true}',
                'user_comment' => null,
                'created_at' => '2025-01-01 12:00:00',
                'updated_at' => '2025-01-01 12:00:00',
            ],
            [
                'id' => 2,
                'source_url' => 'https://example.com/job2',
                'job_description' => 'Test 2',
                'status' => 'no_match',
                'ai_response' => '{"match": false}',
                'user_comment' => null,
                'created_at' => '2025-01-02 12:00:00',
                'updated_at' => '2025-01-02 12:00:00',
            ],
        ];

        $this->pdo->method('prepare')->willReturn($this->stmt);
        $this->stmt->method('execute')->willReturn(true);
        $this->stmt->method('fetchAll')->willReturn($rows);

        $vacancies = $this->repository->findAll();

        $this->assertCount(2, $vacancies);
        $this->assertEquals(1, $vacancies[0]->getId());
        $this->assertEquals(2, $vacancies[1]->getId());
    }

    public function testUpdateReturnsTrue(): void
    {
        $this->pdo->method('prepare')->willReturn($this->stmt);
        $this->stmt->method('execute')->willReturn(true);

        $result = $this->repository->update(1, ['status' => 'no_match']);

        $this->assertTrue($result);
    }

    public function testUpdateReturnsFalseForEmptyData(): void
    {
        $result = $this->repository->update(1, []);

        $this->assertFalse($result);
    }

    public function testUpdateCommentReturnsTrue(): void
    {
        $this->pdo->method('prepare')->willReturn($this->stmt);
        $this->stmt->method('execute')->willReturn(true);

        $result = $this->repository->updateComment(1, 'New comment');

        $this->assertTrue($result);
    }

    public function testDeleteReturnsTrue(): void
    {
        $this->pdo->method('prepare')->willReturn($this->stmt);
        $this->stmt->method('execute')->willReturn(true);

        $result = $this->repository->delete(1);

        $this->assertTrue($result);
    }

    public function testGetStatisticsReturnsArray(): void
    {
        $stats = [
            'total' => 100,
            'match_count' => 60,
            'no_match_count' => 35,
            'error_count' => 5,
        ];

        $this->pdo->method('query')->willReturn($this->stmt);
        $this->stmt->method('fetch')->willReturn($stats);

        $result = $this->repository->getStatistics();

        $this->assertEquals(100, $result['total']);
        $this->assertEquals(60, $result['match_count']);
        $this->assertEquals(35, $result['no_match_count']);
        $this->assertEquals(5, $result['error_count']);
    }

    public function testCountReturnsInteger(): void
    {
        $this->pdo->method('prepare')->willReturn($this->stmt);
        $this->stmt->method('execute')->willReturn(true);
        $this->stmt->method('fetchColumn')->willReturn('25');

        $count = $this->repository->count();

        $this->assertEquals(25, $count);
    }

    public function testFindAllWithFilters(): void
    {
        $this->pdo->method('prepare')->willReturn($this->stmt);
        $this->stmt->method('execute')->willReturn(true);
        $this->stmt->method('fetchAll')->willReturn([]);

        $filters = [
            'status' => 'match',
            'date_from' => '2025-01-01',
            'search' => 'example',
            'limit' => 10,
            'offset' => 5,
        ];

        $vacancies = $this->repository->findAll($filters);

        $this->assertIsArray($vacancies);
    }
}
