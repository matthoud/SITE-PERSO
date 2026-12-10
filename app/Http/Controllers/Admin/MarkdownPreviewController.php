<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Markdown;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Aperçu de l'éditeur : même moteur et mêmes règles d'assainissement que la
 * page publique, donc l'aperçu est exactement ce qui sera publié.
 */
class MarkdownPreviewController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate(['markdown' => ['nullable', 'string', 'max:200000']]);

        return response()->json(['html' => Markdown::toHtml((string) ($validated['markdown'] ?? ''))]);
    }
}
