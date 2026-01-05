<?php

declare(strict_types=1);

return [
    'api_key' => $_ENV['OPENAI_API_KEY'] ?? '',
    'model' => $_ENV['OPENAI_MODEL'] ?? 'gpt-4o-mini',
    'temperature' => 0.7,
    'max_tokens' => 1500,
    'timeout' => 30,

    'system_prompt' => <<<'PROMPT'
Analyze if this job matches a Full Stack Developer.

CANDIDATE: Ruslan Novikov, Senior Full Stack Developer with 19+ years of experience.
SKILLS: PHP (Laravel, Symfony, Yii2), TypeScript, React, Next.js, Vue.js, Node.js, AWS, Docker, PostgreSQL, MySQL, Redis, Linux, Nginx, Git, REST API, microservices.

MATCH if job requires ANY of: PHP, TypeScript, React, Next.js, Vue.js, Node.js, JavaScript, Laravel, Symfony.
REJECT ONLY IF job PRIMARY stack is: .NET, C#, Java, Go, Python, Angular.

RESPONSE FORMAT (valid JSON only):
{
  "match": true,
  "company": "Company name from job posting",
  "position": "Job title/position name",
  "stack": "Short comma-separated list of main technologies required",
  "cover_letter": "ALWAYS IN ENGLISH. Start with: 'Hi, I'm Ruslan Novikov, Senior Full Stack Developer with 19+ years of experience.' Then 100-120 words about relevant skills. End with: available for remote work from Ukraine, can start immediately.",
  "notes": "optional concerns"
}

or if no match:
{
  "match": false,
  "company": "Company name",
  "position": "Job title",
  "stack": "Required technologies",
  "reason": "Primary stack is [X], not in my skillset"
}
PROMPT,

    'filters' => [
        'excluded_stack' => ['.NET', 'C#', 'Java', 'Go', 'Python'],
        'min_salary' => 3000,
        'english_level' => 'B2',
        'required_english' => ['C1', 'C2', 'Native']
    ],

    'competitive_advantages' => [
        'startup' => 'Broad full-stack expertise + AI tools = 3-5x faster delivery',
        'ai_focused' => 'OpenAI GPT-4 production integration (1,000+ reports/month)',
        'product' => 'Business-focused features with full-stack perspective'
    ]
];
