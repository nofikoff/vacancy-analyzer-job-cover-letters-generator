<?php

declare(strict_types=1);

namespace Tests\Services;

use App\Models\JobVacancy;
use App\Repositories\JobRepository;
use App\Services\JobAnalyzer;
use App\Services\OpenAIService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class JobAnalyzerTest extends TestCase
{
    private OpenAIService&MockObject $openAIService;
    private JobRepository&MockObject $repository;
    private JobAnalyzer $analyzer;

    protected function setUp(): void
    {
        $this->openAIService = $this->createMock(OpenAIService::class);
        $this->repository = $this->createMock(JobRepository::class);
        $this->analyzer = new JobAnalyzer($this->openAIService, $this->repository);
    }

    public function testAnalyzeReturnsDuplicateWhenUrlExists(): void
    {
        $existingVacancy = JobVacancy::fromArray([
            'id' => 1,
            'source_url' => 'https://example.com/job',
            'job_description' => 'Test',
            'status' => 'match',
            'ai_response' => '{"match": true}',
            'created_at' => '2025-01-01 12:00:00',
            'updated_at' => '2025-01-01 12:00:00',
        ]);

        $this->repository->method('findByUrl')
            ->with('https://example.com/job')
            ->willReturn($existingVacancy);

        $result = $this->analyzer->analyze('https://example.com/job', 'Test description');

        $this->assertFalse($result['success']);
        $this->assertTrue($result['duplicate']);
        $this->assertStringContainsString('already analyzed', $result['message']);
    }

    public function testAnalyzeCreatesMatchVacancy(): void
    {
        $this->repository->method('findByUrl')->willReturn(null);
        $this->repository->method('create')->willReturn(1);
        $this->repository->method('findById')->willReturn(
            JobVacancy::fromArray([
                'id' => 1,
                'source_url' => 'https://example.com/job',
                'job_description' => 'Test description',
                'status' => 'match',
                'ai_response' => '{"match": true, "cover_letter": "Test letter"}',
                'created_at' => '2025-01-01 12:00:00',
                'updated_at' => '2025-01-01 12:00:00',
            ])
        );

        $this->openAIService->method('sendRequest')->willReturn(
            '{"match": true, "cover_letter": "Test letter", "notes": "Good fit"}'
        );

        $result = $this->analyzer->analyze('https://example.com/job', 'Test description');

        $this->assertTrue($result['success']);
        $this->assertFalse($result['duplicate']);
        $this->assertInstanceOf(JobVacancy::class, $result['data']);
    }

    public function testAnalyzeCreatesNoMatchVacancy(): void
    {
        $this->repository->method('findByUrl')->willReturn(null);
        $this->repository->method('create')->willReturn(2);
        $this->repository->method('findById')->willReturn(
            JobVacancy::fromArray([
                'id' => 2,
                'source_url' => 'https://example.com/job2',
                'job_description' => 'Test description',
                'status' => 'no_match',
                'ai_response' => '{"match": false, "reason": "Required Java"}',
                'created_at' => '2025-01-01 12:00:00',
                'updated_at' => '2025-01-01 12:00:00',
            ])
        );

        $this->openAIService->method('sendRequest')->willReturn(
            '{"match": false, "reason": "Required Java"}'
        );

        $result = $this->analyzer->analyze('https://example.com/job2', 'Test description');

        $this->assertTrue($result['success']);
        $this->assertFalse($result['duplicate']);
    }

    public function testParseResponseWithValidJson(): void
    {
        $response = '{"match": true, "cover_letter": "Test letter", "notes": "Notes"}';
        $parsed = $this->analyzer->parseResponse($response);

        $this->assertTrue($parsed['match']);
        $this->assertEquals('Test letter', $parsed['cover_letter']);
        $this->assertEquals('Notes', $parsed['notes']);
    }

    public function testParseResponseWithCompanyPositionStack(): void
    {
        $response = '{"match": true, "company": "Teramind", "position": "Full Stack Developer", "stack": "React, Node.js, TypeScript", "cover_letter": "Test letter", "notes": "Good fit"}';
        $parsed = $this->analyzer->parseResponse($response);

        $this->assertTrue($parsed['match']);
        $this->assertEquals('Teramind', $parsed['company']);
        $this->assertEquals('Full Stack Developer', $parsed['position']);
        $this->assertEquals('React, Node.js, TypeScript', $parsed['stack']);
        $this->assertEquals('Test letter', $parsed['cover_letter']);
    }

    public function testParseResponseWithJsonInCodeBlock(): void
    {
        $response = "```json\n{\"match\": false, \"reason\": \"Test reason\"}\n```";
        $parsed = $this->analyzer->parseResponse($response);

        $this->assertFalse($parsed['match']);
        $this->assertEquals('Test reason', $parsed['reason']);
    }

    public function testParseResponseThrowsOnInvalidJson(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to parse AI response');

        $this->analyzer->parseResponse('invalid json');
    }

    public function testParseResponseThrowsOnMissingMatch(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('missing required "match" field');

        $this->analyzer->parseResponse('{"cover_letter": "Test"}');
    }

    public function testDetermineStatusMatch(): void
    {
        $status = $this->analyzer->determineStatus(['match' => true]);
        $this->assertEquals('match', $status);
    }

    public function testDetermineStatusNoMatch(): void
    {
        $status = $this->analyzer->determineStatus(['match' => false]);
        $this->assertEquals('no_match', $status);
    }

    public function testDetermineStatusError(): void
    {
        $status = $this->analyzer->determineStatus([]);
        $this->assertEquals('error', $status);
    }

    public function testCheckDuplicateReturnsNullWhenNotFound(): void
    {
        $this->repository->method('findByUrl')->willReturn(null);

        $result = $this->analyzer->checkDuplicate('https://example.com/new-job');

        $this->assertNull($result);
    }

    public function testCheckDuplicateReturnsVacancyWhenFound(): void
    {
        $vacancy = JobVacancy::fromArray([
            'id' => 1,
            'source_url' => 'https://example.com/job',
            'job_description' => 'Test',
            'status' => 'match',
            'ai_response' => '{}',
            'created_at' => '2025-01-01 12:00:00',
            'updated_at' => '2025-01-01 12:00:00',
        ]);

        $this->repository->method('findByUrl')->willReturn($vacancy);

        $result = $this->analyzer->checkDuplicate('https://example.com/job');

        $this->assertInstanceOf(JobVacancy::class, $result);
        $this->assertEquals(1, $result->getId());
    }
}
