import { Head, Link, useForm } from '@inertiajs/react';
import { ExternalLink, Trash2 } from 'lucide-react';
import { useEffect } from 'react';
import ConfirmAction from '@/components/admin/confirm-action';
import Field, { controlClass } from '@/components/admin/field';
import MarkdownEditor from '@/components/admin/markdown-editor';
import PageHeader from '@/components/admin/page-header';
import PortfolioAdminNav, {
    portfolioBreadcrumbs,
} from '@/components/admin/portfolio-admin-nav';
import { StatusLabel } from '@/components/portal/status';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatSince } from '@/lib/format';
import type { Labelled } from '@/types';

type PageModel = {
    id: number;
    title: string;
    slug: string;
    body: string | null;
    status: string;
    published_at: string | null;
    position: number;
    seo_title: string | null;
    seo_description: string | null;
    public_url: string | null;
    updated_at: string | null;
};

type Props = {
    page: PageModel | null;
    statuses: Labelled[];
};

const panel = 'flex flex-col gap-4 rounded-xl border border-border bg-card p-4';
const panelTitle = 'm-0 font-sans text-sm font-medium';

export default function AdminPortfolioPageForm({ page, statuses }: Props) {
    const form = useForm({
        title: page?.title ?? '',
        slug: page?.slug ?? '',
        body: page?.body ?? '',
        status: page?.status ?? 'draft',
        published_at: page?.published_at ?? '',
        position: page ? String(page.position) : '',
        seo_title: page?.seo_title ?? '',
        seo_description: page?.seo_description ?? '',
    });
    const { data, setData, errors, processing, isDirty } = form;

    const submit = () => {
        form.transform((values) => ({
            ...values,
            position: values.position === '' ? null : Number(values.position),
        }));

        if (page) {
            form.put(`/admin/portfolio/pages/${page.id}`, {
                preserveScroll: true,
            });
        } else {
            form.post('/admin/portfolio/pages');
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

    const title = page ? 'Modifier la page' : 'Nouvelle page';
    const published = Boolean(page?.public_url);

    return (
        <>
            <Head title={page?.title ?? title} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Portfolio"
                    description={
                        page?.updated_at ? (
                            <span className="inline-flex flex-wrap items-center gap-3">
                                {title}
                                <StatusLabel tone={published ? 'ok' : 'muted'}>
                                    {published ? 'Publiée' : 'Non publiée'}
                                </StatusLabel>
                                <span>
                                    enregistrée il y a{' '}
                                    {formatSince(page.updated_at)}
                                </span>
                            </span>
                        ) : (
                            title
                        )
                    }
                    actions={
                        <>
                            {page?.public_url && (
                                <Button asChild variant="outline">
                                    <a
                                        href={page.public_url}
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
                        <div className="flex flex-col gap-2">
                            <MarkdownEditor
                                key={page?.updated_at ?? 'new'}
                                id="body"
                                label="Contenu en Markdown"
                                value={data.body}
                                onChange={(value) => setData('body', value)}
                                previewUrl="/admin/markdown/apercu"
                                invalid={!!errors.body}
                            />
                            {errors.body && (
                                <p className="m-0 text-sm text-red-600 dark:text-red-400">
                                    {errors.body}
                                </p>
                            )}
                        </div>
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
                                    hint="Vide : maintenant. Une date future programme la page."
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
                                    page
                                        ? 'Changer l’adresse casse les liens déjà partagés.'
                                        : 'Vide : calculée à partir du titre. « missions » et « experiences » sont réservées.'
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
                                    hint="Vide : le titre de la page."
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
                            href="/admin/portfolio/pages"
                            className="underline-offset-2 hover:underline"
                        >
                            Retour à la liste
                        </Link>
                    </p>
                    {page && (
                        <ConfirmAction
                            trigger={
                                <Button
                                    type="button"
                                    variant="ghost"
                                    className="text-red-600 hover:text-red-600 dark:text-red-400"
                                >
                                    <Trash2 aria-hidden />
                                    Supprimer la page
                                </Button>
                            }
                            title="Supprimer cette page ?"
                            description="Elle disparaît du portfolio et de l'administration. Elle reste conservée en base (suppression réversible), mais aucun écran ne permet encore de la récupérer."
                            confirmLabel="Supprimer"
                            href={`/admin/portfolio/pages/${page.id}`}
                        />
                    )}
                </div>
            </div>
        </>
    );
}

AdminPortfolioPageForm.layout = {
    breadcrumbs: portfolioBreadcrumbs('Pages', '/admin/portfolio/pages'),
};
