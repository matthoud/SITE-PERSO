import { Head, Link, useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { useEffect } from 'react';
import ConfirmAction from '@/components/admin/confirm-action';
import Field, { controlClass } from '@/components/admin/field';
import MarkdownEditor from '@/components/admin/markdown-editor';
import PageHeader from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatSince } from '@/lib/format';

type NoteModel = {
    id: number;
    title: string;
    category_id: number | null;
    body_md: string | null;
    is_pinned: boolean;
    updated_at: string | null;
};

type Props = {
    note: NoteModel | null;
    categories: { id: number; name: string; depth: number }[];
};

export default function NoteForm({ note, categories }: Props) {
    const form = useForm({
        title: note?.title ?? '',
        category_id: note?.category_id ?? ('' as number | ''),
        body_md: note?.body_md ?? '',
        is_pinned: note?.is_pinned ?? false,
    });
    const { data, setData, errors, processing, isDirty } = form;

    const submit = () => {
        form.transform((values) => ({
            ...values,
            category_id: values.category_id === '' ? null : values.category_id,
        }));

        if (note) {
            form.put(`/espace/notes/${note.id}`, { preserveScroll: true });
        } else {
            form.post('/espace/notes');
        }
    };

    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if (
                (event.ctrlKey || event.metaKey) &&
                event.key.toLowerCase() === 's'
            ) {
                event.preventDefault();
                submit();
            }
        };
        const onLeave = (event: BeforeUnloadEvent) => {
            if (isDirty) {
                event.preventDefault();
            }
        };
        window.addEventListener('keydown', onKey);
        window.addEventListener('beforeunload', onLeave);

        return () => {
            window.removeEventListener('keydown', onKey);
            window.removeEventListener('beforeunload', onLeave);
        };
    });

    return (
        <>
            <Head title={note?.title ?? 'Nouvelle note'} />
            <form
                className="flex flex-col gap-6 p-4 md:p-6"
                onSubmit={(event) => {
                    event.preventDefault();
                    submit();
                }}
            >
                <PageHeader
                    title={note ? 'Modifier la note' : 'Nouvelle note'}
                    description={
                        note?.updated_at
                            ? `Enregistrée il y a ${formatSince(note.updated_at)}. Visible par toi seul.`
                            : 'Visible par toi seul.'
                    }
                    actions={
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />}
                            Enregistrer
                        </Button>
                    }
                />

                <div className="grid items-start gap-4 md:grid-cols-3">
                    <Field
                        id="title"
                        label="Titre"
                        error={errors.title}
                        className="md:col-span-2"
                    >
                        <Input
                            id="title"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            required
                            maxLength={255}
                            aria-invalid={!!errors.title}
                        />
                    </Field>
                    <Field
                        id="category_id"
                        label="Catégorie"
                        error={errors.category_id}
                    >
                        <select
                            id="category_id"
                            value={
                                data.category_id === ''
                                    ? ''
                                    : String(data.category_id)
                            }
                            onChange={(e) =>
                                setData(
                                    'category_id',
                                    e.target.value === ''
                                        ? ''
                                        : Number(e.target.value),
                                )
                            }
                            className={controlClass}
                        >
                            <option value="">Sans catégorie</option>
                            {categories.map((c) => (
                                <option key={c.id} value={String(c.id)}>
                                    {'  '.repeat(c.depth)}
                                    {c.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                </div>

                <div className="flex flex-col gap-2">
                    <MarkdownEditor
                        key={note?.updated_at ?? 'new'}
                        id="body_md"
                        label="Contenu en Markdown"
                        value={data.body_md}
                        onChange={(value) => setData('body_md', value)}
                        previewUrl="/admin/markdown/apercu"
                        invalid={!!errors.body_md}
                    />
                    {errors.body_md && (
                        <p className="m-0 text-sm text-red-600 dark:text-red-400">
                            {errors.body_md}
                        </p>
                    )}
                </div>

                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={data.is_pinned}
                        onChange={(e) => setData('is_pinned', e.target.checked)}
                        className="accent-primary"
                    />
                    Épingler en haut de la liste
                </label>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className="m-0 text-xs text-muted-foreground">
                        <kbd className="rounded border border-border px-1 font-mono">
                            Ctrl
                        </kbd>{' '}
                        +{' '}
                        <kbd className="rounded border border-border px-1 font-mono">
                            S
                        </kbd>{' '}
                        enregistre.{' '}
                        <Link
                            href="/espace/notes"
                            className="underline-offset-2 hover:underline"
                        >
                            Retour aux notes
                        </Link>
                    </p>
                    {note && (
                        <ConfirmAction
                            trigger={
                                <Button
                                    type="button"
                                    variant="ghost"
                                    className="text-red-600 hover:text-red-600 dark:text-red-400"
                                >
                                    <Trash2 aria-hidden />
                                    Supprimer la note
                                </Button>
                            }
                            title="Supprimer cette note ?"
                            description="Elle disparaît de la liste. Elle reste conservée en base (suppression réversible), mais aucun écran ne permet encore de la récupérer."
                            confirmLabel="Supprimer"
                            href={`/espace/notes/${note.id}`}
                        />
                    )}
                </div>
            </form>
        </>
    );
}

NoteForm.layout = {
    breadcrumbs: [
        { title: 'Tableau de bord', href: '/espace' },
        { title: 'Notes', href: '/espace/notes' },
    ],
};
