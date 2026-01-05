<?php

declare(strict_types=1);

namespace Tests\Services;

use App\Services\OpenAIService;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class OpenAIServiceTest extends TestCase
{
    private array $config;

    protected function setUp(): void
    {
        $this->config = [
            'api_key' => 'test-api-key',
            'model' => 'gpt-4o',
            'temperature' => 0.7,
            'max_tokens' => 1000,
            'timeout' => 30,
            'system_prompt' => 'You are a job matching assistant.',
        ];
    }

    public function testBuildPromptReturnsCorrectStructure(): void
    {
        $service = new OpenAIService($this->config);

        $messages = $service->buildPrompt('Test job description');

        $this->assertCount(2, $messages);
        $this->assertEquals('system', $messages[0]['role']);
        $this->assertEquals('You are a job matching assistant.', $messages[0]['content']);
        $this->assertEquals('user', $messages[1]['role']);
        $this->assertEquals('Test job description', $messages[1]['content']);
    }

    public function testSendRequestReturnsContent(): void
    {
        $mockResponse = [
            'choices' => [
                [
                    'message' => [
                        'content' => '{"match": true, "cover_letter": "Test letter"}',
                    ],
                ],
            ],
            'usage' => [
                'prompt_tokens' => 100,
                'completion_tokens' => 50,
            ],
        ];

        $mock = new MockHandler([
            new Response(200, [], json_encode($mockResponse)),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $service = new OpenAIService($this->config, $client);
        $result = $service->sendRequest('Test job description');

        $this->assertEquals('{"match": true, "cover_letter": "Test letter"}', $result);
    }

    public function testSendRequestThrowsOnInvalidResponse(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['invalid' => 'response'])),
        ]);

        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);

        $service = new OpenAIService($this->config, $client);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid API response structure');

        $service->sendRequest('Test job description');
    }

    public function testValidateResponseReturnsTrueForValidMatch(): void
    {
        $service = new OpenAIService($this->config);

        $response = '{"match": true, "cover_letter": "Test letter"}';
        $this->assertTrue($service->validateResponse($response));
    }

    public function testValidateResponseReturnsTrueForValidNoMatch(): void
    {
        $service = new OpenAIService($this->config);

        $response = '{"match": false, "reason": "Required Java"}';
        $this->assertTrue($service->validateResponse($response));
    }

    public function testValidateResponseReturnsFalseForInvalidJson(): void
    {
        $service = new OpenAIService($this->config);

        $this->assertFalse($service->validateResponse('invalid json'));
    }

    public function testValidateResponseReturnsFalseForMissingMatch(): void
    {
        $service = new OpenAIService($this->config);

        $response = '{"cover_letter": "Test"}';
        $this->assertFalse($service->validateResponse($response));
    }

    public function testValidateResponseReturnsFalseForMatchWithoutCoverLetter(): void
    {
        $service = new OpenAIService($this->config);

        $response = '{"match": true}';
        $this->assertFalse($service->validateResponse($response));
    }

    public function testValidateResponseReturnsFalseForNoMatchWithoutReason(): void
    {
        $service = new OpenAIService($this->config);

        $response = '{"match": false}';
        $this->assertFalse($service->validateResponse($response));
    }
}
