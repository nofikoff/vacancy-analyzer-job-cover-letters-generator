<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\JobVacancy;
use App\Repositories\JobRepository;
use Psr\Log\LoggerInterface;
use RuntimeException;

class JobAnalyzer
{
    private OpenAIService $openAIService;
    private JobRepository $repository;
    private ?LoggerInterface $logger;

    public function __construct(
        OpenAIService $openAIService,
        JobRepository $repository,
        ?LoggerInterface $logger = null
    ) {
        $this->openAIService = $openAIService;
        $this->repository = $repository;
        $this->logger = $logger;
    }

    public function analyze(string $url, string $description): array
    {
        $this->log('info', 'Starting job analysis', ['url' => $url]);

        $duplicate = $this->checkDuplicate($url);
        if ($duplicate !== null) {
            return [
                'success' => false,
                'duplicate' => true,
                'data' => $duplicate,
                'message' => sprintf(
                    'This vacancy was already analyzed on %s. Status: %s.',
                    $duplicate->getCreatedAt()?->format('Y-m-d H:i'),
                    $duplicate->getStatus()
                ),
            ];
        }

        $startTime = microtime(true);

        try {
            $response = $this->callOpenAI($description);
            $parsed = $this->parseResponse($response);
            $status = $this->determineStatus($parsed);

            $processingTime = round(microtime(true) - $startTime, 2);

            $aiResponseData = array_merge($parsed, [
                'raw_response' => $response,
                'processing_time' => $processingTime,
            ]);

            $id = $this->repository->create([
                'source_url' => $url,
                'job_description' => $description,
                'status' => $status,
                'ai_response' => $aiResponseData,
            ]);

            $vacancy = $this->repository->findById($id);

            $this->log('info', 'Job analysis completed', [
                'id' => $id,
                'status' => $status,
                'processing_time' => $processingTime,
            ]);

            return [
                'success' => true,
                'duplicate' => false,
                'data' => $vacancy,
            ];
        } catch (RuntimeException $e) {
            $this->log('error', 'Job analysis failed', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);

            $processingTime = round(microtime(true) - $startTime, 2);

            $id = $this->repository->create([
                'source_url' => $url,
                'job_description' => $description,
                'status' => 'error',
                'ai_response' => [
                    'error' => $e->getMessage(),
                    'processing_time' => $processingTime,
                ],
            ]);

            $vacancy = $this->repository->findById($id);

            return [
                'success' => false,
                'duplicate' => false,
                'data' => $vacancy,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function checkDuplicate(string $url): ?JobVacancy
    {
        return $this->repository->findByUrl($url);
    }

    public function callOpenAI(string $jobText): string
    {
        return $this->openAIService->sendRequest($jobText);
    }

    public function parseResponse(string $response): array
    {
        $response = trim($response);

        if (preg_match('/```json\s*(.*?)\s*```/s', $response, $matches)) {
            $response = $matches[1];
        } elseif (preg_match('/```\s*(.*?)\s*```/s', $response, $matches)) {
            $response = $matches[1];
        }

        $response = trim($response);

        $data = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Failed to parse AI response as JSON: ' . json_last_error_msg());
        }

        if (!isset($data['match'])) {
            throw new RuntimeException('AI response missing required "match" field');
        }

        return [
            'match' => (bool)$data['match'],
            'company' => $data['company'] ?? null,
            'position' => $data['position'] ?? null,
            'stack' => $data['stack'] ?? null,
            'cover_letter' => $data['cover_letter'] ?? null,
            'reason' => $data['reason'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
    }

    public function determineStatus(array $parsed): string
    {
        if (!isset($parsed['match'])) {
            return 'error';
        }

        return $parsed['match'] ? 'match' : 'no_match';
    }

    private function log(string $level, string $message, array $context = []): void
    {
        if ($this->logger) {
            $this->logger->log($level, $message, $context);
        }
    }
}
