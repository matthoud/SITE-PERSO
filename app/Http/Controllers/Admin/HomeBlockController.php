<?php

namespace App\Http\Controllers\Admin;

use App\Enums\HomeBlockType;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Public\HomeController;
use App\Models\HomeBlock;
use App\Support\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Blocs de la page d'accueil : ordre, visibilité, titre et réglages.
 * Les types proposés sont ceux de HomeBlockType : aucun ne lit le portfolio.
 */
class HomeBlockController extends Controller
{
    public function index(HomeController $home): Response
    {
        $blocks = HomeBlock::query()->ordered()->get();
        $used = $blocks->map(fn (HomeBlock $b): string => $b->type->value)->all();

        return Inertia::render('admin/home', [
            'seo' => ['title' => 'Accueil · Administration'],
            'blocks' => $blocks->map(function (HomeBlock $b) use ($home): array {
                /** @var array<string, mixed> $settings */
                $settings = $b->settings ?? [];

                return [
                    'id' => $b->id,
                    'type' => $b->type->value,
                    'type_label' => $b->type->label(),
                    'title' => $b->title,
                    'is_visible' => $b->is_visible,
                    // Un bloc sans contenu n'est pas affiché sur l'accueil, même visible.
                    'has_content' => $home->present($b) !== null,
                    'limit' => isset($settings['limit']) ? (int) $settings['limit'] : null,
                    'default_limit' => $b->type->defaultLimit(),
                    'heading' => is_string($settings['heading'] ?? null) ? $settings['heading'] : null,
                    'text' => is_string($settings['text'] ?? null) ? $settings['text'] : null,
                ];
            })->values()->all(),
            'available_types' => collect(HomeBlockType::cases())
                ->reject(fn (HomeBlockType $t): bool => in_array($t->value, $used, true))
                ->map(fn (HomeBlockType $t): array => ['value' => $t->value, 'label' => $t->label()])
                ->values()->all(),
            'intro_defaults' => [
                'heading' => HomeController::DEFAULT_HEADING,
                'text' => app(SiteSettings::class)->get('description'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(HomeBlockType::class), Rule::unique('home_blocks', 'type')],
        ], [
            'type.unique' => 'Ce bloc est déjà sur l\'accueil.',
        ], ['type' => 'bloc']);

        HomeBlock::query()->create(['type' => $data['type'], 'is_visible' => true]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bloc ajouté en bas de l\'accueil.']);

        return to_route('admin.home.index');
    }

    public function update(Request $request, HomeBlock $block): RedirectResponse
    {
        $isIntro = $block->type === HomeBlockType::Intro;
        $hasLimit = $block->type->defaultLimit() !== null;

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'is_visible' => ['required', 'boolean'],
            'limit' => [Rule::prohibitedIf(! $hasLimit), 'nullable', 'integer', 'between:1,12'],
            'heading' => [Rule::prohibitedIf(! $isIntro), 'nullable', 'string', 'max:200'],
            'text' => [Rule::prohibitedIf(! $isIntro), 'nullable', 'string', 'max:1000'],
        ], [], ['title' => 'titre', 'is_visible' => 'visibilité', 'limit' => 'nombre d\'éléments', 'heading' => 'accroche', 'text' => 'texte']);

        // Seuls les réglages propres au type sont conservés ; vide : valeur par défaut.
        $settings = array_filter([
            'limit' => $hasLimit && isset($data['limit']) ? (int) $data['limit'] : null,
            'heading' => $isIntro ? ($data['heading'] ?? null) : null,
            'text' => $isIntro ? ($data['text'] ?? null) : null,
        ], fn (mixed $v): bool => $v !== null && $v !== '');

        $block->update([
            'title' => $data['title'] ?? null,
            'is_visible' => (bool) $data['is_visible'],
            'settings' => $settings === [] ? null : $settings,
        ]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bloc enregistré.']);

        return to_route('admin.home.index');
    }

    /**
     * Nouvel ordre complet des blocs (ids du premier au dernier).
     */
    public function reorder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'distinct'],
        ]);

        /** @var list<int> $ids */
        $ids = array_map('intval', $data['ids']);
        $existing = HomeBlock::query()->pluck('id')->map(fn (mixed $id): int => (int) $id)->sort()->values()->all();
        $sorted = $ids;
        sort($sorted);

        if ($sorted !== $existing) {
            throw ValidationException::withMessages(['ids' => 'La liste des blocs a changé : recharge la page.']);
        }

        DB::transaction(function () use ($ids): void {
            foreach ($ids as $position => $id) {
                HomeBlock::query()->whereKey($id)->update(['position' => $position + 1]);
            }
        });

        return to_route('admin.home.index');
    }

    public function destroy(HomeBlock $block): RedirectResponse
    {
        $block->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => "Bloc « {$block->type->label()} » retiré de l'accueil. Il peut être rajouté."]);

        return to_route('admin.home.index');
    }
}
