# Rostrum

An AI debate training platform powered by **Groq** for reasoning (motion generation, debate turns, argument rewrites, adjudication) and speech-to-text (Whisper), **Gemini** for text-to-speech, **ElevenLabs Scribe** + browser **Web Speech API** as STT fallbacks, and **Microsoft Edge TTS** as TTS fallback.

## Table of Contents

- [Rostrum](#rostrum)
    - [Table of Contents](#table-of-contents)
    - [Live Demo](#live-demo)
        - [Demo Account](#demo-account)
    - [Presentation Video](#presentation-video)
    - [What It Does](#what-it-does)
    - [Problem \& Impact](#problem--impact)
        - [What Problem Does the Project Solve?](#what-problem-does-the-project-solve)
        - [Who Benefits?](#who-benefits)
        - [What is the Potential Impact?](#what-is-the-potential-impact)
    - [How to Use](#how-to-use)
    - [Features](#features)
        - [1. Core Debate Engine](#1-core-debate-engine)
        - [2. AI Opponent \& Prompt Architecture — Groq](#2-ai-opponent--prompt-architecture--groq)
        - [3. Argument Rewrite Assistant](#3-argument-rewrite-assistant)
        - [4. AI Personas \& Difficulty](#4-ai-personas--difficulty)
        - [5. Adjudication Report](#5-adjudication-report)
        - [6. One Rubric, Not Two](#6-one-rubric-not-two)
        - [7. Practice Analytics](#7-practice-analytics)
        - [8. History \& Session Management](#8-history--session-management)
        - [9. Language Parity (English / Bangla)](#9-language-parity-english--bangla)
        - [10. Arena Layout \& Accessibility](#10-arena-layout--accessibility)
    - [How We Used the APIs \& Fallback Chains](#how-we-used-the-apis--fallback-chains)
        - [Groq API](#groq-api)
        - [Gemini API (via Google AI Studio)](#gemini-api-via-google-ai-studio)
        - [ElevenLabs API \& Browser Fallback](#elevenlabs-api--browser-fallback)
        - [Microsoft Edge TTS Fallback](#microsoft-edge-tts-fallback)
        - [Resilience Guarantees](#resilience-guarantees)
    - [Architecture](#architecture)
        - [1. System Overview](#1-system-overview)
        - [2. Per-Turn Data Flow (Tournament Mode)](#2-per-turn-data-flow-tournament-mode)
        - [3. Service Prompt Modes](#3-service-prompt-modes)
        - [4. Fallback Chain](#4-fallback-chain)
        - [5. Database Schema (ER Diagram)](#5-database-schema-er-diagram)
        - [6. Debate Round State Machine](#6-debate-round-state-machine)
    - [Accounts \& Access Control](#accounts--access-control)
    - [Security Model](#security-model)
    - [Tech Stack](#tech-stack)
    - [Requirements](#requirements)
    - [Local Setup](#local-setup)
    - [Deployment](#deployment)
    - [Testing](#testing)
    - [Known Limitations](#known-limitations)
    - [Author](#author)
    - [Licence](#licence)

---

## Live Demo

**Live Site:** https://rostrum.onrender.com

### Demo Account

Sign in with the seeded account (`SeedAccountSeeder`) to see the product with a record already on it — a completed debate and its adjudication report (`TournamentModeSeeder`):

| Email              | Password       |
| ------------------ | -------------- |
| `demo@rostrum.app` | `rostrum-demo` |

The same panel is on the live sign-in screen under **"Try the demo account"**, with a button that fills both fields for you. That demo debate belongs to the demo account alone — no other account can read it, and every newly registered account opens on an empty history.

> **Note:** The demo is hosted on Render's free tier and may take a while to load on the first request due to cold starts. It also depends on external AI providers, which may be rate-limited or unavailable; run it locally with your own API keys for reliable evaluation.

---

## Presentation Video

[▶ Watch the Presentation Video (2m 25s)](https://github.com/user-attachments/assets/8ee5af17-8725-400a-b01a-e44e70c0bb68)

A narrated walkthrough covering the problem, intended users, AI fallback architecture, live bilingual setup, voice arena, mid-debate argument rewriting, 100-point adjudication report, and known limitations.

---

## What It Does

Rostrum is an on-demand debate sparring partner, coach, and judge — rolled into a single web app.

A user picks a debate motion (or generates one with Groq), selects a side, an AI persona, and a difficulty level, then debates **by speaking aloud** through a structured 3-phase round (**Opening → Rebuttal → Closing**) or an open-ended **Sparring** exchange. After the round, Groq produces a scored feedback sheet modeled on real Asian Parliamentary debate rubrics.

In mid-debate, the user can tap **"Improve argument"** on any of their own speeches. Groq rewrites it live — showing a slot-aware before/after that visually demonstrates the model improving human reasoning in real time, not just answering a question.

Every practice belongs to an account. The overview page turns a record of debates into a picture of a debater's practice — a score trend over time, where the marks are won, and how much of each phase's time was actually used.

The entire experience works in both **English and Bangla**, end to end: motions, AI arguments, spoken voice (with native Bangla voices), rewrite suggestions, and adjudication feedback.

---

## Problem & Impact

### What Problem Does the Project Solve?

Competitive debate is a cornerstone of critical thinking, public speaking, and civic engagement across universities. However, effective debate preparation requires three distinct roles: a **sparring partner** to challenge arguments, a **coach** to refine rhetoric, and an **adjudicator** to evaluate structured speeches.

Existing learning avenues fail debaters in three critical ways:

1. **Scarcity of Judged Practice:** Club practice sessions are strictly scheduled, leaving students with limited opportunities for feedback outside weekly meetings.
2. **Language Barrier:** Almost all AI tools, practice platforms, and rubrics cater exclusively to English, leaving native **Bangla debaters** without localized sparring tools.
3. **Static Feedback:** Generic AI chatbots provide unfocused answers rather than evaluating Parliamentary debate rules (Matter, Manner, Method), detecting logical fallacies, or coaching users on phase-specific speech strategies.

### Who Benefits?

- **University & School Debaters:** Students preparing for Asian Parliamentary (AP) or World Schools Debate Championship (WSDC) circuit tournaments who need solo, on-demand practice.
- **Bangla Circuit Participants:** Native speakers looking for high-quality bilingual debate motions, native Bangla speech synthesis, and structured feedback in Bangla.
- **Public Speaking & Logic Learners:** Anyone looking to improve critical reasoning, argument structuring, and quick-thinking skills under real-time speech pressure.

### What is the Potential Impact?

- **Democratized Debate Training:** Rostrum acts as an instant, 24/7 personalized coach for debaters regardless of geographical or financial constraints.
- **Bilingual Empowerment:** By keeping the whole round bilingual — motions, STT, AI turns, speech rewrites, and the judge's own findings — Rostrum bridges the tech gap for regional debate circuits in South Asia.
- **Actionable AI-Powered Pedagogy:** Rather than just scoring a debate at the end, Rostrum's live "Improve argument" feature visually demonstrates how to transform weak reasoning into tournament-grade speeches in real time.

---

## How to Use

> **An account is required to use the app.** Only the landing page, the sign-in screen and the registration screen are public — every other page needs a signed-in account. Your history, reports and voice recordings belong to that account.

1. **Overview (`/dashboard/overview`):**
    - Sign in and land on the overview page: your metric strip (debates, reports, average and best score), your score trend over time, where your marks are won, and your four most recent debates. A new account starts with nothing on record, and fills the page by debating.

2. **Configure Your Debate Session (`/dashboard/setup`):**
    - **Language:** Choose between English or Bangla. The AI opponent answers in the same language, and the voice you hear changes with it.
    - **Motion:** Select a pre-loaded topic, enter your own motion, or click **"Generate with Groq"** for an AI-suggested motion.
    - **Side:** Choose **Government** (Proposing), **Opposition** (Opposing), or **Auto**.
    - **AI Persona:** Select your AI practice partner (**Calm Logician**, **Aggressive Cross-Examiner**, or **Devil's Advocate**).
    - **Difficulty:** Pick from **Beginner**, **Intermediate**, **Advanced**, or **World Champion**.
    - **Format:** Choose **Tournament Mode** (structured 3-phase round) or **Sparring Mode** (flexible back-and-forth).

3. **Enter the Arena (`/debates/{id}`):**
    - Click the **Mic button** to begin recording your speech. On a phone the mic docks at the foot of the screen, with the phase clock beside it.
    - Speak your arguments clearly in your chosen language.
    - Click **Stop** when finished — your voice is transcribed, the AI opponent's response is generated asynchronously, and the AI audio plays back automatically.

4. **Improve Your Arguments Mid-Debate:**
    - Tap **"Improve argument"** under any of your speech bubbles.
    - View Groq's live, slot-aware rewrite along with 2-3 coaching pointers explaining what was strengthened. The rewrite is targeted by the phase _and_ the slot: a reply is coached as a reply, and an opening as an opening.

5. **Review Your Adjudication Report (`/debates/{id}/feedback`):**
    - Complete all rounds (Opening, Rebuttal, Closing) and click **"View Adjudication →"** in the podium. In Sparring Mode the round has no fixed phases, so you end it yourself with **"End Round & Get Feedback"**.
    - Read the **short version** first — four lines saying what the mark means, what worked, what cost you, and the one thing to change.
    - Work down through the scorecard, the findings grouped by kind and anchored to a phase, the reasoning errors, and the round itself.
    - Check how much of your time you actually used against each phase's budget.
    - Export your report as a **PDF** or copy the full debate transcript as a text file.

---

## Features

### 1. Core Debate Engine

- **Tournament Mode** — 3-phase structured format: Opening (3 min) → Rebuttal (2 min) → Closing (2 min), following WSDC/Asian Parliamentary 1v1 convention. Closing reverses speaking order (Opposition first) so Government delivers the final word, matching real reply-speech rules.
- **Sparring Mode** — Informal adaptive back-and-forth. The AI picks its move dynamically: follow-up question, contradiction callout, live challenge, or standard rebuttal. It tags its move type (`[FOLLOW-UP]`, `[CHALLENGE]`, etc.) which is parsed, stored in the DB, and shown as a badge on the AI's bubble. The tag set is **closed on purpose** — only those four tags are recognised, so a bracket that is not one of them (a quoted phrase, a citation) stays in the speech where it belongs instead of being swallowed by the parser.
- **Phase-aware turn engine** — `DebateRoundEngine` enforces speaking order by phase, including the Closing reversal. First-speaker logic is computed from `user_side` + `phase`, never guessed.
- **Slot-aware stage brief** — `DebateStage` works out where a speaker stands when they speak: the phase, the slot within it (first or second), the speech they are answering, and what their own side has already established. The slot is derived from the round's actual turns, not from a counter, so a round that was resumed or partly failed still describes itself correctly.
    - **A note on reading the config:** The stage profiles and the word counts are keyed `"{phase}.{first|second}"` — the key itself contains a dot. They are read as **flat array keys** (`config('debate.stage_profiles', [])[$key]`), _not_ through Laravel's dot-notation lookup, because `config('debate.stage_profiles.opening.first')` resolves to the `first` key _inside_ `opening` — which silently falls every profile back to `sparring`, and puts the "Sparring Exchange" role on a tournament opening.

### 2. AI Opponent & Prompt Architecture — Groq

- One Groq call per AI turn, given: the full prior transcript (labeled per phase and per role), a **stage brief**, the persona's system prompt, the debate register, the difficulty modifier, and the motion + side.
- **The stage brief — phase AND slot aware:** A phase holds two speeches and the two are not the same speech, so the prompt names the slot as well as the phase. The first speaker of the opening builds the case; the second _answers_ it. The first speaker of the closing weighs the debate; the second takes the last word. The brief carries the speech being answered (quoted verbatim), what the speaker's own side has already put into the round, and which phases are still to come — so a closing introduces no new arguments and a reply does not rebuild a case already made.
- Four distinct prompt modes, all through the same Groq service: motion generation (A), debate turn (B), argument rewrite (C), and adjudication (D).
- **Debate register:** A shared directive that makes the output a speech rather than an essay — signposted, in full spoken sentences, with no headings or markdown, and each argument given as claim → mechanism → impact. The sides speak under their parliamentary roles (Government team / Opposition team) rather than as "you" and "the AI", which gives the AI a stance to argue from and the transcript the shape of a debate.
- **Slot-aware rewrite (C):** The rewrite prompt changes what it optimises for by phase _and_ slot — Opening = build the constructive case; Rebuttal = sharper surgical clash; Closing = impact comparison and persuasive framing. A reply stays a reply; an opening stays an opening. The rewrite is cached per turn so repeat requests are instant.
- **Structured adjudication (D):** Groq returns strict JSON scored on Matter (/40), Manner (/30), Method (/30) + fallacy list + 3-5 grounded feedback bullets (each quoting the user's exact words from the transcript) + a verdict. A `parseJson` helper strips stray markdown fences and falls back gracefully if JSON decoding fails.
- **Retry/resilience:** Groq reasoning models are tried in configured order for rate limits, timeouts, malformed responses, and temporary service failures (organization-wide daily rate limits are not retried across models). A 400 is not retried because asking again will not change the result. Human-readable errors—not raw exceptions—are returned if every model fails, and round state is preserved.

### 3. Argument Rewrite Assistant

- Available mid-debate on any of the user's own turns — not locked to the end of a round.
- Sends transcript + motion + side + phase to **Groq** → returns a full rewritten version + 2-3 short bullets explaining what changed.
- Renders as a full-width "Enhanced Version" card below the user's turn in the arena, with the bullets under a "What changed" heading. The card is rendered by a shared `x-rewrite-panel` component on the server-rendered path and by the same markup inline in JavaScript on the live path, so a rewrite looks the same whether the page was loaded before or after the turn was spoken.
- Rewrite does NOT replace the user's turn in the transcript sent to the AI or scored by the adjudicator — it's a pure coaching tool.

### 4. AI Personas & Difficulty

Three personas × four difficulty levels — orthogonal axes:

- **Persona** controls _style_: Calm Logician (structured, evidence-led), Aggressive Cross-Examiner (rapid-fire challenges), Devil's Advocate (contrarian, wry).
- **Difficulty** controls _skill_: Beginner (lets weaknesses pass) → Intermediate (club-level) → Advanced (tournament-level, link-turns, impact calculus) → World Champion (identifies the single weakest link and targets it directly).
- Difficulty is implemented as a config-based prompt fragment (`config('debate.difficulty_prompts')`) appended at call time — no extra DB columns, no extra API calls.

### 5. Adjudication Report

A scorecard on its own tells a reader where points were lost but not what to do about it. The report is therefore built around `App\Support\ReportAnalysis`, which reads the adjudication and the transcript and returns everything the page renders. Nothing in it is invented and nothing in it is stored — it is all derived at request time.

- **The brief** — four lines of ordinary language at the top: what the mark means, what worked, what cost the round the most, and the one thing to change. A reader who wants only the brief never has to scroll past it.
- **The grade ladder** — the whole scale with the mark placed on it, so the reader sees the round in the context of the rubric rather than as a bare number. Each band shows the points it starts at, how far through the band the mark sits, and how many points short of the band above it is.
- **Per-criterion ladders** — Matter, Manner and Method each carry their own band scale with the band the score landed in marked, because the criteria have different weights (40 / 30 / 30). Each score is shown as a _percentage of its own maximum_, so a 22/30 is correctly read as a stronger showing than a 22/40.
- **Findings, grouped and anchored** — the judge's bullets are parsed into `[STRENGTH]` / `[ISSUE]` / `[TIP]` / `[DRILL]` groups (unrecognised tags become a _note_ rather than being dropped) and each is anchored to the phase it refers to, so the reader knows which speech to reopen. A closing recommendation without a `[DRILL]` tag is promoted to the drill, since the prompt's contract puts the practice plan last.
- **Verified quotes only** — a quoted phrase is shown as the speaker's words only if it can actually be found in the speaker's own turns. The judge quotes the opponent often enough that an unverified attribution would put words in the speaker's mouth.
- **Delivery analysis** — estimated speaking time against each phase's budget, at 140 wpm. A phase answered in forty seconds out of a three-minute budget is a fact about the round the mark alone does not carry. Under 55% is reported as a shortfall, over 105% as an overrun.
- **Bangla-aware word counts** — Bangla is written without spaces between words, so a whitespace count would report one word for a whole paragraph. Counts fall back to characters (scaled by the ~5-character average Bangla word) when the debate is in Bangla.
- Verdict, 100-point score breakdown, fallacy count badge on the cover, color-coded progress bars, per-fallacy phase tags, printable PDF via `window.print()` with `@media print` CSS, copyable transcript.

### 6. One Rubric, Not Two

The judge and the report read from the same source. `config('debate.rubric')` holds the three criteria, their weights, their band descriptors and the overall grade bands — and `GroqReasoningService::rubricPromptText()` writes that config into the adjudication prompt. The judge is told where each band starts, so it does not invent its own thresholds, and the report never prints a band the judge did not apply. A report that describes a rubric the judge never scored against is a document that misrepresents its own method.

### 7. Practice Analytics

The overview page turns a record of debates into a picture of a debater's practice. Every figure is scoped to the signed-in account, so a stat never counts somebody else's debate.

- **Metric strip** — debates, reports, average score and best score. The reports tile is counted from the _reports_, not from the debates: a debate in progress has no mark, and a note sitting under the reports count has to describe the same set the count names.
- **Score trend** — every scored debate plotted oldest-first, so the line reads left-to-right as time passing. Only scored debates carry a point, so an unfinished debate is a _gap_ rather than a zero — plotting it as zero would draw a collapse in performance that never happened. The chart is drawn by `App\Support\ScoreTrend` as an SVG plot: a fixed 640 × 200 coordinate space stretched to any width, with gridlines at 0/25/50/75/100 and each reading placed above its point (or below it, when a point sits too near the top to have room above).
- **Rubric averages** — where the marks are won, each criterion read against its own maximum (Matter /40, Manner /30, Method /30) rather than against 100.
- **Reports by difficulty** — every difficulty is listed even when it has no reports yet, because a bar chart whose axis changes shape between visits is harder to read, not easier.
- **Readable without colour** — the trend's scale sits outside the plot and the readings are real text laid over it, so the chart never depends on colour alone to be read and the numbers stay the same size whatever the chart is scaled to. The chart carries an `aria-label` that states the range and every score in the series.

### 8. History & Session Management

- Debate history is **account-scoped** — every debate in the list belongs to the signed-in account, so history follows the user across devices and browsers.
- **Format tabs** (Tournament / Sparring) open on the format the reader actually has records for, so the page never opens on an empty tab.
- **Search** by motion text, **filter** by status (adjudicated / in progress), and **sort** by newest, oldest, highest score or lowest score. The record count follows the active tab and its filters, so the header always agrees with the table below it.
- Every row carries its format, side and difficulty, and an in-progress session is labelled as such rather than given a score.

### 9. Language Parity (English / Bangla)

- UI strings are in English; the **debate content** is fully bilingual — motions, both speakers' turns, the judge's findings, the fallacies and the verdict all come back in the language the debate was held in.
- Font stack loads **Inter + Noto Sans Bengali** from Google Fonts — Bangla renders correctly in every view including the printable feedback sheet.
- The report's own analysis is language-aware where it counts: word counts fall back to a character-based count for Bangla (which does not space its words), and the transcript and transcript download render in the debate's language.
- **The derived analysis prose is English in both languages.** The brief, the grade ladder's band summaries, the phase notes ("the case was left undeveloped") and the delivery commentary are written in English, because they are derived in PHP rather than generated by the AI. A Bangla report therefore has Bangla _judging_ inside English _scaffolding_ — the findings, the mark and the transcript are Bangla; the four-line brief around them is not. Localising that scaffolding is a matter of translating a fixed set of strings rather than of changing any logic.

### 10. Arena Layout & Accessibility

The arena is the screen a debater actually uses, so it was rebuilt around a few rules that the test suite enforces:

- **Two panes, one switcher.** The transcript and the podium are separate panes. Below 900px they cannot both fit, so a panel switcher toggles between them; it is a group of toggles, keyboard-operable, and it marks the visible panel without taking the view.
- **The mic moves to a dock.** On a phone the microphone leaves the podium panel and docks at the foot of the screen, where a thumb rests. It is outside the panel switcher, exactly one microphone is shown at a time, and the dock carries the phase clock — a reader can see their time while reading the argument.
- **The arena fills the viewport** instead of scrolling the page; each pane scrolls on its own, and the arena claims exactly the space the shell leaves it.
- **One heading, and it is the motion.** The arena carries exactly one `<h1>`, and it states the motion being debated.
- **The rail carries the navigation.** The arena has no bar of its own; it uses the same shell as every other page, so there is one set of destinations rather than two.
- **Attribution lives in the podium, once.** The logic model, the transcriber and the voice are named in a single _AI Stack_ panel — not beside every speech, where they pushed the speakers' names out of line with their own arguments, and not twice in the podium, where a reader could not tell whether the two answers were the same one.
- **Printable as a transcript.** The arena has a print stylesheet, and the report is a clean printable document (`@media print`) with the header and navigation removed.
- **The opponent's speech arrives in full.** It used to type itself out a character at a time, timed to finish as the audio did — which meant the reader could not read the argument until the speaker had finished saying it. The speech is now placed into the bubble in one go, and the voice plays alongside text the reader already has. The _turn_ still ends when the speech ends, so the microphone stays locked while the opponent is talking and the reader never records over the top of the AI.
- **The clock belongs to the phase.** Each phase has its own budget (Opening 3 min, Rebuttal and Closing 2 min), and the timer resets to the _current_ phase's budget whenever the phase changes.
- **Keyboard shortcuts, declared in the markup.** A shortcut is declared with `data-nav-shortcut="n"` on the element it activates, so the badge beside the shortcut and the shortcut itself come from one source and cannot disagree. The handler stays out of the way while the user is typing: anything inside an input, a textarea, a select or a contenteditable region is left alone, and a modifier key means the keystroke belongs to the browser or the OS.

---

## How We Used the APIs & Fallback Chains

All Groq, Gemini, and ElevenLabs calls go through server-side Laravel services — API keys never touch the browser.

### Groq API

| Feature                                                                                             | Model Priority & Usage                                                                              |
| --------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------- |
| **AI Reasoning** (motion generation, debate turns, sparring moves, argument rewrites, adjudication) | `openai/gpt-oss-120b` primary → `qwen/qwen3.8-27b` → `openai/gpt-oss-20b` fallbacks                 |
| **Speech-to-Text**                                                                                  | `whisper-large-v3` primary → `whisper-large-v3-turbo` fallback — both language-pinned (`en` / `bn`) |

### Gemini API (via Google AI Studio)

| Feature            | Model Priority & Usage                                                                                               |
| ------------------ | -------------------------------------------------------------------------------------------------------------------- |
| **Text-to-Speech** | `gemini-3.8-flash-lite-tts` — primary TTS for both English and Bangla, stable configured voice per language (`Kore`) |

### ElevenLabs API & Browser Fallback

| Feature            | Model Priority & Usage                                                                                          |
| ------------------ | --------------------------------------------------------------------------------------------------------------- |
| **STT Fallback 1** | ElevenLabs Scribe (`scribe_v3`), language-pinned (`eng` / `ben`) — activated when both Groq Whisper models fail |
| **STT Fallback 2** | Browser **Web Speech API** (`en-US` / `bn-BD`) — activated when all server STT providers are unavailable        |

### Microsoft Edge TTS Fallback

| Feature          | Usage                                                                                                                                                                             |
| ---------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **TTS Fallback** | `edge-tts` Python package (`en-US-AvaMultilingualNeural` / `bn-BD-NabanitaNeural`) — activated automatically when Gemini TTS is unavailable; falls back to text-only if both fail |

### Resilience Guarantees

- User audio is always saved to disk even when STT fails.
- Partial results (`stt_error`, `ai_error`, `audio_error`) are always included in the JSON response — Alpine.js handles whatever succeeded without losing round state.

---

## Architecture

### 1. System Overview

```mermaid
graph TD
    Browser["Browser\nBlade + Alpine.js + Tailwind CSS v4\nMediaRecorder + Web Speech API fallback"]

    subgraph Laravel["Laravel 13 Monolith (PHP 8.3+)"]
        subgraph Controllers["HTTP Controllers"]
            AU["AuthController\nregister · login · logout\nlockout · email normalisation"]
            SC["SetupController\nmotion generation\ndebate creation"]
            DC["DebateController\nsubmitTurn · state · rewriteTurn\nadjudicate · feedback · transcript · audio"]
            HC["HistoryController\nlist · delete"]
            DBC["DashboardController\noverview · stats · analytics"]
            ACC["AccountController\nprofile · password · delete"]
        end

        subgraph Domain["Domain & Authorization"]
            DRE["DebateRoundEngine\nphase order · Closing reversal\nround completion"]
            DS["DebateStage\nphase + slot brief\nspeech being answered"]
            RA["ReportAnalysis\nbrief · ladders · findings\ndelivery · phases"]
            ST["ScoreTrend\nSVG trend chart geometry"]
            POL["DebatePolicy\nview · participate · adjudicate\nrewrite · delete"]
        end

        subgraph Jobs["Queue Jobs"]
            GAT["GenerateAiTurn\nasync AI speech generation"]
            STA["SynthesizeTurnAudio\nasync TTS + fallback"]
        end

        subgraph Services["AI & Speech Services"]
            GRS["GroqReasoningService\n3-model fallback\nMotion, Turns, Rewrites, Adjudication"]
            STS["SpeechToTextService\nSTT orchestrator"]
            GSS["GroqSpeechToTextService\nWhisper v3 → v3-turbo"]
            ESS["ElevenLabsSpeechToTextService\nScribe STT fallback"]
            GTS["GeminiTtsService\nGemini TTS"]
            ETS["EdgeTtsService\nMicrosoft Edge TTS fallback"]
        end

        DB[("SQLite\nusers · motions · personas\ndebates · rounds\nturns · turn_rewrites\nadjudications")]
        DISK[("Private Disk\nstorage/app/private/audio/\nuser WebM · AI WAV/MP3")]
    end

    GroqAPI["Groq API\nReasoning + Whisper STT"]
    ElevenLabs["ElevenLabs API\nScribe STT"]
    Gemini["Gemini TTS\nGoogle AI Studio REST API"]
    EdgeTTS["Microsoft Edge TTS\nedge-tts Python package"]

    Browser -->|"form POST auth"| AU
    Browser -->|"fetch POST motion\nform POST create debate"| SC
    Browser -->|"fetch POST turn / rewrite\nGET state poll · audio · feedback"| DC
    Browser -->|"GET history · DELETE debate"| HC
    Browser -->|"GET overview"| DBC
    Browser -->|"GET/PATCH/DELETE settings"| ACC

    SC --> DRE
    SC --> GRS
    DC --> DRE
    DC --> RA
    DC --> STS
    DC --> GRS
    DC -->|"dispatches"| GAT
    GAT --> GRS
    GAT -->|"dispatches"| STA
    STA --> GTS
    STA --> ETS

    GRS --> DS
    STS --> GSS
    STS --> ESS
    DBC --> ST

    DC --> POL
    HC --> POL

    GRS -->|"REST HTTPS\nserver-side key"| GroqAPI
    GSS -->|"REST HTTPS\nserver-side key"| GroqAPI
    ESS -->|"REST HTTPS\nserver-side key"| ElevenLabs
    GTS -->|"REST HTTPS\nserver-side key"| Gemini
    ETS -->|"Python subprocess\nno API key"| EdgeTTS

    AU --> DB
    SC --> DB
    DC --> DB
    HC --> DB
    DBC --> DB
    ACC --> DB
    GAT --> DB
    STA --> DB

    DC --> DISK
    GTS --> DISK
    ETS --> DISK
```

### 2. Per-Turn Data Flow (Tournament Mode)

```mermaid
sequenceDiagram
    participant U as User Browser
    participant A as Alpine.js + Web Speech
    participant DC as DebateController
    participant STT as SpeechToTextService
    participant Q as Queue Worker\n(GenerateAiTurn → SynthesizeTurnAudio)
    participant GROQ as Groq API
    participant EL as ElevenLabs API
    participant GEM as Gemini TTS
    participant ETTS as Edge TTS
    participant DB as SQLite DB
    participant DISK as Private Disk

    U->>A: tap Stop (mic)
    A->>DC: POST /debates/{id}/turns\n(audio blob + phase)
    DC->>DISK: save user WebM audio (always)

    DC->>STT: transcribe(audio, language)
    STT->>GROQ: Whisper whisper-large-v3 (language-pinned)
    alt whisper-large-v3 succeeds
        GROQ-->>STT: transcript
    else fails
        STT->>GROQ: Whisper whisper-large-v3-turbo (language-pinned)
        alt whisper-large-v3-turbo succeeds
            GROQ-->>STT: transcript
        else fails
            STT->>EL: ElevenLabs Scribe STT (eng/ben)
            alt Scribe succeeds
                EL-->>STT: transcript
            else all server STT fail
                STT-->>DC: SpeechToTextUnavailableException
            end
        end
    end

    alt server STT succeeded (≥ 2 chars)
        DC->>DB: save user Turn
    else all server STT failed
        DC->>DB: save user Turn (empty transcript)
        DC-->>A: JSON {requires_browser_fallback: true, user_turn_id}
        A->>A: read Web Speech API result (language-pinned)
        A->>DC: POST /debates/{id}/turns (transcript + turn_id)
        DC->>DB: update user Turn transcript
    end

    DC->>Q: dispatch GenerateAiTurn
    DC->>DB: advance phase if round complete
    DC-->>A: JSON {user_transcript, ai_queued: true,\nround_complete, new_phase, ...}

    Q->>GROQ: generateDebateTurn\n(openai/gpt-oss-120b → qwen/qwen3.8-27b → openai/gpt-oss-20b)
    GROQ-->>Q: ai_text
    Q->>DB: save AI Turn

    Q->>GEM: gemini-3.8-flash-lite-tts synthesize
    alt Gemini TTS ok
        GEM-->>DISK: save WAV audio
    else Gemini TTS fails
        Q->>ETTS: Microsoft Edge TTS synthesize
        alt Edge TTS ok
            ETTS-->>DISK: save MP3 audio
        else both TTS fail
            Q->>DB: record audio_error (text-only fallback)
        end
    end
    Q->>DB: update AI Turn (audio_path, audio_provider)

    loop every 2s until AI turn + audio/error ready
        A->>DC: GET /debates/{id}/state
        DC-->>A: JSON {ai_turn, audio_url, audio_error}
    end
    A->>U: render AI speech + play audio (or text-only)
```

### 3. Service Prompt Modes

```mermaid
flowchart LR
    GRS["GroqReasoningService\nopenai/gpt-oss-120b\n→ qwen/qwen3.8-27b\n→ openai/gpt-oss-20b"]
    GTS["GeminiTtsService\ngemini-3.8-flash-lite-tts\n(+ EdgeTtsService fallback)"]

    A["A · Motion Generation\nlanguage + category\n→ motion text"]
    B["B · Debate Turn\nsystem_prompt\n+ persona + register\n+ difficulty\n+ stage brief (phase + slot\n+ speech answered)\n+ full transcript\n→ ai_text"]
    C["C · Argument Rewrite\nslot-aware coaching prompt\n→ {rewritten_text,\nexplanation_bullets}"]
    D["D · Adjudication\nfull transcript + motion\n+ rubric instructions\n→ {matter_score, manner_score,\nmethod_score, total_score,\nfallacies, feedback_bullets, verdict}"]
    TTS["TTS · Text-to-Speech\nGemini TTS → Edge TTS\n→ playable audio or text-only"]

    GRS --- A
    GRS --- B
    GRS --- C
    GRS --- D
    GTS --- TTS

    note1["All API calls run server-side only.\nGroq, Gemini, and ElevenLabs keys\nnever leave the Laravel backend."]
```

### 4. Fallback Chain

```mermaid
flowchart TD
    subgraph STT["Speech-to-Text Fallback (language retained at every step)"]
        S1["Groq Whisper\nwhisper-large-v3"]
        S2["Groq Whisper Fallback\nwhisper-large-v3-turbo"]
        S3["ElevenLabs Scribe STT"]
        S4["Browser Web Speech API\n(bn-BD / en-US)"]
        S5["Audio saved on disk\nShow error toast\nUser can record again"]
        SDONE["Transcript ≥ 2 chars\nUser turn saved → AI responds"]

        S1 -->|ok| SDONE
        S1 -->|fail or empty| S2
        S2 -->|ok| SDONE
        S2 -->|fail or empty| S3
        S3 -->|ok| SDONE
        S3 -->|fail or empty| S4
        S4 -->|ok| SDONE
        S4 -->|fail| S5
    end

    subgraph TTS["Text-to-Speech Fallback"]
        T1["Gemini TTS\ngemini-3.8-flash-lite-tts"]
        T2["Microsoft Edge TTS\nedge-tts Python package"]
        T3["Text-only response\nVisible notice · AI text always shown"]
        TDONE["Audio saved & played"]

        T1 -->|ok| TDONE
        T1 -->|fail| T2
        T2 -->|ok| TDONE
        T2 -->|fail| T3
    end

    subgraph REASON["AI Reasoning Fallback (Turns, Rewrites, Adjudication)"]
        R1["Groq: openai/gpt-oss-120b"]
        R2["Groq: qwen/qwen3.8-27b"]
        R3["Groq: openai/gpt-oss-20b"]
        R4["Graceful error\nRound state preserved"]
        RDONE["Reasoning success"]

        R1 -->|ok| RDONE
        R1 -->|fail| R2
        R2 -->|ok| RDONE
        R2 -->|fail| R3
        R3 -->|ok| RDONE
        R3 -->|fail| R4
    end

    subgraph MOT["Motion Generation Fallback"]
        M1["Groq 3-model reasoning chain\n120b → qwen3.8-27b → 20b"]
        M2["Random motion from\ncurated en/bn fallback lists"]
        MDONE["Generated motion"]

        M1 -->|ok| MDONE
        M1 -->|all 3 fail| M2
    end
```

### 5. Database Schema (ER Diagram)

```mermaid
erDiagram
    motions {
        uuid id PK
        text text_en
        text text_bn
        string category
        enum source "manual | generated"
        datetime created_at
        datetime updated_at
    }

    personas {
        uuid id PK
        string name
        text description
        text system_prompt
        datetime created_at
        datetime updated_at
    }

    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        string remember_token
        datetime created_at
        datetime updated_at
    }

    debates {
        uuid id PK
        string session_id
        bigint user_id FK
        uuid motion_id FK
        uuid persona_id FK
        enum user_side "government | opposition"
        enum difficulty "beginner | intermediate | advanced | world_champion"
        enum mode "tournament | sparring"
        enum language "en | bn"
        enum status "setup | in_progress | adjudicated"
        string ai_provider
        text ai_error
        datetime created_at
        datetime updated_at
    }

    rounds {
        uuid id PK
        uuid debate_id FK
        enum phase "opening | rebuttal | closing | null"
        int phase_order
        datetime created_at
        datetime updated_at
    }

    turns {
        uuid id PK
        uuid round_id FK
        enum speaker "user | ai"
        text transcript
        string audio_path
        string audio_provider
        text audio_error
        string ai_move_type
        datetime created_at
        datetime updated_at
    }

    turn_rewrites {
        uuid id PK
        uuid turn_id FK
        text original_text
        text rewritten_text
        json explanation_bullets
        datetime created_at
        datetime updated_at
    }

    adjudications {
        uuid id PK
        uuid debate_id FK
        int matter_score
        int manner_score
        int method_score
        int total_score
        json fallacies
        json feedback_bullets
        string verdict
        datetime created_at
        datetime updated_at
    }

    motions    ||--o{ debates       : "used in"
    personas   ||--o{ debates       : "plays in"
    users      ||--o{ debates       : "owns (nullable — adopted pre-account debates)"
    debates    ||--o{ rounds        : "has"
    debates    ||--o| adjudications : "has one"
    rounds     ||--o{ turns         : "contains"
    turns      ||--o| turn_rewrites : "may have"
```

All IDs are UUIDs (`HasUuids`) except `users` (auto-increment). All child tables use `ON DELETE CASCADE`.

`debates.user_id` is nullable at the schema level so debates created before accounts existed are not lost — `SeedAccountSeeder` adopts those orphans and gives them an owner. Every debate created through the app today belongs to the signed-in account, and only its owner may open, play, adjudicate or delete it.

`debates.ai_provider` records which Groq model produced the AI response; `debates.ai_error` holds any reasoning failure message. `turns.audio_provider` records which TTS service produced the audio (`gemini` or `edge_tts`); `turns.audio_error` holds any TTS failure message. The audio file name is stored in `turns.audio_path` — the file lives on the private disk and is streamed back through the ownership-checked audio endpoint.

### 6. Debate Round State Machine

```mermaid
stateDiagram-v2
    [*] --> Setup : user fills setup form

    Setup --> Opening : POST /debates<br/>DebateController creates debate<br/>DebateRoundEngine seeds first round

    state Opening {
        direction LR
        [*] --> GovSpeaks : Government speaks first
        GovSpeaks --> OppSpeaks : AI or user (depending on side)
        OppSpeaks --> [*] : round complete (2 turns)
    }

    state Rebuttal {
        direction LR
        [*] --> GovSpeaks2 : same order as Opening
        GovSpeaks2 --> OppSpeaks2
        OppSpeaks2 --> [*]
    }

    state Closing {
        direction LR
        [*] --> OppFirst : REVERSED — Opposition speaks first
        OppFirst --> GovLast : Government gets final word
        GovLast --> [*]
    }

    Opening --> Rebuttal : advancePhase()
    Rebuttal --> Closing : advancePhase()
    Closing --> DebateComplete : advancePhase() returns null

    state Sparring {
        [*] --> FreeTurns : any number of turns
        FreeTurns --> FreeTurns : AI picks move type<br/>FOLLOW-UP·CONTRADICTION<br/>CHALLENGE·REBUTTAL
        FreeTurns --> [*] : user clicks End Round
    }

    Setup --> Sparring : mode = sparring
    Sparring --> DebateComplete

    DebateComplete --> Adjudicated : POST /debates/{id}/adjudicate<br/>Groq returns scored JSON
    Adjudicated --> [*] : view feedback sheet
```

---

## Accounts & Access Control

- **Register / Sign In / Sign Out** (`/register`, `/login`). Signing out sits in the navigation rail rather than behind an account menu — a menu holding one button was a click for nothing, and the destinations it used to repeat are listed directly above it.
- **Four main pages, one click apart.** The nav keeps them permanently in reach for a signed-in account:

    | Page             | Route                 | What it holds                                                                                                                                                                   |
    | ---------------- | --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
    | Overview         | `/dashboard/overview` | Metric strip (debates, reports, average & best score), a score-trend chart, rubric averages (Matter / Manner / Method), reports by difficulty, and the four most recent debates |
    | New Debate       | `/dashboard/setup`    | Language, motion, side, persona, difficulty and format for the next session                                                                                                     |
    | History          | `/dashboard/history`  | Every debate the account owns, with search and filters                                                                                                                          |
    | Account Settings | `/dashboard/settings` | Profile, password, and account deletion                                                                                                                                         |

- **Overview page** (`/dashboard/overview`) — the landing page after sign-in, and a report rather than a launcher: the rail already carries the one action the product exists for. A brand-new account is never a blank screen: it gets a "Start Your First Debate" call to action. Nothing is shown twice: the four recent debates are the only list of sessions on the page, and an unscored session is labelled _In progress_ rather than given a zero.
- **Account settings** (`/dashboard/settings`) — profile, password, and account deletion only. The page states the account once (name, email, and when it was opened) and then the four things that can be changed about it. It deliberately carries **no statistics** (the overview already owns the full stat display).
- **Seeded account** — `SeedAccountSeeder` creates the demo account (`SEED_ACCOUNT_*` in the environment).
- Deleting an account cascades to every debate, round, turn, rewrite and adjudication it owns.

---

## Security Model

The authorization rules are enforced in one place — `App\Policies\DebatePolicy` — so every route that touches a debate checks the same rule. Laravel resolves a policy method before a string gate of the same name, which is why `can:view,debate`, `can:participate,debate`, `can:adjudicate,debate`, `can:rewrite,debate` and `can:delete,debate` all land on the policy.

| Ability       | Rule           |
| ------------- | -------------- |
| `view`        | The owner only |
| `participate` | The owner only |
| `adjudicate`  | The owner only |
| `rewrite`     | The owner only |
| `delete`      | The owner only |

- **Public surface:** `/`, `/login`, `/register`, plus `/healthz` for monitors. Everything else redirects anonymous visitors to the sign-in screen, remembering the intended URL so a deep link survives sign-in. The protected set is `/dashboard/*`, `/debates/*` and every write endpoint behind them.
- **Ownership (IDOR):** The policy is applied both as route middleware and again inside `DebateController` (defence in depth). A turn may only be rewritten through the debate it belongs to, so a turn from one debate cannot be reached through another debate's URL.
- **Voice recordings are private:** User recordings and synthesised speech live on the _private_ disk and are streamed back through `GET /debates/{debate}/audio/{file}`, which checks ownership. They are never served off the public disk, and the response is marked `Cache-Control: private` so a shared proxy cannot keep serving a recording after the owner signs out. The file name is reduced to a bare filename and matched against a strict pattern before it is read, so the endpoint cannot be used to traverse outside the audio directory.
- **JSON endpoints answer JSON:** The `fetch()` endpoints (motion generation, turn submission, adjudication, rewrite) send `Accept: application/json`, so a validation failure comes back as a `422` JSON body with a field-error map instead of an HTML redirect page — the browser can then show the actual reason rather than a generic failure. Ordinary form posts (the debate setup form) keep the redirect-back-with-errors behaviour the Blade views rely on, and an anonymous `fetch()` gets a `401` JSON body rather than a redirect it cannot parse.
- **Brute-force protection:** Five failed sign-ins lock an account for 15 minutes (counted per account, so one attacker cannot lock everyone out). A successful sign-in clears the counter. The route-level throttle is a backstop for the _spray_ pattern: 12 attempts/min per address+IP and 20/min per IP.
- **Rate limits:** Sign-in 12/min per account+IP and 20/min per IP; registration 5/min and 20/hour per IP; AI-backed endpoints 20/min and 300/hour per account, with a 60/min per-IP ceiling.
- **Passwords:** At least 10 characters with upper case, lower case and a digit, enforced on registration _and_ on password change. Email addresses are lower-cased and trimmed before validation, so `Ada@Example.com` and `ada@example.com` cannot become two accounts.
- **Sessions & headers:** The session ID is regenerated on sign-in (no session fixation) and invalidated on sign-out; cookies are `HttpOnly` and `SameSite=Lax`, and `Secure` when `SESSION_SECURE_COOKIE=true` (set in `render.yaml` for the deployed environment). Every response carries `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Cross-Origin-Opener-Policy` and `Permissions-Policy` from `App\Http\Middleware\SecurityHeaders`. CSRF protection ships with Laravel's default `web` middleware group and is applied to every form and every `fetch` call.
    > **No Content-Security-Policy.** The app loads Google Fonts and a CDN fallback for Alpine.js, and it uses inline Alpine.js expressions throughout. A strict CSP would need nonces threaded through every view, plus an explicit allowlist for the font and script origins. That is a larger change and is deliberately left out rather than half-done.
- **Outbound calls:** TLS verification is on for every Groq, Gemini, and ElevenLabs request. The Docker image installs `ca-certificates` and runs `update-ca-certificates` so the certificate chain can be validated.

---

## Tech Stack

| Layer          | Technology                                                                                                     |
| -------------- | -------------------------------------------------------------------------------------------------------------- |
| Backend        | Laravel 13, PHP 8.3+ (Docker image runs 8.4)                                                                   |
| Frontend       | Blade, Tailwind CSS v4 (Vite), Alpine.js (bundled via Vite, with a CDN fallback if the bundle fails to load)   |
| Database       | SQLite (portable)                                                                                              |
| Auth           | Laravel session guard + `DebatePolicy` (no third-party auth provider)                                          |
| AI reasoning   | Groq: `openai/gpt-oss-120b` primary, with `qwen/qwen3.8-27b` and `openai/gpt-oss-20b` fallbacks                |
| Speech-to-text | Groq Whisper `whisper-large-v3`, then `whisper-large-v3-turbo`, ElevenLabs Scribe, then browser Web Speech API |
| Text-to-speech | Gemini `gemini-3.8-flash-lite-tts`, with Microsoft Edge TTS fallback                                           |
| Audio          | Browser `MediaRecorder` → WebM blob → server, stored on the private disk                                       |
| Deployment     | Docker (nginx + php-fpm) on Render's free tier                                                                 |

---

## Requirements

- **PHP:** `^8.3`
- **Composer:** `^2.0`
- **Node.js & npm:** `^18.0` or `^20.0`
- **Database:** SQLite (with `pdo_sqlite` extension enabled)
- **Python 3 + `edge-tts`:** Required for Microsoft Edge TTS fallback (`pip install edge-tts`)
- **Browser:** Chromium-based browser (Google Chrome, Brave, Microsoft Edge) for HTML5 `MediaRecorder` audio capture
- **API Keys:** `GROQ_API_KEY` (Groq), `GEMINI_API_KEY` (Google AI Studio), `ELEVENLABS_API_KEY` (ElevenLabs)

- **Model configuration (optional — defaults shown):**

    | Variable                          | Default Model               |
    | --------------------------------- | --------------------------- |
    | `GROQ_REASONING_MODEL`            | `openai/gpt-oss-120b`       |
    | `GROQ_REASONING_FALLBACK_MODEL_1` | `qwen/qwen3.8-27b`          |
    | `GROQ_REASONING_FALLBACK_MODEL_2` | `openai/gpt-oss-20b`        |
    | `GROQ_STT_MODEL`                  | `whisper-large-v3`          |
    | `GROQ_STT_FALLBACK_MODEL`         | `whisper-large-v3-turbo`    |
    | `GEMINI_TTS_MODEL`                | `gemini-3.8-flash-lite-tts` |
    | `ELEVENLABS_STT_MODEL`            | `scribe_v3`                 |

- **Optional environment configuration:**

    | Variable                                                             | Purpose                                                                                                               |
    | -------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------- |
    | `SEED_ACCOUNT_NAME` / `SEED_ACCOUNT_EMAIL` / `SEED_ACCOUNT_PASSWORD` | The seeded demo account. **Change the password before deploying publicly.**                                           |
    | `SESSION_SECURE_COOKIE`                                              | Set `true` in production so the session cookie is HTTPS-only. Left unset locally so it works over `http://localhost`. |
    | `SESSION_SAME_SITE`                                                  | `lax` (default), `strict` or `none`.                                                                                  |
    | `SESSION_HTTP_ONLY`                                                  | `true` by default — the cookie is not readable from JavaScript.                                                       |
    | `.env.local.example`                                                 | Local development template; `composer setup` copies it to `.env` when needed.                                         |
    | `.env.production.example`                                            | Render production template; copy its values into Render environment variables.                                        |

---

## Local Setup

```bash
git clone https://github.com/atia-farha/Rostrum.git
cd Rostrum
composer setup
php artisan db:seed
```

Set your API keys in `.env`:

```env
GROQ_API_KEY=your_key_here
GEMINI_API_KEY=your_key_here
ELEVENLABS_API_KEY=your_key_here
```

Run the app:

```bash
composer dev
```

Open **http://localhost:8000**.

> **Browser requirement:** Chromium-based browser (Chrome, Edge) for `MediaRecorder` mic support. Safari and Firefox prompt a graceful fallback message.

---

## Deployment

The app ships as a Docker image (`nginx` + `php-fpm`) and a `render.yaml` for Render:

- The container installs `ca-certificates` so outbound HTTPS to Groq, Gemini, and ElevenLabs can be verified, and creates `storage/app/private/audio` with `750` permissions — the private disk holds every user's voice recording and is readable only by the web user.
- The container also installs the `edge-tts` Python package (`edge-tts>=7.2,<8`) for Microsoft Edge TTS fallback.
- `render.yaml` sets `SESSION_SECURE_COOKIE=true` and `SESSION_SAME_SITE=lax` for the deployed environment.
- The entrypoint runs migrations and seeds on boot, so a fresh deploy comes up with the personas, the rubric and the demo account already in place.

---

## Testing

All suites run against an in-memory SQLite database and need no API keys — every third-party HTTP call and process is faked:

```bash
php artisan test
```

| Suite                         | Covers                                                                                                                             |
| ----------------------------- | ---------------------------------------------------------------------------------------------------------------------------------- |
| `AccountFeatureTest`          | Registration, sign-in, sign-out, lockout, email normalisation, password policy, profile & account deletion                         |
| `SecurityAuditTest`           | The public surface, IDOR on every debate endpoint, audio privacy, path traversal, rate limits, security headers, JSON error shapes |
| `ReportAnalysisTest`          | The analysis engine: grade bands, criteria, findings, quotes, delivery, phases                                                     |
| `ArenaPageTest`               | Arena layout: panel switcher, mic dock, headings, scrolling, print stylesheet, keyboard operation, instant speech render           |
| `HistoryPageTest`             | Account-scoped history, format tabs, filters, sorting, the empty state                                                             |
| `DashboardRenderTest`         | Overview rendering, account-scoped statistics, the score plot, the nav rail                                                        |
| `ReportPageTest`              | The adjudication report: brief, scorecard, findings, ladders, the record section                                                   |
| `DebateStageTest`             | Who speaks when: the brief each side receives, the answering-speech rule, phase budgets                                            |
| `GroqDebateTurnTest`          | The turn prompt: register, persona, difficulty, role naming, move-type tags                                                        |
| `GroqReasoningFallbackTest`   | 3-model Groq reasoning fallback, streaming delta consumption, organization-wide rate-limit handling                                |
| `SpeechToTextServiceTest`     | STT chain: Groq Whisper `whisper-large-v3` → `whisper-large-v3-turbo` → ElevenLabs Scribe, language retention                      |
| `GeminiTtsServiceTest`        | Gemini TTS WAV synthesis, language voice selection, fallback eligibility                                                           |
| `EdgeTtsServiceTest`          | Edge TTS Bangla/English voice selection and failure handling                                                                       |
| `SynthesizeTurnAudioTest`     | Async TTS job: Gemini → Edge TTS fallback and recoverable text-only `audio_error`                                                  |
| `AiFirstFailureReportingTest` | Failed AI opening detection, error display, and retry UI                                                                           |
| `PhaseTimelineTest`           | Phase timeline rendering and progression                                                                                           |
| `NginxAudioRoutingTest`       | Private audio routing configuration                                                                                                |
| `LandingPageTest`             | The public landing page                                                                                                            |
| `ScoreTrendTest`              | The trend chart's geometry and edge cases                                                                                          |
| `DebateAttributionBadgeTest`  | Attribution appears once, in the podium, and names the stack in use                                                                |
| `DebateWorkflowTest`          | Debate creation, sparring mode, language rejection, the health check                                                               |
| `RubricTest`                  | The shared rubric's bands and weights                                                                                              |
| `DebateRoundEngineTest`       | Phase order and the Closing reversal                                                                                               |

---

## Known Limitations

- The live site is hosted on Render's free tier and may take a while to load on the first request due to cold starts.
- The live site depends on external AI providers (Groq, Gemini, ElevenLabs), which may be rate-limited or temporarily unavailable.
- Voice input is limited to Chromium browsers (Chrome, Edge); Safari and Firefox prompt a graceful fallback message.

---

## Author

Developed by [Atia Farha](https://github.com/atia-farha).

## Licence

Copyright (c) Atia Farha. All rights reserved. For more information, read [LICENSE](LICENSE).
