<?php

namespace Tests\Unit;

use App\Enums\DebateMode;
use App\Enums\DebateSide;
use App\Enums\DebateStatus;
use App\Models\Debate;
use App\Models\Motion;
use App\Models\Persona;
use App\Models\Round;
use App\Models\Turn;
use App\Models\User;
use App\Services\GroqReasoningService;
use Database\Seeders\PersonaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GroqStructuredOutputTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.groq.key', 'test-groq-key');
        config()->set('services.groq.reasoning.models', [
            'primary-model',
            'first-fallback-model',
            'second-fallback-model',
        ]);
        $this->seed(PersonaSeeder::class);
    }

    public function test_rewrite_argument_uses_strict_json_schema_response_format(): void
    {
        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'rewritten_text' => 'First, banning single-use plastics cuts municipal waste immediately.',
                            'explanation_bullets' => [
                                'strengthened opening claim',
                                'added concrete mechanism',
                            ],
                        ]),
                    ],
                ]],
            ]),
        ]);

        [$debate, $round] = $this->makeDebateWithTurn();

        $result = resolve(GroqReasoningService::class)->rewriteArgument(
            'Plastics are bad for cities.',
            $debate,
            $round,
        );

        $this->assertSame('First, banning single-use plastics cuts municipal waste immediately.', $result['rewritten_text']);
        $this->assertSame(['strengthened opening claim', 'added concrete mechanism'], $result['explanation_bullets']);

        $payload = Http::recorded()[0][0]->data();
        $this->assertSame('json_schema', $payload['response_format']['type']);
        $this->assertSame('argument_rewrite', $payload['response_format']['json_schema']['name']);
        $this->assertTrue($payload['response_format']['json_schema']['strict']);
        $this->assertFalse($payload['response_format']['json_schema']['schema']['additionalProperties']);
        $this->assertSame(
            ['rewritten_text', 'explanation_bullets'],
            $payload['response_format']['json_schema']['schema']['required'],
        );
    }

    public function test_adjudicate_uses_strict_json_schema_response_format(): void
    {
        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'matter_score' => 31,
                            'manner_score' => 30,
                            'method_score' => 15,
                            'total_score' => 76,
                            'fallacies' => [
                                [
                                    'phase' => 'Rebuttal',
                                    'type' => 'Strawman',
                                    'explanation' => 'Mischaracterized the opposition funding model.',
                                ],
                            ],
                            'feedback_bullets' => [
                                'In the Opening, you said "Plastics are bad" — better to explain the landfill mechanism.',
                                '[DRILL] Run a 2-minute timed drill turning assertions into claim-mechanism-impact.',
                            ],
                            'verdict' => 'A solid government case held back by an under-developed rebuttal.',
                        ]),
                    ],
                ]],
            ]),
        ]);

        [$debate] = $this->makeDebateWithTurn();

        $result = resolve(GroqReasoningService::class)->adjudicate($debate);

        $this->assertSame(31, $result['matter_score']);
        $this->assertSame(30, $result['manner_score']);
        $this->assertSame(15, $result['method_score']);
        $this->assertSame(76, $result['total_score']);
        $this->assertCount(1, $result['fallacies']);
        $this->assertCount(2, $result['feedback_bullets']);
        $this->assertSame('A solid government case held back by an under-developed rebuttal.', $result['verdict']);

        $payload = Http::recorded()[0][0]->data();
        $this->assertSame('json_schema', $payload['response_format']['type']);
        $this->assertSame('debate_adjudication', $payload['response_format']['json_schema']['name']);
        $this->assertTrue($payload['response_format']['json_schema']['strict']);
        $this->assertFalse($payload['response_format']['json_schema']['schema']['additionalProperties']);
        $this->assertFalse(
            $payload['response_format']['json_schema']['schema']['properties']['fallacies']['items']['additionalProperties']
        );
    }

    public function test_structured_json_falls_back_to_json_object_when_model_rejects_json_schema(): void
    {
        Http::fake([
            '*' => Http::sequence()
                ->push(['error' => ['message' => 'json_schema is not supported for this model']], 400)
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'rewritten_text' => 'Refined speech via json_object fallback.',
                                'explanation_bullets' => ['sharpened framing'],
                            ]),
                        ],
                    ]],
                ]),
        ]);

        [$debate, $round] = $this->makeDebateWithTurn();

        $result = resolve(GroqReasoningService::class)->rewriteArgument(
            'Original speech.',
            $debate,
            $round,
        );

        $this->assertSame('Refined speech via json_object fallback.', $result['rewritten_text']);
        $this->assertSame(['sharpened framing'], $result['explanation_bullets']);

        Http::assertSentCount(2);
        $this->assertSame('json_schema', Http::recorded()[0][0]->data()['response_format']['type']);
        $this->assertSame(['type' => 'json_object'], Http::recorded()[1][0]->data()['response_format']);
    }

    public function test_structured_json_does_not_retry_with_json_object_on_rate_limit(): void
    {
        Http::fake([
            '*' => Http::response([
                'error' => ['message' => 'Organization rate limit exceeded for requests per day'],
            ], 429),
        ]);

        [$debate, $round] = $this->makeDebateWithTurn();

        $this->expectExceptionMessage('rate limit');

        try {
            resolve(GroqReasoningService::class)->rewriteArgument('Original speech.', $debate, $round);
        } finally {
            Http::assertSentCount(1);
        }
    }

    public function test_adjudicate_clamps_scores_to_rubric_weights_and_recomputes_total(): void
    {
        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'matter_score' => 55,
                            'manner_score' => -4,
                            'method_score' => 18,
                            'total_score' => 99,
                            'fallacies' => [
                                ['phase' => 'Opening', 'type' => '', 'explanation' => 'Invalid empty type'],
                                ['phase' => 'Rebuttal', 'type' => 'Strawman', 'explanation' => 'Misstated claim.'],
                            ],
                            'feedback_bullets' => ['Valid bullet', '   '],
                            'verdict' => '  Clear verdict.  ',
                        ]),
                    ],
                ]],
            ]),
        ]);

        [$debate] = $this->makeDebateWithTurn();

        $result = resolve(GroqReasoningService::class)->adjudicate($debate);

        $this->assertSame(40, $result['matter_score']);
        $this->assertSame(0, $result['manner_score']);
        $this->assertSame(18, $result['method_score']);
        $this->assertSame(58, $result['total_score']);
        $this->assertCount(1, $result['fallacies']);
        $this->assertSame(['Valid bullet'], $result['feedback_bullets']);
        $this->assertSame('Clear verdict.', $result['verdict']);
    }

    public function test_rewrite_argument_throws_when_rewritten_text_is_empty(): void
    {
        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'rewritten_text' => '   ',
                            'explanation_bullets' => ['nothing'],
                        ]),
                    ],
                ]],
            ]),
        ]);

        [$debate, $round] = $this->makeDebateWithTurn();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('valid argument rewrite');

        resolve(GroqReasoningService::class)->rewriteArgument('Original speech.', $debate, $round);
    }

    /**
     * @return array{0: Debate, 1: Round}
     */
    private function makeDebateWithTurn(): array
    {
        $user = User::factory()->create();
        $motion = Motion::create([
            'text_en' => 'This House would ban single-use plastics.',
            'category' => 'environment',
            'source' => 'manual',
        ]);
        $persona = Persona::firstOrFail();

        $debate = Debate::create([
            'user_id' => $user->id,
            'session_id' => 'test-'.uniqid(),
            'motion_id' => $motion->id,
            'persona_id' => $persona->id,
            'difficulty' => 'intermediate',
            'mode' => DebateMode::Tournament,
            'user_side' => DebateSide::Government->value,
            'language' => 'en',
            'status' => DebateStatus::InProgress,
        ]);

        $round = Round::create([
            'debate_id' => $debate->id,
            'phase' => 'opening',
            'phase_order' => 1,
        ]);

        Turn::create([
            'round_id' => $round->id,
            'speaker' => 'user',
            'transcript' => 'Plastics are bad for cities.',
            'duration_seconds' => 30,
        ]);

        return [$debate, $round];
    }
}
