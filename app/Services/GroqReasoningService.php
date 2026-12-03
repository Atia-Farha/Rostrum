<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Debate;
use App\Models\Round;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GroqReasoningService
{
    private string $apiKey;

    /** @var list<string> */
    private array $models;

    private string $baseUrl;

    private ?string $lastModel = null;

    public function __construct(
        private DebateStage $stage,
    ) {
        $this->apiKey = trim((string) config('services.groq.key'));
        $this->baseUrl = rtrim((string) config('services.groq.base_url'), '/');
        $this->models = array_values(array_filter(
            config('services.groq.reasoning.models', []),
            fn (mixed $model): bool => is_string($model) && trim($model) !== '',
        ));

        if ($this->apiKey === '') {
            throw new \RuntimeException('Groq AI reasoning is not configured. Set GROQ_API_KEY.');
        }

        if (count($this->models) !== 3 || count(array_unique($this->models)) !== 3) {
            throw new \RuntimeException(
                'Groq AI reasoning requires three distinct model identifiers: '
                .'GROQ_REASONING_MODEL and both fallback model variables.'
            );
        }
    }

    // -------------------------------------------------------------------------
    // A. Motion Generation
    // -------------------------------------------------------------------------

    /**
     * Generate a debatable motion using Groq reasoning.
     */
    public function generateMotion(string $language, ?string $category = null): string
    {
        $categoryPhrase = $category
            ? "in the style of '{$category}'"
            : 'on any contemporary topic';

        $phraseFormat = $language === 'bn'
            ? "Phrase it appropriately for a Bangla debate (e.g. 'এই সভা মনে করে যে...' or 'এই সভা...')."
            : "Phrase it as 'This House believes...'.";

        $langTarget = $language === 'bn'
            ? 'Bangla'
            : 'English';

        $prompt = "Generate one debatable, balanced motion {$categoryPhrase} for a university debate. "
            ."{$phraseFormat} "
            ."Respond in {$langTarget}. "
            .'Output only the motion, no preamble, no explanation.';

        return $this->generateText($prompt);
    }

    // -------------------------------------------------------------------------
    // B. Debate Turn (Opponent Response)
    // -------------------------------------------------------------------------

    /**
     * Generate the AI opponent's debate turn response.
     *
     * The prompt is built from the stage brief (see DebateStage), which
     * knows not just which phase this is but which slot within it the
     * AI holds, which speech it is answering, and what the AI's own
     * side has already established. That is what makes the speech read
     * as a debater's turn in a round rather than as a reply to the
     * last message received.
     */
    public function generateDebateTurn(
        Debate $debate,
        Round $round,
        string $userTranscript,
    ): string {
        $debate->load(['motion', 'persona']);

        $stage = $this->stage->brief($debate, $round, 'ai', $debate->aiSide());
        $aiSide = $debate->aiSide();
        $lang = $this->languageName($debate->language);
        $motion = $debate->motion->textFor($debate->language);
        $transcript = $debate->buildTranscript();

        $systemPrompt = $this->buildDebateSystemPrompt($debate);

        $userMessage = $this->buildDebateUserMessage(
            $stage,
            $motion,
            $transcript,
            $userTranscript,
            $lang,
        );

        return $this->generateTextWithSystem($systemPrompt, $userMessage);
    }

    /**
     * The system prompt for a debate turn.
     *
     * Four layers, in the order they matter:
     *
     *   1. The persona — who is speaking.
     *   2. The debate register — how a speech is delivered at a podium.
     *      Without this the model writes an essay, and the TTS voice
     *      then reads an essay aloud.
     *   3. The language — the instructions are in English even when the
     *      speech is not, and without saying so the model translates the
     *      instructions mid-sentence and the translation lands in the
     *      speech.
     *   4. The difficulty tier — how strong the speaker is.
     *
     * The persona comes first so the register is applied inside the
     * character's voice rather than flattening it.
     */
    private function buildDebateSystemPrompt(Debate $debate): string
    {
        $personaPrompt = $debate->persona->system_prompt;
        $difficultyPrompt = config('debate.difficulty_prompts', [])[$debate->difficulty] ?? '';
        $style = config('debate.debate_style', []);

        $layers = array_filter([
            $personaPrompt,
            $style['register'] ?? '',
            implode("\n", array_map(
                fn (string $rule) => '- '.$rule,
                $style['rules'] ?? []
            )),
            $this->languageDirective($debate),
            $difficultyPrompt,
        ]);

        return implode("\n\n", $layers);
    }

    /**
     * The language the speech is written in.
     *
     * The instructions are always in English, but the speech is not
     * always in English. A model told to write a Bangla speech by
     * English instructions will, when it needs a label mid-sentence,
     * translate it — and the translation ends up spoken aloud as
     * something like "the esteemed Prime Minister". Saying plainly
     * that the instructions are English and only the speech is not
     * stops the instruction text leaking into the speech.
     */
    private function languageDirective(Debate $debate): string
    {
        if (($debate->language ?: 'en') === 'bn') {
            return 'These instructions are written in English, but the speech itself must be written in Bangla. '
                .'Keep the instruction text out of the speech: do not quote these instructions, do not translate a label '
                .'from English inside a Bangla sentence, and do not address anyone by an English title. '
                .'Use the Bangla side names exactly as they are given to you.';
        }

        return 'These instructions are written in English, and the speech must be written in English. '
            .'Keep the instruction text out of the speech.';
    }

    /**
     * The user message for a debate turn.
     *
     * @param  array<string, mixed>  $stage
     */
    private function buildDebateUserMessage(
        array $stage,
        string $motion,
        string $transcript,
        string $userTranscript,
        string $lang,
    ): string {
        $sections = [];

        $sections[] = "MOTION: \"{$motion}\"";
        $sections[] = "YOU ARE: {$stage['side_role']}, arguing the {$stage['side']} side."
            ." The opponent is {$stage['opponent_first']}, arguing the {$stage['opponent']} side.";

        // The roles are for the model's own bookkeeping. The speech itself
        // refers to the SIDES, not to the offices — and the model has to be
        // told so, because it has just been handed two team names and a
        // transcript labelled with them, and left alone it opens by
        // addressing the other side by name. That is not how a speech at a
        // podium works, and in Bangla it comes out as a formal address
        // in the first line.
        $sections[] = 'IN YOUR SPEECH, REFER TO THE SIDES, NOT TO THE SPEAKERS: '
            ."call your own side \"{$stage['side_self']}\" and the other side \"{$stage['opponent_in_speech']}\". "
            .'Do not name either speaker, and do not address anyone directly. '
            ."A speech answers the other side's ARGUMENT — \"their claim\", \"their evidence\" — "
            ."not \"the last speaker said\" or \"my opponent's point\".";

        // Where this speech sits in the round.
        $position = "THIS SPEECH: your {$stage['role']} — the {$stage['slot']} speech of the "
            ."{$stage['phase']} phase, which is {$stage['phase_purpose']}.";

        $sections[] = $position;

        // What this speaker gets to decide. The format gives the last
        // word to one speaker only, and the model has to be told which
        // one it is — in the same breath as the phase, before it starts
        // reasoning about what the phase is for.
        if (! empty($stage['authority']['note'])) {
            $sections[] = 'YOUR AUTHORITY IN THIS SPEECH: '.$stage['authority']['note'];
        }

        // What this speech has to do. This is the phase-aware,
        // slot-aware instruction — the thing that makes a reply a reply
        // rather than a second opening.
        $job = "YOUR JOB IN THIS SPEECH:\n".$stage['job'];

        $constraints = $stage['constraints'];
        if ($constraints !== []) {
            $job .= "\n\nRULES FOR THIS SPEECH:\n"
                .implode("\n", array_map(fn (string $c) => '- '.$c, $constraints));
        }

        $sections[] = $job;

        // The speech being answered. Without this the model has to guess
        // what it is responding to, and it guesses the last thing in
        // the transcript rather than the speech its slot is for.
        if (! empty($stage['answering'])) {
            $sections[] = "YOU ARE ANSWERING {$stage['answering_label']}.\n"
                ."Here it is, verbatim:\n\"{$stage['answering']}\"";
        }

        // The speaker's own position.
        if (! empty($stage['own_last'])) {
            $sections[] = "YOUR OWN LAST SPEECH ({$stage['own_last_label']}):\n"
                ."\"{$stage['own_last']}\"";
        }

        if (! empty($stage['own_summary'])) {
            $sections[] = $stage['own_summary'];
        }

        // The full round so far.
        if (trim($transcript) !== '') {
            $sections[] = "THE ROUND SO FAR:\n".$transcript;
        }

        // The speech that prompted this one.
        if (trim($userTranscript) !== '') {
            $sections[] = "THE SPEECH YOU HAVE JUST HEARD:\n\"{$userTranscript}\"";
        }

        // Where the round has got to, and what is left of it.
        $arc = $this->phaseArc($stage);
        if ($arc !== '') {
            $sections[] = $arc;
        }

        $closingNote = ($stage['phase'] ?? '') === 'closing'
            ? ' Do NOT repeat or paraphrase your earlier Rebuttal speech, and do NOT open with "First... Second..." ("প্রথমত... দ্বিতীয়ত...") — step back and weigh the core clash of the round.'
            : '';

        $sections[] = "DELIVER YOUR SPEECH NOW. {$stage['word_count']} words, in {$lang}. "
            .'Speak it — no headings, no bullet points, no markdown, no stage directions. '
            .'Output only the speech itself, nothing before or after it.'.$closingNote;

        return implode("\n\n", $sections);
    }

    /**
     * Where the round has got to and what is left of it.
     *
     * This is what keeps a closing speech from introducing new
     * arguments and a reply from rebuilding the case — the model can
     * see that the opening is behind it and the weighing is coming.
     *
     * @param  array<string, mixed>  $stage
     */
    private function phaseArc(array $stage): string
    {
        $done = $stage['phases_done'] ?? [];
        $left = $stage['phases_left'] ?? [];

        if ($done === [] && $left === []) {
            return '';
        }

        $arc = [];

        if ($done !== []) {
            $arc[] = 'Phases already argued: '.implode(', ', $done).'.';
        }

        if ($left !== []) {
            $arc[] = 'Phases still to come after this speech: '.implode(', ', $left)
                .'. Do not spend material that belongs to a later phase — '
                .'in particular, do not introduce new arguments if the closing is still to come.';
        }

        return "WHERE THE ROUND STANDS:\n".implode("\n", $arc);
    }

    // -------------------------------------------------------------------------
    // C. Argument Rewrite (Before/After Coaching)
    // -------------------------------------------------------------------------

    /**
     * Rewrite a user's argument to be stronger, returning the rewritten text
     * and 2-3 explanation bullets describing what changed.
     *
     * @return array{rewritten_text: string, explanation_bullets: string[]}
     */
    public function rewriteArgument(string $transcript, Debate $debate, ?Round $round = null): array
    {
        $debate->load('motion');
        $motionText = $debate->motion->textFor($debate->language);
        $lang = $this->languageName($debate->language);

        // The speech being rewritten is the USER's, so the slot that
        // matters is the one the user held in that round. A rewrite that
        // knows only the phase will strengthen an opening speech the way
        // you strengthen a rebuttal, and vice versa.
        $stageInstruction = $this->rewriteStageInstruction($debate, $round);

        $systemPrompt = <<<PROMPT
You are a debate coach rewriting one speech from a student practicing on the motion: "{$motionText}".
They are arguing the {$debate->user_side} side.

{$stageInstruction}

Rewrite it to be a meaningfully stronger version of the *same* speech — aligned with this specific debate stage, retaining the student's core position while elevating its quality.
Do not change what side they're arguing, and do not change what the speech is for. A reply stays a reply; an opening stays an opening.
Write it as a natural spoken podium speech (roughly 140-210 words for an opening, 100-160 for a rebuttal or closing): signposted, persuasive, in full spoken sentences, with no headings, bullet points, markdown, or repetitive textbook labels like "The claim is... The mechanism is... The impact is...".
Respond in {$lang}.

Return JSON with:
- "rewritten_text": string
- "explanation_bullets": array of 2-3 short phrases naming what changed (e.g. "strengthened opening framework", "sharpened clash weighing").
PROMPT;

        $schema = [
            'type' => 'object',
            'properties' => [
                'rewritten_text' => [
                    'type' => 'string',
                    'description' => 'The improved speech, written as it would be spoken at the podium.',
                ],
                'explanation_bullets' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                    'description' => '2 to 3 short phrases naming what changed in the rewrite.',
                ],
            ],
            'required' => ['rewritten_text', 'explanation_bullets'],
            'additionalProperties' => false,
        ];

        $data = $this->generateStructuredJson(
            systemPrompt: $systemPrompt,
            userMessage: "Original argument:\n{$transcript}",
            schema: $schema,
            schemaName: 'argument_rewrite',
            temperature: 0.6,
        );

        $rewrittenText = is_string($data['rewritten_text'] ?? null) ? trim($data['rewritten_text']) : '';
        if ($rewrittenText === '') {
            throw new \RuntimeException('Could not generate a valid argument rewrite. Please try again.');
        }

        return [
            'rewritten_text' => $rewrittenText,
            'explanation_bullets' => array_values(array_filter(
                is_array($data['explanation_bullets'] ?? null) ? $data['explanation_bullets'] : [],
                fn (mixed $bullet): bool => is_string($bullet) && trim($bullet) !== '',
            )),
        ];
    }

    /**
     * What a speech in this stage is for, for the rewrite prompt.
     *
     * It reuses the same stage profiles the debate turn uses, so the
     * coaching and the opponent are working from one description of
     * what each speech is meant to do. A rewrite that told the student
     * to build an opening case while the opponent was answering their
     * opening would teach them the wrong thing.
     */
    private function rewriteStageInstruction(Debate $debate, ?Round $round): string
    {
        $phase = $round?->phase ?? 'opening';

        if ($phase === 'sparring' || $round === null) {
            return 'This is a sparring exchange. Sharpen the structure, the evidence and the logic of the point being made, and make it land harder on the opponent. Keep it the same move and the same point.';
        }

        $slot = $this->stage->slotOf($debate, $round, 'user');
        $key = "{$phase}.{$slot}";

        $profile = config('debate.stage_profiles', [])[$key] ?? null;

        if (! $profile) {
            return 'Focus the rewrite on sharper structure, better evidence or examples, and clearer logic.';
        }

        $instruction = "This is the student's {$profile['role']} — the {$slot} speech of the {$phase} phase. "
            ."A {$profile['role']} should: {$profile['job']} "
            .'Focus the rewrite on making this speech do its job more effectively.';

        $constraints = $profile['constraints'] ?? [];
        if ($constraints !== []) {
            $instruction .= "\nWhat this speech must respect:\n"
                .implode("\n", array_map(fn (string $c) => '- '.$c, $constraints));
        }

        return $instruction;
    }

    // -------------------------------------------------------------------------
    // D. Adjudication
    // -------------------------------------------------------------------------

    /**
     * Score a completed debate round and return structured adjudication data.
     *
     * @return array{matter_score: int, manner_score: int, method_score: int, total_score: int, fallacies: array, feedback_bullets: array, verdict: string}
     */
    public function adjudicate(Debate $debate): array
    {
        $debate->load(['motion', 'persona']);
        $motionText = $debate->motion->textFor($debate->language);
        $lang = match ($debate->language) {
            'bn' => 'Bangla',
            default => 'English',
        };
        $fullTranscript = $debate->buildTranscript();

        // The rubric is written out from the shared config rather than
        // typed into the prompt. The report prints the same rubric back
        // to the reader, and a report that describes a rubric the judge
        // never scored against would be a document that misrepresents its
        // own method.
        $rubricText = $this->rubricPromptText();

        $systemPrompt = <<<PROMPT
You are an experienced debate adjudicator scoring the user speaker on the motion: "{$motionText}".
The user argued the {$debate->user_side} side.

Scoring rubric:
{$rubricText}

Also identify any logical fallacies used by the user speaker (e.g. strawman, ad hominem, false dichotomy, slippery slope, appeal to emotion), citing the phase.

Give 3-5 concise, actionable feedback bullets. Ground every bullet in the user's ACTUAL words: quote the exact phrase or sentence from the transcript you are commenting on, then explain what to change. A bullet should look like: 'You said "X" — better to Y because Z.'

Name the phase each bullet refers to, so the reader knows where in the round to look. Write it as a capitalised phase name in the bullet text, for example "In the Opening, ..." or "Your Closing ...".

End the feedback with a final bullet that is a short practice plan: one specific, doable drill the user can run today (e.g. a 2-minute timed speaking drill on a specific weakness, or a specific argument structure to practise). Begin that final bullet with the tag [DRILL].

Give a one-line verdict.

Respond in {$lang}.

Return JSON with:
- "matter_score": integer
- "manner_score": integer
- "method_score": integer
- "total_score": integer
- "fallacies": array of {"phase": string, "type": string, "explanation": string}
- "feedback_bullets": array of strings
- "verdict": string
PROMPT;

        $schema = [
            'type' => 'object',
            'properties' => [
                'matter_score' => [
                    'type' => 'integer',
                    'description' => 'Score for Matter.',
                ],
                'manner_score' => [
                    'type' => 'integer',
                    'description' => 'Score for Manner.',
                ],
                'method_score' => [
                    'type' => 'integer',
                    'description' => 'Score for Method.',
                ],
                'total_score' => [
                    'type' => 'integer',
                    'description' => 'Total score out of 100.',
                ],
                'fallacies' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'phase' => ['type' => 'string'],
                            'type' => ['type' => 'string'],
                            'explanation' => ['type' => 'string'],
                        ],
                        'required' => ['phase', 'type', 'explanation'],
                        'additionalProperties' => false,
                    ],
                ],
                'feedback_bullets' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                ],
                'verdict' => [
                    'type' => 'string',
                ],
            ],
            'required' => [
                'matter_score',
                'manner_score',
                'method_score',
                'total_score',
                'fallacies',
                'feedback_bullets',
                'verdict',
            ],
            'additionalProperties' => false,
        ];

        $data = $this->generateStructuredJson(
            systemPrompt: $systemPrompt,
            userMessage: "Full debate transcript:\n{$fullTranscript}",
            schema: $schema,
            schemaName: 'debate_adjudication',
            temperature: 0.4,
        );

        $criteria = config('debate.rubric.criteria', []);
        $matterMax = max(1, (int) ($criteria['matter']['weight'] ?? 40));
        $mannerMax = max(1, (int) ($criteria['manner']['weight'] ?? 40));
        $methodMax = max(1, (int) ($criteria['method']['weight'] ?? 20));

        $matter = max(0, min($matterMax, (int) ($data['matter_score'] ?? 0)));
        $manner = max(0, min($mannerMax, (int) ($data['manner_score'] ?? 0)));
        $method = max(0, min($methodMax, (int) ($data['method_score'] ?? 0)));

        $fallacies = array_values(array_filter(
            array_map(function (mixed $item): ?array {
                if (! is_array($item)) {
                    return null;
                }

                $phase = trim((string) ($item['phase'] ?? ''));
                $type = trim((string) ($item['type'] ?? ''));
                $explanation = trim((string) ($item['explanation'] ?? ''));

                if ($type === '' || $explanation === '') {
                    return null;
                }

                return [
                    'phase' => $phase,
                    'type' => $type,
                    'explanation' => $explanation,
                ];
            }, is_array($data['fallacies'] ?? null) ? $data['fallacies'] : []),
        ));

        return [
            'matter_score' => $matter,
            'manner_score' => $manner,
            'method_score' => $method,
            'total_score' => $matter + $manner + $method,
            'fallacies' => $fallacies,
            'feedback_bullets' => array_values(array_filter(
                is_array($data['feedback_bullets'] ?? null) ? $data['feedback_bullets'] : [],
                fn (mixed $bullet): bool => is_string($bullet) && trim($bullet) !== '',
            )),
            'verdict' => is_string($data['verdict'] ?? null) ? trim($data['verdict']) : '',
        ];
    }

    // -------------------------------------------------------------------------
    // Private Helpers
    // -------------------------------------------------------------------------

    /**
     * The rubric, written out as prompt lines.
     *
     * The criteria come from config('debate.rubric.criteria'), which is
     * the same source the report renders its scorecard from. Each line
     * carries the criterion's question — what the judge is looking at —
     * so the judge and the reader are working from one description.
     *
     * The bands go in too, for the same reason. If the judge is not told
     * where 27/40 on Matter stops being "Solid", the judge will invent
     * its own thresholds, and the report will then show a band the judge
     * did not apply. The judge and the report have to be working from
     * one rubric, or one of them is describing a round that did not
     * happen.
     */
    private function rubricPromptText(): string
    {
        $criteria = config('debate.rubric.criteria', []);
        $grades = config('debate.rubric.grades', []);

        $lines = [];

        foreach ($criteria as $key => $criterion) {
            $lines[] = sprintf(
                '- %s (/%d): %s.',
                $criterion['label'] ?? ucfirst((string) $key),
                (int) ($criterion['weight'] ?? 0),
                $criterion['question'] ?? ''
            );

            foreach (($criterion['bands'] ?? []) as $band) {
                $lines[] = sprintf(
                    '    · %d+ %s — %s',
                    (int) ($band['min'] ?? 0),
                    $band['label'] ?? '',
                    $band['note'] ?? ''
                );
            }
        }

        // The overall bands, highest first so the ladder reads the way
        // the report shows it.
        $overall = [];

        foreach (collect($grades)->sortByDesc('min') as $grade) {
            $overall[] = sprintf(
                '%d+ %s — %s',
                (int) ($grade['min'] ?? 0),
                $grade['label'] ?? '',
                $grade['summary'] ?? ''
            );
        }

        if ($overall !== []) {
            $lines[] = '';
            $lines[] = 'Overall band (out of 100):';
            $lines[] = implode("\n", array_map(fn (string $line) => '    · '.$line, $overall));
        }

        return implode("\n", $lines);
    }

    /**
     * The name of a language, as the model should be asked to write it.
     */
    private function languageName(string $language): string
    {
        return $language === 'bn' ? 'Bangla' : 'English';
    }

    private function generateText(string $prompt): string
    {
        return $this->generateWithSystem('', $prompt, 0.7);
    }

    private function generateTextWithSystem(string $systemPrompt, string $userMessage): string
    {
        return $this->generateWithSystem($systemPrompt, $userMessage, 0.85);
    }

    /**
     * Request structured JSON using native `response_format` (`json_schema`),
     * falling back to `json_object` mode if the provider rejects the schema
     * (HTTP 400) so models without strict schema support still return JSON.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    private function generateStructuredJson(
        string $systemPrompt,
        string $userMessage,
        array $schema,
        string $schemaName,
        float $temperature = 0.5,
    ): array {
        $jsonSchemaFormat = [
            'type' => 'json_schema',
            'json_schema' => [
                'name' => $schemaName,
                'strict' => true,
                'schema' => $schema,
            ],
        ];

        try {
            $raw = $this->generateWithSystem(
                $systemPrompt,
                $userMessage,
                $temperature,
                responseFormat: $jsonSchemaFormat,
            );
        } catch (\RuntimeException $exception) {
            if ($exception->getCode() !== 400) {
                throw $exception;
            }

            Log::warning('Groq model rejected json_schema response_format; falling back to json_object', [
                'schema' => $schemaName,
            ]);

            $raw = $this->generateWithSystem(
                $systemPrompt,
                $userMessage,
                $temperature,
                responseFormat: ['type' => 'json_object'],
            );
        }

        return $this->parseJson($raw);
    }

    /**
     * @param  array<string, mixed>|null  $responseFormat
     */
    public function generateWithSystem(
        string $systemPrompt,
        string $userMessage,
        float $temperature = 0.85,
        ?callable $onDelta = null,
        ?array $responseFormat = null,
    ): string {
        $timeout = max(1, (int) config('services.groq.reasoning.timeout', 60));

        foreach ($this->models as $position => $model) {
            $payload = [
                'model' => $model,
                'messages' => array_values(array_filter([
                    $systemPrompt !== '' ? ['role' => 'system', 'content' => $systemPrompt] : null,
                    ['role' => 'user', 'content' => $userMessage],
                ])),
                'temperature' => $temperature,
                'stream' => $onDelta !== null,
            ];

            if ($responseFormat !== null) {
                $payload['response_format'] = $responseFormat;
            }

            try {
                $response = Http::acceptJson()
                    ->withToken($this->apiKey)
                    ->timeout($timeout)
                    ->withOptions(['stream' => $onDelta !== null])
                    ->post("{$this->baseUrl}/chat/completions", $payload);
            } catch (ConnectionException $exception) {
                $this->logFallback($model, $position, 'network failure');

                continue;
            }

            if ($response->successful()) {
                $text = $onDelta === null
                    ? $this->extractText($response->json())
                    : $this->extractStreamedText($response, $onDelta);
                if ($text !== '') {
                    $this->lastModel = $model;

                    return $text;
                }

                $this->logFallback($model, $position, 'malformed response');

                continue;
            }

            if (! $this->shouldFallback($response)) {
                Log::warning('Groq reasoning request cannot use a model fallback', [
                    'model' => $model,
                    'status' => $response->status(),
                ]);

                throw new \RuntimeException($this->failureMessage($response), $response->status());
            }

            $this->logFallback($model, $position, 'HTTP '.$response->status(), $response);
        }

        throw new \RuntimeException('The AI reasoning service is temporarily unavailable. Please try again in a moment.');
    }

    public function lastModel(): ?string
    {
        return $this->lastModel;
    }

    private function extractText(array $response): string
    {
        $content = $response['choices'][0]['message']['content'] ?? null;

        return is_string($content) ? trim($content) : '';
    }

    private function extractStreamedText(Response $response, callable $onDelta): string
    {
        $text = '';
        $buffer = '';
        $stream = $response->toPsrResponse()->getBody();

        while (! $stream->eof()) {
            $buffer .= $stream->read(8192);

            while (($newline = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $newline));
                $buffer = substr($buffer, $newline + 1);
                $this->appendStreamDelta($line, $onDelta, $text);
            }
        }

        $this->appendStreamDelta(trim($buffer), $onDelta, $text);

        return trim($text);
    }

    private function appendStreamDelta(string $line, callable $onDelta, string &$text): void
    {
        if (! str_starts_with($line, 'data:')) {
            return;
        }

        $data = trim(substr($line, strlen('data:')));
        if ($data === '' || $data === '[DONE]') {
            return;
        }

        $payload = json_decode($data, true);
        $delta = $payload['choices'][0]['delta']['content'] ?? null;
        if (! is_string($delta) || $delta === '') {
            return;
        }

        $text .= $delta;
        $onDelta($delta);
    }

    private function shouldFallback(Response $response): bool
    {
        if (in_array($response->status(), [408, 498, 500, 502, 503, 504], true)) {
            return true;
        }

        if ($response->status() !== 429) {
            return false;
        }

        $details = strtolower($response->body().' '.$response->header('x-ratelimit-reset-requests'));

        return ! str_contains($details, 'organization')
            && ! str_contains($details, 'account-wide')
            && ! str_contains($details, 'per day')
            && ! str_contains($details, 'rpd')
            && ! str_contains($details, 'tpd');
    }

    private function logFallback(string $model, int $position, string $reason, ?Response $response = null): void
    {
        Log::warning('Groq reasoning model failed; trying the next configured model', [
            'model' => $model,
            'attempt' => $position + 1,
            'reason' => $reason,
            'status' => $response?->status(),
            'retry_after' => $response?->header('retry-after'),
        ]);
    }

    private function failureMessage(Response $response): string
    {
        if ($response->status() === 429) {
            return 'The AI reasoning service has reached its rate limit. Please try again later.';
        }

        if (in_array($response->status(), [401, 403], true)) {
            return 'The AI reasoning service is not configured correctly. Please contact support.';
        }

        return 'The AI reasoning request could not be completed. Please try again.';
    }

    /**
     * Parse a JSON string returned by a provider, stripping any markdown fences.
     */
    private function parseJson(string $raw): array
    {
        // Strip markdown code fences (```json ... ``` or ``` ... ```)
        $cleaned = preg_replace('/^```(?:json)?\s*/m', '', $raw);
        $cleaned = preg_replace('/\s*```$/m', '', $cleaned ?? $raw);
        $cleaned = trim($cleaned ?? $raw);

        $decoded = json_decode($cleaned, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            Log::warning('AI JSON parse failed');

            return [];
        }

        return $decoded;
    }

    /**
     * Strip the move tag off a sparring reply and name the move.
     *
     * In Sparring Mode the model opens its reply with a tag — [FOLLOW-UP],
     * [CONTRADICTION], [CHALLENGE] or [REBUTTAL] — which says which move it
     * has chosen. The tag is stripped before the speech is spoken, and the
     * move is stored on the turn so the reader can see what was done.
     *
     * The tag set is closed. The old parser matched any run of capitals in
     * square brackets, so a speech that opened with a bracketed aside had
     * that aside silently cut off the front of it. Only the four known
     * tags are recognised now; anything else stays in the speech where it
     * was written.
     *
     * @return array{0: ?string, 1: string} The move and the speech without it.
     */
    public function extractMoveType(string $text): array
    {
        $tags = config('debate.move_type_tags', []);

        if (preg_match('/^\s*\[([A-Z\-]+)\]/', $text, $matches)) {
            $tag = $matches[1];

            if (isset($tags[$tag])) {
                $remainder = trim(substr($text, strlen($matches[0])));

                return [$tags[$tag], $remainder];
            }
        }

        return [null, trim($text)];
    }
}
