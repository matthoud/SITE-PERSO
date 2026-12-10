import { Head, Link, useForm } from '@inertiajs/react';
import { ExternalLink, Lock, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import ConfirmAction from '@/components/admin/confirm-action';
import Field, { controlClass } from '@/components/admin/field';
import MarkdownEditor from '@/components/admin/markdown-editor';
import PageHeader from '@/components/admin/page-header';
import ProjectUpdates from '@/components/admin/project-updates';
import type { ProjectUpdateRow } from '@/components/admin/project-updates';
import { publicationTone } from '@/components/admin/publication';
import TagInput from '@/components/admin/tag-input';
import { StatusLabel } from '@/components/portal/status';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatSince } from '@/lib/format';
import type { Labelled } from '@/types';

type ProjectData = {
    name: string;
    slug: string;
    category_id: number | '';
    summary: string;
    description: string;
    objectives: string;
    state: string;
    started_at: string;
    last_update_at: string;
    repository_url: string;
    demo_url: string;
    github_repository_id: number | '';
    is_featured: boolean;
    status: string;
    published_at: string;
    position: string;
    technologies: string[];
    documentation_ids: number[];
    seo_title: string;
    seo_description: string;
};

type Props = {
    project:
        | (Record<keyof ProjectData, unknown> & {
              id: number;
              publication: Labelled;
              public_url: string | null;
              updated_at: string | null;
          })
        | null;
    updates: ProjectUpdateRow[];
    categories: { id: number; name: string; depth: number }[];
    states: Labelled[];
    statuses: Labelled[];
    technology_suggestions: string[];
    documentations: {
        id: number;
        title: string;
        is_private: boolean;
        is_published: boolean;
    }[];
    repositories: { id: number; full_name: string; is_archived: boolean }[];
};

const text = (value: unknown): string =>
    typeof value === 'string' ? value : '';

const idOrEmpty = (value: unknown): number | '' =>
    typeof value === 'number' ? value : '';

const panel = 'flex flex-col gap-4 rounded-xl border border-border bg-card p-4';
const panelTitle = 'm-0 font-sans text-sm font-medium';
const errorText = 'm-0 text-sm text-red-600 dark:text-red-400';

export default function AdminProjectForm({
    project,
    updates,
    categories,
    states,
    statuses,
    technology_suggestions,
    documentations,
    repositories,
}: Props) {
    const form = useForm<ProjectData>({
        name: text(project?.name),
        slug: text(project?.slug),
        category_id: idOrEmpty(project?.category_id),
        summary: text(project?.summary),
        description: text(project?.description),
        objectives: text(project?.objectives),
        state: text(project?.state) || 'development',
        started_at: text(project?.started_at),
        last_update_at: text(project?.last_update_at),
        repository_url: text(project?.repository_url),
        demo_url: text(project?.demo_url),
        github_repository_id: idOrEmpty(project?.github_repository_id),
        is_featured: project?.is_featured === true,
        status: text(project?.status) || 'draft',
        published_at: text(project?.published_at),
        position:
            typeof project?.position === 'number'
                ? String(project.position)
                : '',
        technologies: Array.isArray(project?.technologies)
            ? (project.technologies as string[])
            : [],
        documentation_ids: Array.isArray(project?.documentation_ids)
            ? (project.documentation_ids as number[])
            : [],
        seo_title: text(project?.seo_title),
        seo_description: text(project?.seo_description),
    });
    const { data, setData, errors, processing, isDirty } = form;
    const [docFilter, setDocFilter] = useState('');

    const submit = () => {
        form.transform((values) => ({
            ...values,
            category_id: values.category_id === '' ? null : values.category_id,
            github_repository_id:
                values.github_repository_id === ''
                    ? null
                    : values.github_repository_id,
            position: values.position === '' ? null : Number(values.position),
        }));

        if (project) {
            form.put(`/admin/projets/${project.id}`, { preserveScroll: true });
        } else {
            form.post('/admin/projets');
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

    const toggleDoc = (id: number, checked: boolean) =>
        setData(
            'documentation_ids',
            checked
                ? [...data.documentation_ids, id]
                : data.documentation_ids.filter((d) => d !== id),
        );

    const needle = docFilter.trim().toLowerCase();
    const visibleDocs = documentations.filter(
        (doc) =>
            data.documentation_ids.includes(doc.id) ||
            doc.title.toLowerCase().includes(needle),
    );

    const firstError = (prefix: string): string | undefined =>
        Object.entries(errors).find(([key]) => key.startsWith(prefix))?.[1];

    const title = project ? 'Modifier le projet' : 'Nouveau projet';
    const editorKey = project ? `${project.id}-${project.updated_at}` : 'new';

    return (
        <>
            <Head title={project ? text(project.name) : title} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <form
                    className="flex flex-col gap-6"
                    onSubmit={(event) => {
                        event.preventDefault();
                        submit();
                    }}
                >
                    <PageHeader
                        title={title}
                        description={
                            project?.updated_at ? (
                                <span className="inline-flex flex-wrap items-center gap-3">
                                    <StatusLabel
                                        tone={
                                            publicationTone[
                                                project.publication.value
                                            ]
                                        }
                                    >
                                        {project.publication.label}
                                    </StatusLabel>
                                    <span>
                                        enregistré il y a{' '}
                                        {formatSince(project.updated_at)}
                                    </span>
                                </span>
                            ) : (
                                'La fiche n’apparaît sur le site qu’une fois publiée.'
                            )
                        }
                        actions={
                            <>
                                {project?.public_url && (
                                    <Button asChild variant="outline">
                                        <a
                                            href={project.public_url}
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
                            <Field id="name" label="Nom" error={errors.name}>
                                <Input
                                    id="name"
                                    value={data.name}
                                    onChange={(e) =>
                                        setData('name', e.target.value)
                                    }
                                    required
                                    maxLength={255}
                                    aria-invalid={!!errors.name}
                                />
                            </Field>
                            <Field
                                id="summary"
                                label="Résumé"
                                error={errors.summary}
                                hint="Une ou deux phrases, affichées sur la carte du projet."
                            >
                                <textarea
                                    id="summary"
                                    rows={2}
                                    maxLength={500}
                                    value={data.summary}
                                    onChange={(e) =>
                                        setData('summary', e.target.value)
                                    }
                                    className={controlClass}
                                    aria-invalid={!!errors.summary}
                                />
                            </Field>
                            <div className="grid gap-2">
                                <label
                                    htmlFor="description-content"
                                    className="text-sm leading-none font-medium"
                                >
                                    Description
                                </label>
                                <MarkdownEditor
                                    key={`d-${editorKey}`}
                                    id="description"
                                    label="Description en Markdown"
                                    value={data.description}
                                    onChange={(value) =>
                                        setData('description', value)
                                    }
                                    previewUrl="/admin/markdown/apercu"
                                    invalid={!!errors.description}
                                />
                                {errors.description && (
                                    <p className={errorText}>
                                        {errors.description}
                                    </p>
                                )}
                            </div>
                            <div className="grid gap-2">
                                <label
                                    htmlFor="objectives-content"
                                    className="text-sm leading-none font-medium"
                                >
                                    Objectifs
                                </label>
                                <MarkdownEditor
                                    key={`o-${editorKey}`}
                                    id="objectives"
                                    compact
                                    label="Objectifs en Markdown"
                                    value={data.objectives}
                                    onChange={(value) =>
                                        setData('objectives', value)
                                    }
                                    previewUrl="/admin/markdown/apercu"
                                    invalid={!!errors.objectives}
                                />
                                {errors.objectives && (
                                    <p className={errorText}>
                                        {errors.objectives}
                                    </p>
                                )}
                            </div>

                            <section className={panel}>
                                <h2 className={panelTitle}>Liens</h2>
                                <div className="grid gap-4 md:grid-cols-2">
                                    <Field
                                        id="repository_url"
                                        label="Code source"
                                        error={errors.repository_url}
                                    >
                                        <Input
                                            id="repository_url"
                                            type="url"
                                            value={data.repository_url}
                                            onChange={(e) =>
                                                setData(
                                                    'repository_url',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="https://"
                                            aria-invalid={
                                                !!errors.repository_url
                                            }
                                        />
                                    </Field>
                                    <Field
                                        id="demo_url"
                                        label="Démonstration"
                                        error={errors.demo_url}
                                    >
                                        <Input
                                            id="demo_url"
                                            type="url"
                                            value={data.demo_url}
                                            onChange={(e) =>
                                                setData(
                                                    'demo_url',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="https://"
                                            aria-invalid={!!errors.demo_url}
                                        />
                                    </Field>
                                </div>
                                <Field
                                    id="github_repository_id"
                                    label="Dépôt GitHub"
                                    error={errors.github_repository_id}
                                    hint={
                                        repositories.length === 0
                                            ? 'Aucun dépôt synchronisé : lance la synchronisation depuis Administration → GitHub. Un dépôt lié remplacera le lien du code source.'
                                            : 'Seuls les dépôts publics synchronisés sont proposés. Un dépôt lié remplace le lien du code source.'
                                    }
                                >
                                    <select
                                        id="github_repository_id"
                                        value={
                                            data.github_repository_id === ''
                                                ? ''
                                                : String(
                                                      data.github_repository_id,
                                                  )
                                        }
                                        onChange={(e) =>
                                            setData(
                                                'github_repository_id',
                                                e.target.value === ''
                                                    ? ''
                                                    : Number(e.target.value),
                                            )
                                        }
                                        disabled={repositories.length === 0}
                                        className={controlClass}
                                    >
                                        <option value="">Aucun</option>
                                        {repositories.map((repo) => (
                                            <option
                                                key={repo.id}
                                                value={String(repo.id)}
                                            >
                                                {repo.full_name}
                                                {repo.is_archived
                                                    ? ' (archivé)'
                                                    : ''}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            </section>
                        </div>

                        <aside className="flex flex-col gap-5">
                            <section className={panel}>
                                <h2 className={panelTitle}>Publication</h2>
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
                                            <option
                                                key={s.value}
                                                value={s.value}
                                            >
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
                                <label className="flex items-start gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={data.is_featured}
                                        onChange={(e) =>
                                            setData(
                                                'is_featured',
                                                e.target.checked,
                                            )
                                        }
                                        className="mt-1 accent-primary"
                                    />
                                    <span>
                                        Mettre en avant
                                        <span className="block text-xs text-muted-foreground">
                                            Placé en tête de la liste des
                                            projets et proposé dans le bloc «
                                            Projets mis en avant » de l’accueil.
                                        </span>
                                    </span>
                                </label>
                                <Field
                                    id="position"
                                    label="Position"
                                    error={errors.position}
                                    hint="Les plus petites d’abord. Vide : à la fin."
                                >
                                    <Input
                                        id="position"
                                        type="number"
                                        min={0}
                                        value={data.position}
                                        onChange={(e) =>
                                            setData('position', e.target.value)
                                        }
                                    />
                                </Field>
                            </section>

                            <section className={panel}>
                                <h2 className={panelTitle}>Avancement</h2>
                                <Field
                                    id="state"
                                    label="État"
                                    error={errors.state}
                                >
                                    <select
                                        id="state"
                                        value={data.state}
                                        onChange={(e) =>
                                            setData('state', e.target.value)
                                        }
                                        className={controlClass}
                                    >
                                        {states.map((s) => (
                                            <option
                                                key={s.value}
                                                value={s.value}
                                            >
                                                {s.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field
                                    id="started_at"
                                    label="Début"
                                    error={errors.started_at}
                                >
                                    <Input
                                        id="started_at"
                                        type="date"
                                        value={data.started_at}
                                        onChange={(e) =>
                                            setData(
                                                'started_at',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    id="last_update_at"
                                    label="Dernière mise à jour"
                                    error={errors.last_update_at}
                                    hint="Avancée automatiquement quand une évolution paraît."
                                >
                                    <Input
                                        id="last_update_at"
                                        type="date"
                                        value={data.last_update_at}
                                        onChange={(e) =>
                                            setData(
                                                'last_update_at',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                            </section>

                            <section className={panel}>
                                <h2 className={panelTitle}>Classement</h2>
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
                                            <option
                                                key={c.id}
                                                value={String(c.id)}
                                            >
                                                {'— '.repeat(c.depth)}
                                                {c.name}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field
                                    id="technologies"
                                    label="Technologies"
                                    error={
                                        errors.technologies ??
                                        firstError('technologies.')
                                    }
                                    hint="Entrée ou virgule pour ajouter."
                                >
                                    <TagInput
                                        id="technologies"
                                        value={data.technologies}
                                        onChange={(list) =>
                                            setData('technologies', list)
                                        }
                                        suggestions={technology_suggestions}
                                        max={30}
                                    />
                                </Field>
                                <Field
                                    id="slug"
                                    label="Adresse"
                                    error={errors.slug}
                                    hint={
                                        project
                                            ? 'Changer l’adresse casse les liens déjà partagés.'
                                            : 'Vide : calculée à partir du nom.'
                                    }
                                >
                                    <Input
                                        id="slug"
                                        value={data.slug}
                                        onChange={(e) =>
                                            setData('slug', e.target.value)
                                        }
                                        placeholder="mon-projet"
                                        className="font-mono"
                                        aria-invalid={!!errors.slug}
                                    />
                                </Field>
                            </section>

                            <section className={panel}>
                                <h2 className={panelTitle}>
                                    Documentations liées
                                </h2>
                                {documentations.length === 0 ? (
                                    <p className="m-0 text-sm text-muted-foreground">
                                        Aucune documentation pour le moment.
                                    </p>
                                ) : (
                                    <>
                                        {documentations.length > 8 && (
                                            <>
                                                <label
                                                    htmlFor="doc-filter"
                                                    className="sr-only"
                                                >
                                                    Filtrer les documentations
                                                </label>
                                                <Input
                                                    id="doc-filter"
                                                    type="search"
                                                    value={docFilter}
                                                    onChange={(e) =>
                                                        setDocFilter(
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder="Filtrer…"
                                                />
                                            </>
                                        )}
                                        <ul className="m-0 flex max-h-64 list-none flex-col gap-2 overflow-y-auto p-0">
                                            {visibleDocs.map((doc) => (
                                                <li key={doc.id}>
                                                    <label className="flex items-start gap-2 text-sm">
                                                        <input
                                                            type="checkbox"
                                                            checked={data.documentation_ids.includes(
                                                                doc.id,
                                                            )}
                                                            onChange={(e) =>
                                                                toggleDoc(
                                                                    doc.id,
                                                                    e.target
                                                                        .checked,
                                                                )
                                                            }
                                                            className="mt-1 accent-primary"
                                                        />
                                                        <span className="min-w-0">
                                                            {doc.title}
                                                            {doc.is_private && (
                                                                <Lock
                                                                    className="ml-1.5 inline size-3 text-muted-foreground"
                                                                    aria-label="Privée"
                                                                />
                                                            )}
                                                            {!doc.is_published && (
                                                                <span className="ml-1.5 text-xs text-muted-foreground">
                                                                    (non
                                                                    publiée)
                                                                </span>
                                                            )}
                                                        </span>
                                                    </label>
                                                </li>
                                            ))}
                                        </ul>
                                        <p className="m-0 text-xs text-muted-foreground">
                                            Une documentation privée ou non
                                            publiée n’est jamais montrée aux
                                            visiteurs.
                                        </p>
                                    </>
                                )}
                                {firstError('documentation_ids') && (
                                    <p className={errorText}>
                                        {firstError('documentation_ids')}
                                    </p>
                                )}
                            </section>

                            <details
                                className="rounded-xl border border-border bg-card p-4"
                                open={
                                    !!errors.seo_title ||
                                    !!errors.seo_description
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
                                        hint="Vide : le nom du projet."
                                    >
                                        <Input
                                            id="seo_title"
                                            value={data.seo_title}
                                            onChange={(e) =>
                                                setData(
                                                    'seo_title',
                                                    e.target.value,
                                                )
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
                        </aside>
                    </div>
                </form>

                {project ? (
                    <ProjectUpdates projectId={project.id} updates={updates} />
                ) : (
                    <p className="m-0 rounded-xl border border-dashed border-border p-4 text-sm text-muted-foreground">
                        Les évolutions du projet pourront être ajoutées après le
                        premier enregistrement.
                    </p>
                )}

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className="m-0 text-xs text-muted-foreground">
                        Astuce :{' '}
                        <kbd className="rounded border border-border px-1 font-mono">
                            Ctrl
                        </kbd>{' '}
                        +{' '}
                        <kbd className="rounded border border-border px-1 font-mono">
                            S
                        </kbd>{' '}
                        enregistre la fiche.{' '}
                        <Link
                            href="/admin/projets"
                            className="underline-offset-2 hover:underline"
                        >
                            Retour à la liste
                        </Link>
                    </p>
                    {project && (
                        <ConfirmAction
                            trigger={
                                <Button
                                    type="button"
                                    variant="ghost"
                                    className="text-red-600 hover:text-red-600 dark:text-red-400"
                                >
                                    <Trash2 aria-hidden />
                                    Supprimer le projet
                                </Button>
                            }
                            title="Supprimer ce projet ?"
                            description="Il disparaît du site et de l'administration. Il reste conservé en base (suppression réversible), mais aucun écran ne permet encore de le récupérer."
                            confirmLabel="Supprimer"
                            href={`/admin/projets/${project.id}`}
                        />
                    )}
                </div>
            </div>
        </>
    );
}

AdminProjectForm.layout = {
    breadcrumbs: [
        { title: 'Tableau de bord', href: '/espace' },
        { title: 'Projets', href: '/admin/projets' },
    ],
};
