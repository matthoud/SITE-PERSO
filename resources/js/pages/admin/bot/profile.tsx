import { Head, useForm } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import BotAdminNav, { botBreadcrumbs } from '@/components/admin/bot-admin-nav';
import Field, { controlClass } from '@/components/admin/field';
import MarkdownEditor from '@/components/admin/markdown-editor';
import PageHeader from '@/components/admin/page-header';
import { liveTone, StatusLabel } from '@/components/portal/status';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatSince } from '@/lib/format';
import type { LiveState } from '@/types';

type Props = {
    profile: {
        description: string | null;
        objectives: string | null;
        invite_url: string | null;
    };
    status: {
        state: LiveState;
        version: string | null;
        last_heartbeat_at: string | null;
        link_configured: boolean;
    };
    counts: {
        modules: number;
        upcoming: number;
        commands: number;
        releases: number;
    };
};

const stateLabel: Record<LiveState, string> = {
    online: 'En ligne',
    offline: 'Hors ligne',
    unknown: 'Pas encore relié au portail',
};

export default function AdminBotProfile({ profile, status, counts }: Props) {
    const form = useForm({
        description: profile.description ?? '',
        objectives: profile.objectives ?? '',
        invite_url: profile.invite_url ?? '',
    });
    const { data, setData, errors, processing } = form;

    return (
        <>
            <Head title="Bot Discord" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Bot Discord"
                    description="Ce que le portail affiche du bot. Rien ici ne modifie le bot lui-même."
                    actions={
                        <Button asChild variant="outline">
                            <a
                                href="/bot"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <ExternalLink aria-hidden />
                                Voir sur le site
                            </a>
                        </Button>
                    }
                />
                <BotAdminNav />

                <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
                    <form
                        className="flex min-w-0 flex-col gap-5"
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.put('/admin/bot', { preserveScroll: true });
                        }}
                    >
                        <Field
                            id="description"
                            label="Présentation"
                            error={errors.description}
                            hint="Quelques phrases en tête de la page /bot, reprises pour les moteurs de recherche."
                        >
                            <textarea
                                id="description"
                                rows={4}
                                maxLength={2000}
                                value={data.description}
                                onChange={(e) =>
                                    setData('description', e.target.value)
                                }
                                className={controlClass}
                            />
                        </Field>
                        <div className="grid gap-2">
                            <label
                                htmlFor="objectives-content"
                                className="text-sm leading-none font-medium"
                            >
                                Objectifs
                            </label>
                            <MarkdownEditor
                                id="objectives"
                                label="Objectifs en Markdown"
                                value={data.objectives}
                                onChange={(value) =>
                                    setData('objectives', value)
                                }
                                previewUrl="/admin/markdown/apercu"
                                invalid={!!errors.objectives}
                                compact
                            />
                            {errors.objectives && (
                                <p className="m-0 text-sm text-red-600 dark:text-red-400">
                                    {errors.objectives}
                                </p>
                            )}
                        </div>
                        <Field
                            id="invite_url"
                            label="Lien d’invitation"
                            error={errors.invite_url}
                            hint="Vide : aucun bouton d’invitation sur le site."
                        >
                            <Input
                                id="invite_url"
                                type="url"
                                value={data.invite_url}
                                onChange={(e) =>
                                    setData('invite_url', e.target.value)
                                }
                                placeholder="https://discord.com/oauth2/authorize?…"
                                aria-invalid={!!errors.invite_url}
                            />
                        </Field>
                        <div>
                            <Button type="submit" disabled={processing}>
                                {processing && <Spinner />}
                                Enregistrer
                            </Button>
                        </div>
                    </form>

                    <aside className="flex flex-col gap-5">
                        <section className="flex flex-col gap-3 rounded-xl border border-border bg-card p-4 text-sm">
                            <h2 className="m-0 font-sans text-sm font-medium">
                                État du bot
                            </h2>
                            <StatusLabel tone={liveTone[status.state]}>
                                {stateLabel[status.state]}
                            </StatusLabel>
                            {status.last_heartbeat_at ? (
                                <p className="m-0 text-muted-foreground">
                                    Dernier signal il y a{' '}
                                    {formatSince(status.last_heartbeat_at)}
                                    {status.version && ` · ${status.version}`}
                                </p>
                            ) : (
                                <p className="m-0 text-muted-foreground">
                                    {status.link_configured
                                        ? 'Liaison prête côté portail : aucun signal reçu pour l’instant. Vérifie PORTAL_URL et PORTAL_SECRET dans le .env du bot.'
                                        : 'Liaison non configurée : renseigne PORTAL_BOT_SECRET ici et PORTAL_URL / PORTAL_SECRET dans le .env du bot.'}{' '}
                                    Le portail ne lit jamais la base du bot.
                                </p>
                            )}
                        </section>
                        <section className="flex flex-col gap-2 rounded-xl border border-border bg-card p-4 text-sm">
                            <h2 className="m-0 font-sans text-sm font-medium">
                                Contenu affiché
                            </h2>
                            <dl className="m-0 grid grid-cols-[1fr_auto] gap-x-4 gap-y-1 font-mono text-xs">
                                <dt className="text-muted-foreground">
                                    modules
                                </dt>
                                <dd className="m-0">{counts.modules}</dd>
                                <dt className="text-muted-foreground">
                                    à venir
                                </dt>
                                <dd className="m-0">{counts.upcoming}</dd>
                                <dt className="text-muted-foreground">
                                    commandes
                                </dt>
                                <dd className="m-0">{counts.commands}</dd>
                                <dt className="text-muted-foreground">
                                    versions
                                </dt>
                                <dd className="m-0">{counts.releases}</dd>
                            </dl>
                        </section>
                    </aside>
                </div>
            </div>
        </>
    );
}

AdminBotProfile.layout = { breadcrumbs: botBreadcrumbs() };
