import { Head, Link, useForm } from '@inertiajs/react';
import { ExternalLink, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import ConfirmAction from '@/components/admin/confirm-action';
import Field, { controlClass } from '@/components/admin/field';
import MarkdownEditor from '@/components/admin/markdown-editor';
import PageHeader from '@/components/admin/page-header';
import PortfolioAdminNav, {
    portfolioBreadcrumbs,
} from '@/components/admin/portfolio-admin-nav';
import TagInput from '@/components/admin/tag-input';
import { StatusLabel } from '@/components/portal/status';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatSince } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Labelled } from '@/types';

type Option = { value: number; label: string };

type SectionKey =
    | 'context_text'
    | 'objectives'
    | 'work_done'
    | 'problem'
    | 'solutions'
    | 'results'
    | 'personal_review';

type MissionData = Record<SectionKey, string> & {
    title: string;
    slug: string;
    context: string;
    experience_id: number | '';
    education_id: number | '';
    category_id: number | '';
    period_start: string;
    period_end: string;
    period_label: string;
    technologies: string[];
    competency_ids: number[];
    is_featured: boolean;
    status: string;
    published_at: string;
    position: string;
    seo_title: string;
    seo_description: string;
};

type Props = {
    mission:
        | (Record<string, unknown> & {
              id: number;
              is_published: boolean;
              public_url: string | null;
              updated_at: string | null;
          })
        | null;
    sections: Labelled<SectionKey>[];
    contexts: Labelled[];
    statuses: Labelled[];
    experiences: Option[];
    educations: Option[];
    categories: { id: number; name: string; depth: number }[];
    competencies: Option[];
    technology_suggestions: string[];
};

const text = (value: unknown): string =>
    typeof value === 'string' ? value : '';
const idOrEmpty = (value: unknown): number | '' =>
    typeof value === 'number' ? value : '';

const panel = 'flex flex-col gap-4 rounded-xl border border-border bg-card p-4';
const panelTitle = 'm-0 font-sans text-sm font-medium';

function IdSelect({
    id,
    value,
    onChange,
    options,
    empty,
}: {
    id: string;
    value: number | '';
    onChange: (value: number | '') => void;
    options: Option[];
    empty: string;
}) {
    return (
        <select
            id={id}
            value={value === '' ? '' : String(value)}
            onChange={(e) =>
                onChange(e.target.value === '' ? '' : Number(e.target.value))
            }
            className={controlClass}
        >
            <option value="">{empty}</option>
            {options.map((o) => (
                <option key={o.value} value={String(o.value)}>
                    {o.label}
                </option>
            ))}
        </select>
    );
}

export default function AdminMissionForm({
    mission,
    sections,
    contexts,
    statuses,
    experiences,
    educations,
    categories,
    competencies,
    technology_suggestions,
}: Props) {
    const form = useForm<MissionData>({
        title: text(mission?.title),
        slug: text(mission?.slug),
        context: text(mission?.context) || 'training',
        experience_id: idOrEmpty(mission?.experience_id),
        education_id: idOrEmpty(mission?.education_id),
        category_id: idOrEmpty(mission?.category_id),
        period_start: text(mission?.period_start),
        period_end: text(mission?.period_end),
        period_label: text(mission?.period_label),
        context_text: text(mission?.context_text),
        objectives: text(mission?.objectives),
        work_done: text(mission?.work_done),
        problem: text(mission?.problem),
        solutions: text(mission?.solutions),
        results: text(mission?.results),
        personal_review: text(mission?.personal_review),
        technologies: Array.isArray(mission?.technologies)
            ? (mission.technologies as string[])
            : [],
        competency_ids: Array.isArray(mission?.competency_ids)
            ? (mission.competency_ids as number[])
            : [],
        is_featured: mission?.is_featured === true,
        status: text(mission?.status) || 'draft',
        published_at: text(mission?.published_at),
        position:
            typeof mission?.position === 'number'
                ? String(mission.position)
                : '',
        seo_title: text(mission?.seo_title),
        seo_description: text(mission?.seo_description),
    });
    const { data, setData, errors, processing, isDirty } = form;
    const [section, setSection] = useState<SectionKey>('context_text');

    const submit = () => {
        form.transform((values) => ({
            ...values,
            experience_id:
                values.experience_id === '' ? null : values.experience_id,
            education_id:
                values.education_id === '' ? null : values.education_id,
            category_id: values.category_id === '' ? null : values.category_id,
            position: values.position === '' ? null : Number(values.position),
        }));

        if (mission) {
            form.put(`/admin/portfolio/missions/${mission.id}`, {
                preserveScroll: true,
            });
        } else {
            form.post('/admin/portfolio/missions');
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

    const title = mission ? 'Modifier la mission' : 'Nouvelle mission';
    const firstError = (prefix: string): string | undefined =>
        Object.entries(errors).find(([key]) => key.startsWith(prefix))?.[1];
    const sectionError = sections.find((s) => errors[s.value]);

    return (
        <>
            <Head title={mission ? text(mission.title) : title} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Portfolio"
                    description={
                        mission?.updated_at ? (
                            <span className="inline-flex flex-wrap items-center gap-3">
                                {title}
                                <StatusLabel
                                    tone={mission.is_published ? 'ok' : 'muted'}
                                >
                                    {mission.is_published
                                        ? 'Publiée'
                                        : 'Brouillon'}
                                </StatusLabel>
                                <span>
                                    enregistrée il y a{' '}
                                    {formatSince(mission.updated_at)}
                                </span>
                            </span>
                        ) : (
                            title
                        )
                    }
                    actions={
                        <>
                            {mission?.public_url && (
                                <Button asChild variant="outline">
                                    <a
                                        href={mission.public_url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <ExternalLink aria-hidden />
                                        Voir sur le site
                                    </a>
                                </Button>
                            )}
                            <Button
                                type="button"
                                onClick={submit}
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                Enregistrer
                            </Button>
                        </>
                    }
                />
                <PortfolioAdminNav />

                <form
                    className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]"
                    onSubmit={(event) => {
                        event.preventDefault();
                        submit();
                    }}
                >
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

                        <section className={panel}>
                            <h2 className={panelTitle}>Rédaction</h2>
                            <div
                                role="tablist"
                                aria-label="Sections de la mission"
                                className="flex flex-wrap gap-1"
                            >
                                {sections.map((s) => (
                                    <button
                                        key={s.value}
                                        type="button"
                                        role="tab"
                                        aria-selected={section === s.value}
                                        onClick={() => setSection(s.value)}
                                        className={cn(
                                            'rounded-md px-2.5 py-1.5 text-sm text-muted-foreground hover:bg-surface-2 hover:text-foreground',
                                            section === s.value &&
                                                'bg-surface-2 text-foreground',
                                            errors[s.value] &&
                                                'text-red-600 dark:text-red-400',
                                        )}
                                    >
                                        {s.label}
                                        {data[s.value].trim() !== '' && (
                                            <span
                                                className="ml-1.5 inline-block size-1.5 rounded-full bg-primary align-middle"
                                                aria-label="(rédigée)"
                                            />
                                        )}
                                    </button>
                                ))}
                            </div>
                            <MarkdownEditor
                                key={`${section}-${mission?.updated_at ?? 'new'}`}
                                id={section}
                                label={`${sections.find((s) => s.value === section)?.label ?? ''} en Markdown`}
                                value={data[section]}
                                onChange={(value) => setData(section, value)}
                                previewUrl="/admin/markdown/apercu"
                                invalid={!!errors[section]}
                                compact
                            />
                            <p className="m-0 text-xs text-muted-foreground">
                                Une section vide n’apparaît pas sur la page
                                publique. Le point orange marque les sections
                                rédigées.
                            </p>
                            {sectionError && (
                                <p className="m-0 text-sm text-red-600 dark:text-red-400">
                                    {sectionError.label} :{' '}
                                    {errors[sectionError.value]}
                                </p>
                            )}
                        </section>

                        <section className={panel}>
                            <h2 className={panelTitle}>Cadre et période</h2>
                            <div className="grid items-start gap-4 md:grid-cols-2">
                                <Field
                                    id="context"
                                    label="Cadre"
                                    error={errors.context}
                                >
                                    <select
                                        id="context"
                                        value={data.context}
                                        onChange={(e) =>
                                            setData('context', e.target.value)
                                        }
                                        className={controlClass}
                                    >
                                        {contexts.map((c) => (
                                            <option
                                                key={c.value}
                                                value={c.value}
                                            >
                                                {c.label}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field
                                    id="category_id"
                                    label="Catégorie"
                                    error={errors.category_id}
                                    hint="Par exemple une option du BTS."
                                >
                                    <IdSelect
                                        id="category_id"
                                        value={data.category_id}
                                        onChange={(v) =>
                                            setData('category_id', v)
                                        }
                                        options={categories.map((c) => ({
                                            value: c.id,
                                            label: `${'— '.repeat(c.depth)}${c.name}`,
                                        }))}
                                        empty="Sans catégorie"
                                    />
                                </Field>
                                <Field
                                    id="experience_id"
                                    label="Expérience"
                                    error={errors.experience_id}
                                >
                                    <IdSelect
                                        id="experience_id"
                                        value={data.experience_id}
                                        onChange={(v) =>
                                            setData('experience_id', v)
                                        }
                                        options={experiences}
                                        empty="Aucune"
                                    />
                                </Field>
                                <Field
                                    id="education_id"
                                    label="Formation"
                                    error={errors.education_id}
                                >
                                    <IdSelect
                                        id="education_id"
                                        value={data.education_id}
                                        onChange={(v) =>
                                            setData('education_id', v)
                                        }
                                        options={educations}
                                        empty="Aucune"
                                    />
                                </Field>
                                <Field
                                    id="period_start"
                                    label="Début"
                                    error={errors.period_start}
                                >
                                    <Input
                                        id="period_start"
                                        type="date"
                                        value={data.period_start}
                                        onChange={(e) =>
                                            setData(
                                                'period_start',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    id="period_end"
                                    label="Fin"
                                    error={errors.period_end}
                                >
                                    <Input
                                        id="period_end"
                                        type="date"
                                        value={data.period_end}
                                        onChange={(e) =>
                                            setData(
                                                'period_end',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                            </div>
                            <Field
                                id="period_label"
                                label="Période affichée"
                                error={errors.period_label}
                                hint="Affichée quand le début ou la fin manque, par exemple « 1re année de BTS »."
                            >
                                <Input
                                    id="period_label"
                                    value={data.period_label}
                                    onChange={(e) =>
                                        setData('period_label', e.target.value)
                                    }
                                    maxLength={255}
                                />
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
                                    hint="Vide : maintenant."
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
                            <label className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={data.is_featured}
                                    onChange={(e) =>
                                        setData('is_featured', e.target.checked)
                                    }
                                    className="accent-primary"
                                />
                                Mettre en avant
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
                            <Field
                                id="slug"
                                label="Adresse"
                                error={errors.slug}
                                hint={
                                    mission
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
                                    className="font-mono"
                                    aria-invalid={!!errors.slug}
                                />
                            </Field>
                        </section>

                        <section className={panel}>
                            <h2 className={panelTitle}>Technologies</h2>
                            <TagInput
                                id="technologies"
                                value={data.technologies}
                                onChange={(list) =>
                                    setData('technologies', list)
                                }
                                suggestions={technology_suggestions}
                                max={30}
                            />
                            {firstError('technologies') && (
                                <p className="m-0 text-sm text-red-600 dark:text-red-400">
                                    {firstError('technologies')}
                                </p>
                            )}
                        </section>

                        <fieldset className={cn(panel, 'm-0')}>
                            <legend className="sr-only">
                                Compétences du référentiel
                            </legend>
                            <h2 className={panelTitle} aria-hidden>
                                Compétences du référentiel
                            </h2>
                            {competencies.map((c) => (
                                <label
                                    key={c.value}
                                    className="flex items-start gap-2 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        checked={data.competency_ids.includes(
                                            c.value,
                                        )}
                                        onChange={(e) =>
                                            setData(
                                                'competency_ids',
                                                e.target.checked
                                                    ? [
                                                          ...data.competency_ids,
                                                          c.value,
                                                      ]
                                                    : data.competency_ids.filter(
                                                          (id) =>
                                                              id !== c.value,
                                                      ),
                                            )
                                        }
                                        className="mt-1 accent-primary"
                                    />
                                    {c.label}
                                </label>
                            ))}
                        </fieldset>

                        <details
                            className="rounded-xl border border-border bg-card p-4"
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
                                    hint="Vide : le titre de la mission."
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
                                    hint="Vide : le début du contexte."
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
                </form>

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
                            href="/admin/portfolio/missions"
                            className="underline-offset-2 hover:underline"
                        >
                            Retour à la liste
                        </Link>
                    </p>
                    {mission && (
                        <ConfirmAction
                            trigger={
                                <Button
                                    type="button"
                                    variant="ghost"
                                    className="text-red-600 hover:text-red-600 dark:text-red-400"
                                >
                                    <Trash2 aria-hidden />
                                    Supprimer la mission
                                </Button>
                            }
                            title="Supprimer cette mission ?"
                            description="Elle disparaît du portfolio et de l'administration. Elle reste conservée en base (suppression réversible), mais aucun écran ne permet encore de la récupérer."
                            confirmLabel="Supprimer"
                            href={`/admin/portfolio/missions/${mission.id}`}
                        />
                    )}
                </div>
            </div>
        </>
    );
}

AdminMissionForm.layout = {
    breadcrumbs: portfolioBreadcrumbs('Missions', '/admin/portfolio/missions'),
};
