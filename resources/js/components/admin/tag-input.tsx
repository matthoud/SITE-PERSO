import { X } from 'lucide-react';
import { useId, useState } from 'react';
import { controlClass } from '@/components/admin/field';
import { cn } from '@/lib/utils';

/** Saisie de mots-clés : Entrée ou virgule pour ajouter, suggestions des mots-clés existants. */
export default function TagInput({
    id,
    value,
    onChange,
    suggestions,
    max = 20,
    invalid,
}: {
    id: string;
    value: string[];
    onChange: (tags: string[]) => void;
    suggestions: string[];
    max?: number;
    invalid?: boolean;
}) {
    const [draft, setDraft] = useState('');
    const listId = useId();

    const add = (raw: string) => {
        const tag = raw.trim().replace(/,$/, '').trim();

        if (
            tag === '' ||
            value.length >= max ||
            value.some((t) => t.toLowerCase() === tag.toLowerCase())
        ) {
            setDraft('');

            return;
        }

        onChange([...value, tag]);
        setDraft('');
    };

    return (
        <div
            className={cn(
                controlClass,
                'flex flex-wrap items-center gap-1.5 py-1.5',
            )}
            aria-invalid={invalid || undefined}
        >
            {value.map((tag) => (
                <span
                    key={tag}
                    className="inline-flex items-center gap-1 rounded-md bg-surface-2 py-0.5 pr-1 pl-2 font-mono text-xs"
                >
                    {tag}
                    <button
                        type="button"
                        onClick={() => onChange(value.filter((t) => t !== tag))}
                        className="rounded p-0.5 text-muted-foreground hover:text-foreground"
                        aria-label={`Retirer le mot-clé ${tag}`}
                    >
                        <X className="size-3" aria-hidden />
                    </button>
                </span>
            ))}
            <input
                id={id}
                list={listId}
                value={draft}
                onChange={(event) => {
                    const next = event.target.value;

                    if (next.endsWith(',')) {
                        add(next);
                    } else {
                        setDraft(next);
                    }
                }}
                onKeyDown={(event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        add(draft);
                    } else if (
                        event.key === 'Backspace' &&
                        draft === '' &&
                        value.length > 0
                    ) {
                        onChange(value.slice(0, -1));
                    }
                }}
                onBlur={() => add(draft)}
                placeholder={value.length === 0 ? 'Proxmox, Debian…' : ''}
                className="min-w-24 flex-1 bg-transparent py-0.5 text-sm outline-none"
            />
            <datalist id={listId}>
                {suggestions
                    .filter((s) => !value.includes(s))
                    .map((s) => (
                        <option key={s} value={s} />
                    ))}
            </datalist>
        </div>
    );
}
