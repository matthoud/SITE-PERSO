import { Head, Link, useForm } from '@inertiajs/react';
import { ExternalLink, History, Trash2 } from 'lucide-react';
import { useEffect } from 'react';
import DocAttachments from '@/components/admin/doc-attachments';
import type { Attachment } from '@/components/admin/doc-attachments';
import ConfirmAction from '@/components/admin/confirm-action';
import Field, { controlClass } from '@/components/admin/field';
import MarkdownEditor from '@/components/admin/markdown-editor';
import PageHeader from '@/components/admin/page-header';
import { publicationTone } from '@/components/admin/publication';
import TagInput from '@/components/admin/tag-input';
import { StatusLabel } from '@/components/portal/status';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatSince } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Labelled } from '@/types';

type DocData = {
    title: string;
    slug: string;
    category_id: number | '';
    excerpt: string;
    body_md: string;
    visibility: string;
    status: string;
    published_at: string;
    tags: string[];
    seo_title: string;
    seo_description: string;
};

type Props = {
    doc:
        | (Record<keyof DocData, unknown> & {
              id: number;
              state: Labelled;
              public_url: string | null;
              updated_at: string | null;
          })
        | null;
    attachments: Attachment[];
    accept: string;
    revisions: {
        id: number;
        title: string;
        author: string | null;
        created_at: string;
        restore_url: string;
    }[];
    categories: { id: number; name: string; depth: number }[];
    tag_suggestions: string[];
    statuses: Labelled[];
    visibilities: Labelled[];
};

const text = (value: unknown): string =>
    typeof value === 'string' ? value : '';

export default function AdminDocForm({
    doc,
    attachments,
    accept,
    revisions,
    categories,
    tag_suggestions,
    statuses,
    visibilities,
}: Props) {
    const form = useForm<DocData>({
        title: text(doc?.title),
        slug: text(doc?.slug),
        category_id:
            typeof doc?.category_id === 'number' ? doc.category_id : '',
        excerpt: text(doc?.excerpt),
        body_md: text(doc?.body_md),
        visibility: text(doc?.visibility) || 'public',
        status: text(doc?.status) || 'draft',
        published_at: text(doc?.published_at),
        tags: Array.isArray(doc?.tags) ? (doc.tags as string[]) : [],
        seo_title: text(doc?.seo_title),
        seo_description: text(doc?.seo_description),
    });
    const { data, setData, errors, processing, isDirty } = form;

    const submit = () => {
        form.transform((values) => ({
            ...values,
            category_id: values.category_id === '' ? null : values.category_id,
        }));

        if (doc) {
            form.put(`/admin/docs/${doc.id}`, { preserveScroll: true });
        } else {
            form.post('/admin/docs');
        }
    };

    // Ctrl+S / Cmd+S enregistre ; quitter la page avec des modifications non enregistrées demande confirmation.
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

    const title = doc ? 'Modifier la documentation' : 'Nouvelle documentation';

    return (
        <>
            <Head title={doc ? text(doc.title) : title} />
            <form
                className="flex flex-col gap-6 p-4 md:p-6"
                onSubmit={(event) => {
                    event.preventDefault();
                    submit();
                }}
            >
                <PageHeader
                    title={title}
                    description={
                        doc?.updated_at ? (
                            <span className="inline-flex flex-wrap items-center gap-3">
                                <StatusLabel
                                    tone={publicationTone[doc.state.value]}
                                >
                                    {doc.state.label}
                                </StatusLabel>
                                <span>
                                    enregistrée il y a{' '}
                                    {formatSince(doc.updated_at)}
                                </span>
                            </span>
                        ) : (
                            'Rédigée en Markdown ; l’aperçu montre le rendu exact de la page publique.'
                        )
                    }
                    actions={
                        <>
                            {doc?.public_url && (
                                <Button asChild variant="outline">
                                    <a
                                        href={doc.public_url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <ExternalLink aria-hidden />
                                        Voir sur le site
                                    </a>
                                </Button>
                            )}
                            <Button type="submit" disabled={processing}>
                                {processing && <Spinner />}
                                Enregistrer
                            </Button>
                        </>
                    }
                />

                <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
                    <div className="flex min-w-0 flex-col gap-5">
                        <Field id="title" label="Titre" error={errors.title}>
                            <Input
                                id="title"
                                value={data.title}
                                onChange={(e) =>
                                    setData('title', e.target.value)
                                }
                                required
                                maxLength={255}
                                aria-invalid={!!errors.title}
                            />
                        </Field>
                        <Field
                            id="excerpt"
                            label="Résumé"
                            error={errors.excerpt}
                            hint="Une ou deux phrases, affichées dans les listes et les résultats de recherche."
                        >
                            <textarea
                                id="excerpt"
                                rows={2}
                                maxLength={500}
                                value={data.excerpt}
                                onChange={(e) =>
                                    setData('excerpt', e.target.value)
                                }
                                className={controlClass}
                                aria-invalid={!!errors.excerpt}
                            />
                        </Field>
                        <div className="grid gap-2">
                            <label
                                htmlFor="body_md-content"
                                className="text-sm leading-none font-medium"
                            >
                                Contenu
                            </label>
                            <MarkdownEditor
                                key={
                                    doc ? `${doc.id}-${doc.updated_at}` : 'new'
                                }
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
                    </div>

                    <aside className="flex flex-col gap-5">
                        <section className="flex flex-col gap-4 rounded-xl border border-border bg-card p-4">
                            <h2 className="m-0 font-sans text-sm font-medium">
                                Publication
                            </h2>
                            <Field
                                id="status"
                                label="Statut"
                                error={errors.status}
                            >
                                <select
                                    id="status"
                                    value={data.status}
                                    onChange={(e) =>
                                        setData('status', e.target.value)
                                    }
                                    className={controlClass}
                                >
                                    {statuses.map((s) => (
                                        <option key={s.value} value={s.value}>
                                            {s.label}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                            {data.status === 'published' && (
                                <Field
                                    id="published_at"
                                    label="Date de publication"
                                    error={errors.published_at}
                                    hint="Vide : maintenant. Une date future programme la publication."
                                >
                                    <Input
                                        id="published_at"
                                        type="datetime-local"
                                        value={data.published_at}
                                        onChange={(e) =>
                                            setData(
                                                'published_at',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                            )}
                            <fieldset className="m-0 grid gap-2 border-0 p-0">
                                <legend className="mb-2 text-sm font-medium">
                                    Visibilité
                                </legend>
                                {visibilities.map((v) => (
                                    <label
                                        key={v.value}
                                        className="flex items-start gap-2 text-sm"
                                    >
                                        <input
                                            type="radio"
                                            name="visibility"
                                            value={v.value}
                                            checked={
                                                data.visibility === v.value
                                            }
                                            onChange={() =>
                                                setData('visibility', v.value)
                                            }
                                            className="mt-1 accent-primary"
                                        />
                                        <span>
                                            {v.label}
                                            <span className="block text-xs text-muted-foreground">
                                                {v.value === 'private'
                                                    ? 'Visible par toi seul, jamais indexée.'
                                                    : 'Visible par tous les visiteurs.'}
                                            </span>
                                        </span>
                                    </label>
                                ))}
                            </fieldset>
                        </section>

                        <section className="flex flex-col gap-4 rounded-xl border border-border bg-card p-4">
                            <h2 className="m-0 font-sans text-sm font-medium">
                                Classement
                            </h2>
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
                                    <option value="">
                                        Sans catégorie (Général)
                                    </option>
                                    {categories.map((c) => (
                                        <option key={c.id} value={String(c.id)}>
                                            {'— '.repeat(c.depth)}
                                            {c.name}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                            <Field
                                id="tags"
                                label="Mots-clés"
                                error={
                                    errors.tags ??
                                    Object.entries(errors).find(([k]) =>
                                        k.startsWith('tags.'),
                                    )?.[1]
                                }
                            >
                                <TagInput
                                    id="tags"
                                    value={data.tags}
                                    onChange={(tags) => setData('tags', tags)}
                                    suggestions={tag_suggestions}
                                />
                            </Field>
                            <Field
                                id="slug"
                                label="Adresse"
                                error={errors.slug}
                                hint={
                                    doc
                                        ? 'Changer l’adresse casse les liens déjà partagés.'
                                        : 'Vide : calculée à partir du titre.'
                                }
                            >
                                <Input
                                    id="slug"
                                    value={data.slug}
                                    onChange={(e) =>
                                        setData('slug', e.target.value)
                                    }
                                    placeholder="creer-un-conteneur"
                                    className="font-mono"
                                    aria-invalid={!!errors.slug}
                                />
                            </Field>
                        </section>

                        <details
                            className="group rounded-xl border border-border bg-card p-4"
                            open={
                                !!errors.seo_title || !!errors.seo_description
                            }
                        >
                            <summary className="cursor-pointer text-sm font-medium">
                                Moteurs de recherche
                            </summary>
                            <div className="mt-4 flex flex-col gap-4">
                                <Field
                                    id="seo_title"
                                    label="Titre"
                                    error={errors.seo_title}
                                    hint="Vide : le titre de la documentation."
                                >
                                    <Input
                                        id="seo_title"
                                        value={data.seo_title}
                                        onChange={(e) =>
                                            setData('seo_title', e.target.value)
                                        }
                                        maxLength={255}
                                    />
                                </Field>
                                <Field
                                    id="seo_description"
                                    label="Description"
                                    error={errors.seo_description}
                                    hint="Vide : le résumé."
                                >
                                    <textarea
                                        id="seo_description"
                                        rows={3}
                                        maxLength={320}
                                        value={data.seo_description}
                                        onChange={(e) =>
                                            setData(
                                                'seo_description',
                                                e.target.value,
                                            )
                                        }
                                        className={controlClass}
                                    />
                                </Field>
                            </div>
                        </details>

                        {doc && revisions.length > 0 && (
                            <section
                                aria-labelledby="versions"
                                className="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                            >
                                <h2
                                    id="versions"
                                    className="m-0 flex items-center gap-2 font-sans text-sm font-medium"
                                >
                                    <History className="size-4" aria-hidden />
                                    Versions précédentes
                                </h2>
                                <ul className="m-0 flex list-none flex-col gap-2 p-0 text-sm">
                                    {revisions.map((revision) => (
                                        <li
                                            key={revision.id}
                                            className="flex items-center gap-2"
                                        >
                                            <span className="min-w-0 flex-1">
                                                <span className="block truncate">
                                                    {revision.title}
                                                </span>
                                                <span className="font-mono text-xs text-muted-foreground">
                                                    il y a{' '}
                                                    {formatSince(
                                                        revision.created_at,
                                                    )}
                                                    {revision.author &&
                                                        ` · ${revision.author}`}
                                                </span>
                                            </span>
                                            <ConfirmAction
                                                trigger={
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                    >
                                                        Restaurer
                                                    </Button>
                                                }
                                                title="Restaurer cette version ?"
                                                description="Le titre et le contenu actuels seront conservés dans l'historique avant d'être remplacés."
                                                confirmLabel="Restaurer"
                                                href={revision.restore_url}
                                                method="post"
                                                destructive={false}
                                            />
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}

                        {doc && (
                            <ConfirmAction
                                trigger={
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        className={cn(
                                            'justify-start text-red-600 hover:text-red-600 dark:text-red-400',
                                        )}
                                    >
                                        <Trash2 aria-hidden />
                                        Supprimer la documentation
                                    </Button>
                                }
                                title="Supprimer cette documentation ?"
                                description="Elle disparaît du site et de l'administration. Elle reste conservée en base (suppression réversible), mais aucun écran ne permet encore de la récupérer."
                                confirmLabel="Supprimer"
                                href={`/admin/docs/${doc.id}`}
                            />
                        )}
                    </aside>
                </div>

                <p className="m-0 text-xs text-muted-foreground">
                    Astuce :{' '}
                    <kbd className="rounded border border-border px-1 font-mono">
                        Ctrl
                    </kbd>{' '}
                    +{' '}
                    <kbd className="rounded border border-border px-1 font-mono">
                        S
                    </kbd>{' '}
                    enregistre.{' '}
                    <Link
                        href="/admin/docs"
                        className="underline-offset-2 hover:underline"
                    >
                        Retour à la liste
                    </Link>
                </p>
            </form>
            {doc && (
                <div className="px-4 pb-6 md:px-6">
                    <DocAttachments
                        docId={doc.id}
                        attachments={attachments}
                        accept={accept}
                    />
                </div>
            )}
        </>
    );
}

AdminDocForm.layout = {
    breadcrumbs: [
        { title: 'Tableau de bord', href: '/espace' },
        { title: 'Documentations', href: '/admin/docs' },
    ],
};
