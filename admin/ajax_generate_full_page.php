<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'Method not allowed.',
    ]);
    exit;
}

$rawContent = trim((string)($_POST['raw_content'] ?? ''));
$sectionCount = isset($_POST['section_count']) ? (int)$_POST['section_count'] : 6;
$sectionCount = max(3, min($sectionCount, 12));

if ($rawContent === '') {
    http_response_code(422);
    echo json_encode([
        'status' => 'error',
        'message' => 'Please provide raw content or a creative brief.',
    ]);
    exit;
}

try {
    $sections = lander_mock_generate_full_page_sections($rawContent, $sectionCount);
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Generation failed: ' . $exception->getMessage(),
    ]);
    exit;
}

echo json_encode($sections, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
exit;

/**
 * Placeholder generator that mocks an AI response while documenting the intended prompt.
 *
 * @return array<int, array<string, string>>
 */
function lander_mock_generate_full_page_sections(string $rawContent, int $sectionCount): array
{
    $prompt = <<<PROMPT
You are an elite conversion-focused landing page architect.
Transform the following raw content or brief into {$sectionCount} cohesive sections.
Raw content:
{$rawContent}

Output requirements:
- Return ONLY a JSON array (no Markdown) of section objects.
- Each object must include: "id", "name", "summary", and "html_code".
- "id" should be a slug-like identifier (letters, numbers, hyphens).
- "html_code" must be production-ready semantic HTML with Tailwind CSS utilities.
- Maintain a persuasive narrative arc from hero to closing CTA.
PROMPT;

    // In a real implementation, $prompt would be sent to an AI model.
    // For now, we simulate deterministic sections.
    $sampleSections = [
        [
            'id' => 'hero-intro',
            'name' => 'Magnetic Hero Introduction',
            'summary' => 'Sets the stage with a bold headline, distilled value proposition, and dual CTAs.',
            'html_code' => '<section class="relative overflow-hidden bg-slate-900 text-white py-20"><div class="max-w-4xl mx-auto text-center space-y-6"><p class="text-sm uppercase tracking-[0.4em] text-indigo-300">Featured Launch</p><h1 class="text-4xl md:text-5xl font-semibold leading-tight">Turn raw research into conversion-ready assets</h1><p class="text-lg text-slate-200">Blend AI speed with human taste to craft landing pages that feel handcrafted at scale.</p><div class="flex flex-wrap justify-center gap-3"><a href="#start" class="inline-flex items-center gap-2 rounded-2xl bg-indigo-500 px-5 py-3 font-semibold shadow-lg hover:bg-indigo-400">Get Started</a><a href="#library" class="inline-flex items-center gap-2 rounded-2xl border border-white/40 px-5 py-3 font-semibold text-white hover:bg-white/10">Browse Library</a></div></div></section>',
        ],
        [
            'id' => 'benefit-grid',
            'name' => 'Benefit Grid',
            'summary' => 'Highlights three proof-backed advantages pulled from the raw brief.',
            'html_code' => '<section class="py-16 bg-white"><div class="max-w-6xl mx-auto px-6"><div class="grid gap-6 md:grid-cols-3"><article class="rounded-2xl border border-slate-200 p-6 shadow-sm"><p class="text-xs font-semibold text-indigo-500 uppercase tracking-[0.3em]">Precision</p><h3 class="mt-3 text-xl font-semibold text-slate-900">Narratives rooted in voice-of-customer</h3><p class="mt-2 text-sm text-slate-600">Translate transcripts, support chats, and research notes into persuasive messaging pillars.</p></article><article class="rounded-2xl border border-slate-200 p-6 shadow-sm"><p class="text-xs font-semibold text-indigo-500 uppercase tracking-[0.3em]">Agility</p><h3 class="mt-3 text-xl font-semibold text-slate-900">Sections assembled in minutes</h3><p class="mt-2 text-sm text-slate-600">Drag, remix, and refine without leaving the creative workspace.</p></article><article class="rounded-2xl border border-slate-200 p-6 shadow-sm"><p class="text-xs font-semibold text-indigo-500 uppercase tracking-[0.3em]">Proof</p><h3 class="mt-3 text-xl font-semibold text-slate-900">Backed by social proof cues</h3><p class="mt-2 text-sm text-slate-600">Thread testimonials, usage stats, and logos directly from the raw brief.</p></article></div></div></section>',
        ],
        [
            'id' => 'story-stripe',
            'name' => 'Product Story Stripe',
            'summary' => 'Connects the audience pain points to the solution with visuals and narrative.',
            'html_code' => '<section class="py-16 bg-slate-50"><div class="max-w-5xl mx-auto grid gap-10 md:grid-cols-2 items-center"><div class="space-y-4"><p class="text-xs font-semibold text-slate-500 uppercase tracking-[0.3em]">Narrative arc</p><h3 class="text-3xl font-semibold text-slate-900">From messy brief to launch-ready flows</h3><p class="text-slate-600">Every insight from your research stack is transformed into structured copy, hierarchy, and supporting design cues.</p><ul class="space-y-3 text-sm text-slate-600"><li class="flex items-start gap-3"><span class="mt-1 h-2 w-2 rounded-full bg-indigo-500"></span>Condense transcripts, support chats, and analyst decks.</li><li class="flex items-start gap-3"><span class="mt-1 h-2 w-2 rounded-full bg-indigo-500"></span>Surface hooks for each section automatically.</li><li class="flex items-start gap-3"><span class="mt-1 h-2 w-2 rounded-full bg-indigo-500"></span>Ship polished Tailwind sections ready for QA.</li></ul></div><div class="relative rounded-3xl border border-slate-200 bg-white shadow-xl p-6"><div class="text-xs font-semibold text-slate-500 uppercase tracking-[0.3em]">Workspace Preview</div><div class="mt-4 space-y-3 text-sm text-slate-600"><div class="flex items-center justify-between border border-slate-100 rounded-2xl px-4 py-2"><span>Hero concept</span><span class="text-emerald-500 font-semibold">Draft ready</span></div><div class="flex items-center justify-between border border-slate-100 rounded-2xl px-4 py-2"><span>Social proof</span><span class="text-indigo-500 font-semibold">In progress</span></div><div class="flex items-center justify-between border border-slate-100 rounded-2xl px-4 py-2"><span>Checkout trust</span><span class="text-slate-400 font-semibold">Queued</span></div></div></div></div></section>',
        ],
        [
            'id' => 'social-proof',
            'name' => 'Social Proof Strip',
            'summary' => 'Stacks testimonials or logos sourced from the provided content.',
            'html_code' => '<section class="py-14 bg-white"><div class="max-w-6xl mx-auto px-6 space-y-6 text-center"><p class="text-xs uppercase tracking-[0.3em] text-slate-500">Trusted by launch teams</p><div class="grid gap-4 md:grid-cols-4 text-left text-sm text-slate-600"><article class="rounded-2xl border border-slate-200 p-4 shadow-sm"><p>"We turned a 40-page research deck into a ready-to-publish page within a morning sprint."</p><p class="mt-3 text-xs uppercase tracking-wide text-slate-400">Director of Growth</p></article><article class="rounded-2xl border border-slate-200 p-4 shadow-sm"><p>"Every section felt intentional, on-brand, and backed by real voice-of-customer."</p><p class="mt-3 text-xs uppercase tracking-wide text-slate-400">Creative Producer</p></article><article class="rounded-2xl border border-slate-200 p-4 shadow-sm"><p>"Our team now prototypes 3x more landing pages without burning out design."</p><p class="mt-3 text-xs uppercase tracking-wide text-slate-400">Lifecycle Lead</p></article><article class="rounded-2xl border border-slate-200 p-4 shadow-sm"><p>"The AI brief understood nuance in our raw notes that other tools ignored."</p><p class="mt-3 text-xs uppercase tracking-wide text-slate-400">Content Strategist</p></article></div></div></section>',
        ],
        [
            'id' => 'plan-pricing',
            'name' => 'Plan Comparison',
            'summary' => 'Translates monetization or offer details into a simple pricing grid.',
            'html_code' => '<section class="py-16 bg-slate-900 text-white"><div class="max-w-5xl mx-auto px-6 text-center space-y-6"><p class="text-xs uppercase tracking-[0.4em] text-indigo-300">Choose your launch mode</p><div class="grid gap-6 md:grid-cols-3 text-left"><article class="rounded-3xl bg-slate-800/80 border border-white/10 p-6 space-y-3"><p class="text-sm uppercase tracking-[0.3em] text-slate-400">Prototype</p><h4 class="text-3xl font-semibold">$49</h4><p class="text-sm text-slate-300">Kickstart with 3 sections and basic analytics.</p></article><article class="rounded-3xl bg-indigo-600 border border-indigo-300/40 p-6 space-y-3 shadow-xl"><p class="text-sm uppercase tracking-[0.3em] text-white/70">High Velocity</p><h4 class="text-3xl font-semibold text-white">$149</h4><p class="text-sm text-white/90">Unlimited sections, collaboration, and priority rendering.</p></article><article class="rounded-3xl bg-slate-800/80 border border-white/10 p-6 space-y-3"><p class="text-sm uppercase tracking-[0.3em] text-slate-400">Enterprise</p><h4 class="text-3xl font-semibold">Custom</h4><p class="text-sm text-slate-300">Advanced security, audit logs, and premium support.</p></article></div></div></section>',
        ],
        [
            'id' => 'closing-cta',
            'name' => 'Conversion Footer CTA',
            'summary' => 'Wraps up the narrative with a final call-to-action referencing the raw content goals.',
            'html_code' => '<section class="py-16 bg-white"><div class="max-w-4xl mx-auto text-center space-y-5"><p class="text-xs uppercase tracking-[0.4em] text-indigo-500">Ready when you are</p><h3 class="text-3xl font-semibold text-slate-900">Go from research chaos to launch-ready pages in hours</h3><p class="text-slate-600">Feed us briefs, transcripts, or messy notes. Walk away with a full landing page system you can refine with your team.</p><div class="flex flex-wrap justify-center gap-3"><a href="#start" class="inline-flex items-center gap-2 rounded-2xl bg-slate-900 px-6 py-3 text-white font-semibold shadow-lg hover:bg-slate-800">Build My Page</a><a href="#demo" class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 px-6 py-3 text-slate-700 font-semibold hover:border-slate-300">Watch Demo</a></div></div></section>',
        ],
    ];

    $sections = [];
    for ($i = 0; $i < $sectionCount; $i++) {
        $index = $i % count($sampleSections);
        $section = $sampleSections[$index];
        if ($i >= count($sampleSections)) {
            $section['id'] .= '-' . ($i + 1);
            $section['name'] .= ' #' . ($i + 1);
        }
        $sections[] = $section;
    }

    return $sections;
}
