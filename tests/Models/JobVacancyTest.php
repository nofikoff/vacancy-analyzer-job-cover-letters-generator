<?php

declare(strict_types=1);

namespace Tests\Models;

use App\Models\JobVacancy;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class JobVacancyTest extends TestCase
{
    public function testFromArrayCreatesValidModel(): void
    {
        $data = [
            'id' => 1,
            'source_url' => 'https://example.com/job/123',
            'job_description' => 'Test job description',
            'status' => 'match',
            'ai_response' => json_encode([
                'match' => true,
                'cover_letter' => 'Test cover letter',
                'notes' => 'Test notes',
            ]),
            'user_comment' => 'Test comment',
            'created_at' => '2025-01-01 12:00:00',
            'updated_at' => '2025-01-01 12:00:00',
        ];

        $vacancy = JobVacancy::fromArray($data);

        $this->assertEquals(1, $vacancy->getId());
        $this->assertEquals('https://example.com/job/123', $vacancy->getSourceUrl());
        $this->assertEquals('Test job description', $vacancy->getJobDescription());
        $this->assertEquals('match', $vacancy->getStatus());
        $this->assertTrue($vacancy->isMatch());
        $this->assertEquals('Test cover letter', $vacancy->getCoverLetter());
        $this->assertEquals('Test notes', $vacancy->getNotes());
        $this->assertEquals('Test comment', $vacancy->getUserComment());
        $this->assertInstanceOf(DateTimeImmutable::class, $vacancy->getCreatedAt());
    }

    public function testFromArrayWithArrayAiResponse(): void
    {
        $data = [
            'id' => 2,
            'source_url' => 'https://example.com/job/456',
            'job_description' => 'Another description',
            'status' => 'no_match',
            'ai_response' => [
                'match' => false,
                'reason' => 'Required Java',
            ],
            'user_comment' => null,
            'created_at' => '2025-01-02 12:00:00',
            'updated_at' => '2025-01-02 12:00:00',
        ];

        $vacancy = JobVacancy::fromArray($data);

        $this->assertEquals(2, $vacancy->getId());
        $this->assertFalse($vacancy->isMatch());
        $this->assertTrue($vacancy->isNoMatch());
        $this->assertEquals('Required Java', $vacancy->getReason());
        $this->assertNull($vacancy->getCoverLetter());
    }

    public function testToArrayReturnsCorrectStructure(): void
    {
        $vacancy = new JobVacancy(
            id: 1,
            sourceUrl: 'https://example.com/job',
            jobDescription: 'Description',
            status: 'match',
            aiResponse: ['match' => true, 'cover_letter' => 'Letter'],
            userComment: 'Comment',
            createdAt: new DateTimeImmutable('2025-01-01 12:00:00'),
            updatedAt: new DateTimeImmutable('2025-01-01 12:00:00')
        );

        $array = $vacancy->toArray();

        $this->assertArrayHasKey('id', $array);
        $this->assertArrayHasKey('source_url', $array);
        $this->assertArrayHasKey('job_description', $array);
        $this->assertArrayHasKey('status', $array);
        $this->assertArrayHasKey('ai_response', $array);
        $this->assertArrayHasKey('user_comment', $array);
        $this->assertArrayHasKey('created_at', $array);
        $this->assertArrayHasKey('updated_at', $array);
    }

    public function testJsonSerializeReturnsArray(): void
    {
        $vacancy = new JobVacancy(
            id: 1,
            sourceUrl: 'https://example.com/job',
            jobDescription: 'Description',
            status: 'match',
            aiResponse: ['match' => true]
        );

        $json = json_encode($vacancy);
        $decoded = json_decode($json, true);

        $this->assertEquals(1, $decoded['id']);
        $this->assertEquals('https://example.com/job', $decoded['source_url']);
    }

    public function testStatusHelperMethods(): void
    {
        $matchVacancy = new JobVacancy(status: 'match');
        $this->assertTrue($matchVacancy->isMatch());
        $this->assertFalse($matchVacancy->isNoMatch());
        $this->assertFalse($matchVacancy->isError());

        $noMatchVacancy = new JobVacancy(status: 'no_match');
        $this->assertFalse($noMatchVacancy->isMatch());
        $this->assertTrue($noMatchVacancy->isNoMatch());
        $this->assertFalse($noMatchVacancy->isError());

        $errorVacancy = new JobVacancy(status: 'error');
        $this->assertFalse($errorVacancy->isMatch());
        $this->assertFalse($errorVacancy->isNoMatch());
        $this->assertTrue($errorVacancy->isError());
    }

    public function testSetters(): void
    {
        $vacancy = new JobVacancy();

        $vacancy->setSourceUrl('https://new-url.com')
            ->setJobDescription('New description')
            ->setStatus('match')
            ->setAiResponse(['match' => true])
            ->setUserComment('New comment');

        $this->assertEquals('https://new-url.com', $vacancy->getSourceUrl());
        $this->assertEquals('New description', $vacancy->getJobDescription());
        $this->assertEquals('match', $vacancy->getStatus());
        $this->assertEquals(['match' => true], $vacancy->getAiResponse());
        $this->assertEquals('New comment', $vacancy->getUserComment());
    }
}
