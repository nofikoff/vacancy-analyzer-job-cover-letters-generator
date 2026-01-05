<?php

declare(strict_types=1);

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Log\LoggerInterface;
use RuntimeException;

class OpenAIService
{
    private const API_URL = 'https://api.openai.com/v1/chat/completions';

    private Client $httpClient;
    private array $config;
    private ?LoggerInterface $logger;

    public function __construct(
        array $config,
        ?Client $httpClient = null,
        ?LoggerInterface $logger = null
    ) {
        $this->config = $config;
        $this->httpClient = $httpClient ?? new Client([
            'timeout' => $config['timeout'] ?? 30,
        ]);
        $this->logger = $logger;
    }

    public function sendRequest(string $prompt): string
    {
        $messages = $this->buildPrompt($prompt);

        $payload = [
            'model' => $this->config['model'] ?? 'gpt-4o',
            'messages' => $messages,
            'temperature' => $this->config['temperature'] ?? 0.7,
            'max_tokens' => $this->config['max_tokens'] ?? 1500,
        ];

        $this->log('info', 'Sending request to OpenAI', ['model' => $payload['model']]);

        try {
            $response = $this->httpClient->post(self::API_URL, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->config['api_key'],
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
            ]);

            $body = json_decode($response->getBody()->getContents(), true);

            if (!isset($body['choices'][0]['message']['content'])) {
                throw new RuntimeException('Invalid API response structure');
            }

            $content = $body['choices'][0]['message']['content'];

            $this->log('info', 'Received response from OpenAI', [
                'tokens' => $body['usage'] ?? null,
            ]);

            return $content;
        } catch (GuzzleException $e) {
            $this->log('error', 'OpenAI API request failed', [
                'error' => $e->getMessage(),
            ]);
            throw new RuntimeException('OpenAI API request failed: ' . $e->getMessage(), 0, $e);
        }
    }

    public function buildPrompt(string $jobDescription): array
    {
        return [
            [
                'role' => 'system',
                'content' => $this->config['system_prompt'] ?? '',
            ],
            [
                'role' => 'user',
                'content' => $jobDescription,
            ],
        ];
    }

    public function validateResponse(string $response): bool
    {
        $data = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return false;
        }

        if (!isset($data['match'])) {
            return false;
        }

        if ($data['match'] === true && empty($data['cover_letter'])) {
            return false;
        }

        if ($data['match'] === false && empty($data['reason'])) {
            return false;
        }

        return true;
    }

    private function log(string $level, string $message, array $context = []): void
    {
        if ($this->logger) {
            $this->logger->log($level, $message, $context);
        }
    }
}
