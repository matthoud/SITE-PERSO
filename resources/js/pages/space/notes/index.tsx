import { Head, Link, router } from '@inertiajs/react';
import { Pin, PinOff, Plus, Tags } from 'lucide-react';
import { useState } from 'react';
import Field, { controlClass } from '@/components/admin/field';
import PageHeader from '@/components/admin/page-header';
import Pagination from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatSince } from '@/lib/format';
import { cn } from '@/lib/utils';

type NoteRow = {
    id: number;
    title: string;
    excerpt: string;
    category: string | null;
    is_pinned: boolean;
    updated_at: string | null;
};

type Filters = { q: string; category: string };

type Props = {
    notes: Paginated<NoteRow>;
    filters: Filters;
    categories: { id: number; name: string; depth: number }[];
};

export default function NotesIndex({ notes, filters, categories }: Props) {
    const [form, setForm] = useState<Filters>(filters);

    const apply = (next: Filters) => {
        setForm(next);
        router.get(
            '/espace/notes',
            Object.fromEntries(
                Object.entries(next).filter(([, value]) => value !== ''),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const filtered = filters.q !== '' || filters.category !== '';

    return (
        <>
            <Head title="Notes" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Notes"
                    description="Notes personnelles en Markdown. Elles ne sont visibles que par toi et n’apparaissent nulle part sur le site public."
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <Link href="/admin/categories/note">
                                    <Tags aria-hidden />
                                    Catégories
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link href="/espace/notes/nouvelle">
                                    <Plus aria-hidden />
                                    Nouvelle note
                                </Link>
                            </Button>
                        </>
                    }
                />

                <div className="flex flex-wrap items-end gap-3">
                    <Field
                        id="q"
                        label="Rechercher"
                        className="min-w-56 flex-1"
                    >
                        <Input
                            id="q"
                            type="search"
                            value={form.q}
                            placeholder="Titre ou contenu"
                            onChange={(e) =>
                                apply({ ...form, q: e.target.value })
                            }
                        />
                    </Field>
                    <Field id="category" label="Catégorie">
                        <select
                            id="category"
                            value={form.category}
                            onChange={(e) =>
                                apply({ ...form, category: e.target.value })
                            }
                            className={controlClass}
                        >
                            <option value="">Toutes</option>
                            <option value="aucune">Sans catégorie</option>
                            {categories.map((c) => (
                                <option key={c.id} value={String(c.id)}>
                                    {'  '.repeat(c.depth)}
                                    {c.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                </div>

                {notes.data.length === 0 ? (
                    <p className="m-0 text-sm text-muted-foreground">
                        {filtered
                            ? 'Aucune note pour cette recherche.'
                            : 'Aucune note pour l’instant.'}
                    </p>
                ) : (
                    <ul className="m-0 grid list-none grid-cols-1 gap-4 p-0 md:grid-cols-2 xl:grid-cols-3">
                        {notes.data.map((note) => (
                            <li
                                key={note.id}
                                className={cn(
                                    'flex flex-col gap-2 rounded-xl border bg-card p-4',
                                    note.is_pinned
                                        ? 'border-primary/50'
                                        : 'border-border',
                                )}
                            >
                                <div className="flex items-start gap-2">
                                    <Link
                                        href={`/espace/notes/${note.id}`}
                                        className="min-w-0 flex-1 font-medium underline-offset-2 hover:underline"
                                    >
                                        {note.title}
                                    </Link>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() =>
                                            router.post(
                                                `/espace/notes/${note.id}/epingler`,
                                                {},
                                                { preserveScroll: true },
                                            )
                                        }
                                        aria-label={
                                            note.is_pinned
                                                ? `Détacher ${note.title}`
                                                : `Épingler ${note.title}`
                                        }
                                        aria-pressed={note.is_pinned}
                                        title={
                                            note.is_pinned
                                                ? 'Détacher'
                                                : 'Épingler en haut de la liste'
                                        }
                                    >
                                        {note.is_pinned ? (
                                            <PinOff aria-hidden />
                                        ) : (
                                            <Pin aria-hidden />
                                        )}
                                    </Button>
                                </div>
                                {note.excerpt && (
                                    <p className="m-0 line-clamp-3 text-sm text-muted-foreground">
                                        {note.excerpt}
                                    </p>
                                )}
                                <div className="mt-auto flex flex-wrap gap-x-2 font-mono text-xs text-muted-foreground">
                                    {note.is_pinned && <span>épinglée ·</span>}
                                    {note.category && (
                                        <span>{note.category} ·</span>
                                    )}
                                    {note.updated_at && (
                                        <span>
                                            modifiée il y a{' '}
                                            {formatSince(note.updated_at)}
                                        </span>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
                <Pagination page={notes} />
            </div>
        </>
    );
}

NotesIndex.layout = {
    breadcrumbs: [
        { title: 'Tableau de bord', href: '/espace' },
        { title: 'Notes', href: '/espace/notes' },
    ],
};
