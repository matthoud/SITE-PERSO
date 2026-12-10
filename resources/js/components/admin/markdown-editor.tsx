import { markdown } from '@codemirror/lang-markdown';
import { EditorView, minimalSetup } from 'codemirror';
import { useEffect, useRef, useState } from 'react';
import Prose from '@/components/portal/prose';
import { postJson } from '@/lib/http';
import { cn } from '@/lib/utils';

const theme = EditorView.theme({
    '&': {
        height: '100%',
        fontSize: '13.5px',
        backgroundColor: 'transparent',
        color: 'var(--foreground)',
    },
    '&.cm-focused': { outline: 'none' },
    '.cm-scroller': {
        fontFamily: 'var(--font-mono)',
        lineHeight: '1.65',
        overflow: 'auto',
    },
    '.cm-content': { padding: '14px 16px', caretColor: 'var(--primary)' },
    '.cm-cursor': { borderLeftColor: 'var(--primary)' },
    '&.cm-focused .cm-selectionBackground, .cm-selectionBackground, ::selection':
        {
            backgroundColor:
                'color-mix(in oklab, var(--primary) 25%, transparent) !important',
        },
    '.cm-activeLine': { backgroundColor: 'transparent' },
});

/**
 * Éditeur Markdown (CodeMirror 6) avec aperçu. L'aperçu est rendu par le
 * serveur avec le même moteur que la page publique : ce qui s'affiche ici
 * est exactement ce qui sera publié.
 */
export default function MarkdownEditor({
    id,
    value,
    onChange,
    previewUrl,
    invalid,
    label,
    compact = false,
}: {
    id: string;
    value: string;
    onChange: (value: string) => void;
    previewUrl: string;
    invalid?: boolean;
    label: string;
    /** Hauteur réduite, pour un texte court (objectifs, notes). */
    compact?: boolean;
}) {
    const host = useRef<HTMLDivElement>(null);
    const view = useRef<EditorView | null>(null);
    const onChangeRef = useRef(onChange);
    const [tab, setTab] = useState<'write' | 'preview'>('write');
    const [html, setHtml] = useState<string | null>(null);
    const [previewState, setPreviewState] = useState<
        'idle' | 'loading' | 'error'
    >('idle');

    useEffect(() => {
        onChangeRef.current = onChange;
    }, [onChange]);

    // Création unique de l'éditeur ; le contenu initial vient de value.
    useEffect(() => {
        if (!host.current) {
            return;
        }

        const editor = new EditorView({
            doc: value,
            parent: host.current,
            extensions: [
                minimalSetup,
                markdown(),
                EditorView.lineWrapping,
                theme,
                EditorView.contentAttributes.of({
                    'aria-label': label,
                    id: `${id}-content`,
                }),
                EditorView.updateListener.of((update) => {
                    if (update.docChanged) {
                        onChangeRef.current(update.state.doc.toString());
                    }
                }),
            ],
        });
        view.current = editor;

        return () => {
            editor.destroy();
            view.current = null;
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    // Valeur remplacée de l'extérieur (restauration d'une version) : on recopie dans l'éditeur.
    useEffect(() => {
        const editor = view.current;

        if (editor && editor.state.doc.toString() !== value) {
            editor.dispatch({
                changes: {
                    from: 0,
                    to: editor.state.doc.length,
                    insert: value,
                },
            });
        }
    }, [value]);

    // Aperçu : rendu par le serveur 300 ms après la dernière frappe.
    useEffect(() => {
        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            setPreviewState('loading');
            postJson<{ html: string | null }>(
                previewUrl,
                { markdown: value },
                controller.signal,
            )
                .then((data) => {
                    setHtml(data.html);
                    setPreviewState('idle');
                })
                .catch((error: unknown) => {
                    if (
                        !(
                            error instanceof DOMException &&
                            error.name === 'AbortError'
                        )
                    ) {
                        setPreviewState('error');
                    }
                });
        }, 300);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [value, previewUrl]);

    const tabClass = (active: boolean) =>
        cn(
            'rounded-md px-3 py-1.5 text-sm',
            active
                ? 'bg-surface-2 text-foreground'
                : 'text-muted-foreground hover:text-foreground',
        );

    return (
        <div
            className={cn(
                'overflow-hidden rounded-lg border bg-card',
                invalid ? 'border-destructive' : 'border-input',
            )}
        >
            <div className="flex items-center justify-between gap-2 border-b border-separator px-2 py-1.5">
                <div
                    role="tablist"
                    aria-label="Mode d'affichage"
                    className="flex gap-1 lg:hidden"
                >
                    <button
                        type="button"
                        role="tab"
                        aria-selected={tab === 'write'}
                        className={tabClass(tab === 'write')}
                        onClick={() => setTab('write')}
                    >
                        Écrire
                    </button>
                    <button
                        type="button"
                        role="tab"
                        aria-selected={tab === 'preview'}
                        className={tabClass(tab === 'preview')}
                        onClick={() => setTab('preview')}
                    >
                        Aperçu
                    </button>
                </div>
                <span className="hidden px-2 font-mono text-xs text-muted-foreground lg:inline">
                    Markdown
                </span>
                <span
                    className="px-2 font-mono text-xs text-muted-foreground"
                    aria-live="polite"
                >
                    {previewState === 'loading'
                        ? 'aperçu…'
                        : previewState === 'error'
                          ? 'aperçu indisponible'
                          : ''}
                </span>
            </div>
            <div className="grid lg:grid-cols-2">
                <div
                    ref={host}
                    className={cn(
                        compact ? 'min-h-[180px]' : 'min-h-[420px]',
                        'lg:max-h-[70vh] lg:border-r lg:border-separator',
                        tab === 'preview' && 'hidden lg:block',
                    )}
                />
                <div
                    className={cn(
                        compact ? 'min-h-[180px]' : 'min-h-[420px]',
                        'overflow-auto px-5 py-4 lg:max-h-[70vh]',
                        tab === 'write' && 'hidden lg:block',
                    )}
                >
                    {html ? (
                        <Prose html={html} />
                    ) : (
                        <p className="m-0 text-sm text-muted-foreground">
                            L'aperçu s'affiche ici.
                        </p>
                    )}
                </div>
            </div>
        </div>
    );
}
