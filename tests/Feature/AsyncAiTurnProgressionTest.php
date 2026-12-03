<?php

namespace Tests\Feature;

use App\Enums\DebateMode;
use App\Enums\DebateSide;
use App\Enums\DebateStatus;
use App\Jobs\GenerateAiTurn;
use App\Jobs\SynthesizeTurnAudio;
use App\Models\Debate;
use App\Models\Motion;
use App\Models\Persona;
use App\Models\Round;
use App\Models\Turn;
use App\Models\User;
use App\Services\DebateRoundEngine;
use App\Services\GroqReasoningService;
use Database\Seeders\PersonaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AsyncAiTurnProgressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PersonaSeeder::class);
    }

    public function test_async_ai_turn_advances_phase_and_state_endpoint_reports_round_completion(): void
    {
        config()->set('services.groq.key', 'test-groq-key');
        config()->set('services.groq.reasoning.models', ['primary-model', 'fallback-1', 'fallback-2']);
        config()->set('services.gemini.key', '');

        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => ['content' => 'Opposition opening response.'],
                ]],
            ]),
        ]);

        Bus::fake([SynthesizeTurnAudio::class]);

        $user = User::factory()->create();
        [$debate, $opening] = $this->makeTournamentDebate($user);

        $userTurn = Turn::create([
            'round_id' => $opening->id,
            'speaker' => 'user',
            'transcript' => 'Hello, everyone.',
            'duration_seconds' => 5,
        ]);
        $userTurn->forceFill(['created_at' => now()->subSeconds(5)])->save();

        // Simulate the queued GenerateAiTurn worker finishing after submitTurn returned.
        $job = new GenerateAiTurn($debate, $opening, 'Hello, everyone.');
        $job->handle(resolve(GroqReasoningService::class), resolve(DebateRoundEngine::class));

        // Phase should have advanced to rebuttal automatically.
        $this->assertDatabaseHas('rounds', [
            'debate_id' => $debate->id,
            'phase' => 'rebuttal',
            'phase_order' => 2,
        ]);

        // While TTS is still pending (audio_path and audio_error both null), /state keeps ai_ready=false.
        $this->actingAs($user)
            ->getJson(route('debates.state', $debate->id).'?round_id='.$opening->id.'&after_turn_id='.$userTurn->id)
            ->assertOk()
            ->assertJson(['ai_ready' => false]);

        // Once SynthesizeTurnAudio completes (or records audio_error), /state returns ai_ready=true with both text and audio.
        $aiTurn = $opening->turns()->where('speaker', 'ai')->firstOrFail();
        $aiTurn->update([
            'audio_path' => 'audio/gemini_tts_test.wav',
            'audio_provider' => 'gemini',
        ]);

        // Polling /state with round_id and after_turn_id from submitTurn must find the AI turn and report the new phase.
        $stateResponse = $this->actingAs($user)
            ->getJson(route('debates.state', $debate->id).'?round_id='.$opening->id.'&after_turn_id='.$userTurn->id)
            ->assertOk();

        $stateResponse->assertJson([
            'ai_ready' => true,
            'round_complete' => true,
            'debate_complete' => false,
            'new_phase' => 'rebuttal',
            'next_speaker' => 'user',
            'ai_turn' => [
                'transcript' => 'Opposition opening response.',
                'audio_ready' => true,
            ],
        ]);

        // Reloading the debate page should render rebuttal with nextSpeaker = user, not trigger ai_first.
        $viewState = resolve(DebateRoundEngine::class)->buildViewState($debate->fresh());
        $this->assertSame('rebuttal', $viewState['currentPhase']);
        $this->assertSame('user', $viewState['nextSpeaker']);
    }

    public function test_sync_submit_turn_does_not_double_advance_phase(): void
    {
        Bus::fake();

        Bus::fake([SynthesizeTurnAudio::class]);

        $user = User::factory()->create();
        [$debate, $opening] = $this->makeTournamentDebate($user);

        // Simulate GenerateAiTurn having already run synchronously during dispatch.
        Turn::create([
            'round_id' => $opening->id,
            'speaker' => 'user',
            'transcript' => 'Government opening.',
        ]);
        Turn::create([
            'round_id' => $opening->id,
            'speaker' => 'ai',
            'transcript' => 'Opposition opening.',
        ]);

        $engine = resolve(DebateRoundEngine::class);
        $firstAdvance = $engine->advancePhaseIfComplete($debate, $opening);
        $secondAdvance = $engine->advancePhaseIfComplete($debate, $opening);

        $this->assertNotNull($firstAdvance);
        $this->assertSame('rebuttal', $firstAdvance->phase);
        $this->assertSame($firstAdvance->id, $secondAdvance?->id);
        $this->assertSame(2, $debate->rounds()->count());
    }

    public function test_sparring_mode_generates_ai_responses_across_multiple_turns_and_tracks_after_turn_id(): void
    {
        config()->set('services.groq.key', 'test-groq-key');
        config()->set('services.groq.reasoning.models', ['primary-model', 'fallback-1', 'fallback-2']);
        config()->set('services.gemini.key', '');

        Http::fake([
            '*' => Http::response([
                'choices' => [[
                    'message' => ['content' => '[REBUTTAL] Second AI sparring reply.'],
                ]],
            ]),
        ]);

        Bus::fake([SynthesizeTurnAudio::class]);

        $user = User::factory()->create();
        $motion = Motion::create([
            'text_en' => 'This House would adopt a 4-day workweek.',
            'category' => 'economics',
            'source' => 'manual',
        ]);

        $debate = Debate::create([
            'user_id' => $user->id,
            'session_id' => 'test-'.uniqid(),
            'motion_id' => $motion->id,
            'persona_id' => Persona::firstOrFail()->id,
            'difficulty' => 'intermediate',
            'mode' => DebateMode::Sparring,
            'user_side' => DebateSide::Government->value,
            'language' => 'en',
            'status' => DebateStatus::InProgress,
        ]);

        $sparring = resolve(DebateRoundEngine::class)->seedSparringRound($debate);

        // Exchange 1
        Turn::create([
            'round_id' => $sparring->id,
            'speaker' => 'user',
            'transcript' => 'First user point.',
        ]);
        Turn::create([
            'round_id' => $sparring->id,
            'speaker' => 'ai',
            'transcript' => 'First AI sparring reply.',
        ]);

        // Exchange 2: user speaks again in the same sparring round
        $secondUserTurn = Turn::create([
            'round_id' => $sparring->id,
            'speaker' => 'user',
            'transcript' => 'Second user point.',
        ]);

        // Before the second AI job runs, polling with after_turn_id must NOT return the old AI turn.
        $this->actingAs($user)
            ->getJson(route('debates.state', $debate->id).'?round_id='.$sparring->id.'&after_turn_id='.$secondUserTurn->id)
            ->assertOk()
            ->assertJson(['ai_ready' => false]);

        // Run GenerateAiTurn for exchange 2
        $job = new GenerateAiTurn($debate, $sparring, 'Second user point.');
        $job->handle(resolve(GroqReasoningService::class), resolve(DebateRoundEngine::class));

        // Simulate TTS completing (or falling back to text-only via audio_error).
        $secondAiTurn = $sparring->turns()->where('speaker', 'ai')->reorder('created_at', 'desc')->orderByDesc('id')->firstOrFail();
        $secondAiTurn->update(['audio_error' => 'Audio is unavailable right now. You can continue reading the response.']);

        // Now polling with after_turn_id returns the second AI turn.
        $this->actingAs($user)
            ->getJson(route('debates.state', $debate->id).'?round_id='.$sparring->id.'&after_turn_id='.$secondUserTurn->id)
            ->assertOk()
            ->assertJson([
                'ai_ready' => true,
                'ai_turn' => [
                    'transcript' => 'Second AI sparring reply.',
                ],
            ]);

        $this->assertSame(4, $sparring->turns()->count());
    }

    /**
     * @return array{0: Debate, 1: Round}
     */
    private function makeTournamentDebate(User $user): array
    {
        $motion = Motion::create([
            'text_en' => 'This House believes that universities should require digital literacy.',
            'category' => 'education',
            'source' => 'manual',
        ]);

        $debate = Debate::create([
            'user_id' => $user->id,
            'session_id' => 'test-'.uniqid(),
            'motion_id' => $motion->id,
            'persona_id' => Persona::firstOrFail()->id,
            'difficulty' => 'intermediate',
            'mode' => DebateMode::Tournament,
            'user_side' => DebateSide::Government->value,
            'language' => 'en',
            'status' => DebateStatus::InProgress,
        ]);

        $opening = Round::create([
            'debate_id' => $debate->id,
            'phase' => 'opening',
            'phase_order' => 1,
        ]);

        return [$debate, $opening];
    }
}
