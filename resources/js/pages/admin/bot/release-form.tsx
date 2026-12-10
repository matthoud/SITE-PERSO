import { Head, Link, useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { useEffect } from 'react';
import BotAdminNav, { botBreadcrumbs } from '@/components/admin/bot-admin-nav';
import ConfirmAction from '@/components/admin/confirm-action';
import Field, { controlClass } from '@/components/admin/field';
import MarkdownEditor from '@/components/admin/markdown-editor';
import PageHeader from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import type { Labelled } from '@/types';

type Props = {
    release: {
        id: number;
        version: string;
        title: string | null;
        notes_md: string | null;
        released_at: string | null;
        status: string;
        source: string | null;
        updated_at: string | null;
    } | null;
    statuses: Labelled[];
};

export default function AdminBotReleaseForm({ release, statuses }: Props) {
    const form = useForm({
        version: release?.version ?? '',
        title: release?.title ?? '',
        notes_md: release?.notes_md ?? '',
        released_at: release?.released_at ?? '',
        status: release?.status ?? 'draft',
    });
    const { data, setData, errors, processing, isDirty } = form;

    const submit = () => {
        if (release) {
            form.put(`/admin/bot/versions/${release.id}`, {
                preserveScroll: true,
            });
        } else {
            form.post('/admin/bot/versions');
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

    const title = release ? `Version ${release.version}` : 'Nouvelle version';

    return (
        <>
            <Head title={title} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Bot Discord"
                    description={
                        release?.source
                            ? `${title} · ${release.source.toLowerCase()}`
                            : title
                    }
                />
                <BotAdminNav />

                <form
                    className="flex flex-col gap-5"
                    onSubmit={(event) => {
                        event.preventDefault();
                        submit();
                    }}
                >
                    <div className="grid items-start gap-4 md:grid-cols-[160px_minmax(0,1fr)_220px_180px]">
                        <Field
                            id="version"
                            label="Version"
                            error={errors.version}
                        >
                            <Input
                                id="version"
                                value={data.version}
                                onChange={(e) =>
                                    setData('version', e.target.value)
                                }
                                className="font-mono"
                                placeholder="3.8.0"
                                required
                                maxLength={40}
                            />
                        </Field>
                        <Field id="title" label="Titre" error={errors.title}>
                            <Input
                                id="title"
                                value={data.title}
                                onChange={(e) =>
                                    setData('title', e.target.value)
                                }
                                maxLength={255}
                            />
                        </Field>
                        <Field
                            id="released_at"
                            label="Date de sortie"
                            error={errors.released_at}
                        >
                            <Input
                                id="released_at"
                                type="datetime-local"
                                value={data.released_at}
                                onChange={(e) =>
                                    setData('released_at', e.target.value)
                                }
                            />
                        </Field>
                        <Field id="status" label="Statut" error={errors.status}>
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
                    </div>
                    <div className="grid gap-2">
                        <label
                            htmlFor="notes_md-content"
                            className="text-sm leading-none font-medium"
                        >
                            Notes de version
                        </label>
                        <MarkdownEditor
                            key={
                                release
                                    ? `${release.id}-${release.updated_at}`
                                    : 'new'
                            }
                            id="notes_md"
                            label="Notes de version en Markdown"
                            value={data.notes_md}
                            onChange={(value) => setData('notes_md', value)}
                            previewUrl="/admin/markdown/apercu"
                            invalid={!!errors.notes_md}
                        />
                        {errors.notes_md && (
                            <p className="m-0 text-sm text-red-600 dark:text-red-400">
                                {errors.notes_md}
                            </p>
                        )}
                    </div>
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="flex flex-wrap items-center gap-3">
                            <Button type="submit" disabled={processing}>
                                {processing && <Spinner />}
                                Enregistrer
                            </Button>
                            <Link
                                href="/admin/bot/versions"
                                className="text-sm text-muted-foreground underline-offset-2 hover:underline"
                            >
                                Retour à la liste
                            </Link>
                        </div>
                        {release && (
                            <ConfirmAction
                                trigger={
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        className="text-red-600 hover:text-red-600 dark:text-red-400"
                                    >
                                        <Trash2 aria-hidden />
                                        Supprimer la version
                                    </Button>
                                }
                                title={`Supprimer la version ${release.version} ?`}
                                description="Elle disparaît de l'historique public. Cette suppression est définitive ; le bot n'est pas modifié."
                                confirmLabel="Supprimer"
                                href={`/admin/bot/versions/${release.id}`}
                            />
                        )}
                    </div>
                </form>
            </div>
        </>
    );
}

AdminBotReleaseForm.layout = {
    breadcrumbs: botBreadcrumbs('Versions', '/admin/bot/versions'),
};
