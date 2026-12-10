/**
 * Amélioration des blocs de code d'un texte rendu par le serveur :
 * barre avec le langage et un bouton « Copier », puis coloration par Shiki.
 *
 * Shiki n'est téléchargé que si la page contient du code, et seulement les
 * langages présents. Le moteur JavaScript évite le fichier WebAssembly.
 */
import type { HighlighterCore, LanguageInput } from 'shiki/core';

const languages: Record<string, () => Promise<{ default: LanguageInput }>> = {
    bash: () => import('shiki/langs/bash.mjs'),
    shell: () => import('shiki/langs/bash.mjs'),
    sh: () => import('shiki/langs/bash.mjs'),
    powershell: () => import('shiki/langs/powershell.mjs'),
    ps1: () => import('shiki/langs/powershell.mjs'),
    ini: () => import('shiki/langs/ini.mjs'),
    conf: () => import('shiki/langs/ini.mjs'),
    yaml: () => import('shiki/langs/yaml.mjs'),
    yml: () => import('shiki/langs/yaml.mjs'),
    json: () => import('shiki/langs/json.mjs'),
    php: () => import('shiki/langs/php.mjs'),
    javascript: () => import('shiki/langs/javascript.mjs'),
    js: () => import('shiki/langs/javascript.mjs'),
    typescript: () => import('shiki/langs/typescript.mjs'),
    ts: () => import('shiki/langs/typescript.mjs'),
    sql: () => import('shiki/langs/sql.mjs'),
    dockerfile: () => import('shiki/langs/docker.mjs'),
    docker: () => import('shiki/langs/docker.mjs'),
    nginx: () => import('shiki/langs/nginx.mjs'),
    apache: () => import('shiki/langs/apache.mjs'),
    xml: () => import('shiki/langs/xml.mjs'),
    html: () => import('shiki/langs/html.mjs'),
    css: () => import('shiki/langs/css.mjs'),
    diff: () => import('shiki/langs/diff.mjs'),
};

let highlighter: Promise<HighlighterCore> | null = null;

function getHighlighter(): Promise<HighlighterCore> {
    highlighter ??= Promise.all([
        import('shiki/core'),
        import('shiki/engine/javascript'),
    ]).then(([{ createHighlighterCore }, { createJavaScriptRegexEngine }]) =>
        createHighlighterCore({
            themes: [
                import('shiki/themes/github-dark.mjs'),
                import('shiki/themes/github-light.mjs'),
            ],
            langs: [],
            engine: createJavaScriptRegexEngine(),
        }),
    );

    return highlighter;
}

function languageOf(code: HTMLElement): string | null {
    const match = /language-([\w-]+)/.exec(code.className);

    return match ? match[1].toLowerCase() : null;
}

function addToolbar(
    pre: HTMLPreElement,
    code: HTMLElement,
    language: string | null,
): void {
    const wrapper = document.createElement('div');
    wrapper.className = 'code-block';

    const bar = document.createElement('div');
    bar.className = 'code-block-bar';

    const label = document.createElement('span');
    label.textContent = language ?? 'texte';

    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = 'Copier';
    button.addEventListener('click', () => {
        void navigator.clipboard.writeText(code.textContent ?? '').then(() => {
            button.textContent = 'Copié';
            window.setTimeout(() => (button.textContent = 'Copier'), 1800);
        });
    });

    bar.append(label, button);
    pre.replaceWith(wrapper);
    wrapper.append(bar, pre);
}

/** À appeler après chaque rendu du HTML : les blocs déjà traités sont ignorés. */
export function enhanceCodeBlocks(root: HTMLElement): void {
    const blocks = Array.from(
        root.querySelectorAll<HTMLElement>('pre > code'),
    ).filter((code) => !code.closest('.code-block'));

    for (const code of blocks) {
        const pre = code.parentElement as HTMLPreElement;
        const language = languageOf(code);
        addToolbar(pre, code, language);

        const load = language ? languages[language] : undefined;

        if (!load) {
            continue;
        }

        void getHighlighter()
            .then(async (shiki) => {
                const grammar = (await load()).default;
                await shiki.loadLanguage(grammar);
                const name = Array.isArray(grammar)
                    ? grammar.at(-1)?.name
                    : undefined;
                const html = shiki.codeToHtml(code.textContent ?? '', {
                    lang: name ?? language ?? 'text',
                    themes: { light: 'github-light', dark: 'github-dark' },
                    defaultColor: false,
                });
                const template = document.createElement('template');
                template.innerHTML = html;
                const highlighted = template.content.querySelector('pre');

                if (highlighted && pre.isConnected) {
                    pre.replaceWith(highlighted);
                }
            })
            .catch(() => {
                // La coloration est un plus : en cas d'échec, le code reste lisible tel quel.
            });
    }
}
