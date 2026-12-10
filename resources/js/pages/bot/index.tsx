import { Link } from '@inertiajs/react';
import { Bot, ExternalLink } from 'lucide-react';
import BotNav, { ActivationBadge } from '@/components/bot/bot-nav';
import ReleaseItem from '@/components/bot/release-item';
import Prose from '@/components/portal/prose';
import { liveTone, StatusLabel } from '@/components/portal/status';
import { formatNumber, formatSince } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { BotModule, BotRelease, BotStatusData } from '@/types';

type Props = {
    profile: {
        description: string | null;
        objectives_html: string | null;
        invite_url: string | null;
    } | null;
    status: BotStatusData;
    counts: { commands: number; modules: number; releases: number };
    modules: (BotModule & { commands_count: number })[];
    upcoming: { id: number; title: string; description: string | null }[];
    releases: BotRelease[];
};

const card = 'rounded-xl border border-border bg-card';

const stateLabel = {
    online: 'En ligne',
    offline: 'Hors ligne',
    unknown: 'Pas encore relié au portail',
};

function StatusCard({
    status,
    latest,
}: {
    status: BotStatusData;
    latest: string | null;
}) {
    const version = status.version ?? latest;
    const stats = [
        status.guild_count !== null
            ? { value: status.guild_count, label: 'serveurs' }
            : null,
        status.member_count !== null
            ? { value: status.member_count, label: 'membres' }
            : null,
    ].filter((stat) => stat !== null);

    return (
        <div className={cn(card, 'flex flex-col gap-4 p-5')}>
            <div className="flex items-center gap-3">
                <div className="grid size-11 place-items-center rounded-xl bg-status-info-bg text-status-info">
                    <Bot className="size-[22px]" aria-hidden />
                </div>
                <div className="flex-1">
                    <div className="text-sm text-muted-foreground">
                        État du bot
                    </div>
                    <StatusLabel
                        tone={liveTone[status.state]}
                        className="text-sm"
                    >
                        {stateLabel[status.state]}
                        {status.online_since &&
                            ` · depuis ${formatSince(status.online_since)}`}
                    </StatusLabel>
                </div>
                {version && (
                    <span
                        className="rounded-md border border-border px-2 py-0.5 font-mono text-xs text-muted-foreground"
                        title={
                            status.version
                                ? 'Version en service'
                                : 'Dernière version publiée'
                        }
                    >
                        v{version}
                    </span>
                )}
            </div>
            {status.state === 'offline' && status.last_seen && (
                <p className="m-0 text-sm text-muted-foreground">
                    Dernier signal il y a {formatSince(status.last_seen)}.
                </p>
            )}
            {status.state === 'unknown' && (
                <p className="m-0 text-sm text-muted-foreground">
                    L'état en direct (en ligne, nombre de serveurs) s'affichera
                    quand le bot enverra son signal au portail.
                </p>
            )}
            {stats.length > 0 && (
                <dl className="m-0 grid grid-cols-2 gap-2.5">
                    {stats.map((stat) => (
                        <div
                            key={stat.label}
                            className="rounded-[10px] bg-surface-2 px-3 py-2.5"
                        >
                            <dd className="m-0 font-display text-xl">
                                {formatNumber(stat.value)}
                            </dd>
                            <dt className="text-xs text-muted-foreground">
                                {stat.label}
                            </dt>
                        </div>
                    ))}
                </dl>
            )}
        </div>
    );
}

export default function BotIndex({
    profile,
    status,
    counts,
    modules,
    upcoming,
    releases,
}: Props) {
    return (
        <div className="flex flex-col gap-12">
            <BotNav />

            <section className="flex flex-wrap gap-8">
                <div className="flex min-w-0 flex-[1_1_440px] flex-col gap-4">
                    <div className="font-mono text-[13px] text-primary">
                        /bot
                    </div>
                    <h1 className="m-0 text-4xl sm:text-5xl">Bot Discord</h1>
                    {profile?.description && (
                        <p className="m-0 max-w-2xl text-lg text-foreground-soft">
                            {profile.description}
                        </p>
                    )}
                    <ul className="m-0 flex list-none flex-wrap gap-x-6 gap-y-2 p-0 font-mono text-sm text-muted-foreground">
                        <li>
                            <span className="text-foreground">
                                {counts.commands}
                            </span>{' '}
                            commandes
                        </li>
                        <li>
                            <span className="text-foreground">
                                {counts.modules}
                            </span>{' '}
                            modules
                        </li>
                        {counts.releases > 0 && (
                            <li>
                                <span className="text-foreground">
                                    {counts.releases}
                                </span>{' '}
                                versions publiées
                            </li>
                        )}
                    </ul>
                    <div className="flex flex-wrap gap-3 pt-1">
                        {profile?.invite_url && (
                            <a
                                href={profile.invite_url}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex min-h-10 items-center gap-2 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                            >
                                Inviter le bot
                                <ExternalLink className="size-4" aria-hidden />
                            </a>
                        )}
                        {counts.commands > 0 && (
                            <Link
                                href="/bot/commandes"
                                className="inline-flex min-h-10 items-center rounded-lg border border-border px-4 text-sm text-foreground hover:bg-surface-2"
                            >
                                Voir les commandes
                            </Link>
                        )}
                    </div>
                </div>
                <div className="flex-[1_1_300px]">
                    <StatusCard
                        status={status}
                        latest={releases[0]?.version ?? null}
                    />
                </div>
            </section>

            {profile?.objectives_html && (
                <section
                    aria-labelledby="objectifs"
                    className="flex flex-col gap-3"
                >
                    <h2 id="objectifs" className="m-0 text-2xl">
                        Objectifs
                    </h2>
                    <Prose
                        html={profile.objectives_html}
                        className="max-w-3xl"
                    />
                </section>
            )}

            {modules.length > 0 && (
                <section
                    aria-labelledby="modules"
                    className="flex flex-col gap-4"
                >
                    <div className="flex flex-col gap-1">
                        <h2 id="modules" className="m-0 text-2xl">
                            Modules
                        </h2>
                        <p className="m-0 text-sm text-muted-foreground">
                            Chaque module s'active ou se désactive par serveur.
                            Ceux marqués « à activer » sont inactifs tant qu'un
                            administrateur du serveur ne les a pas activés.
                        </p>
                    </div>
                    <div className="grid grid-cols-[repeat(auto-fill,minmax(260px,1fr))] gap-3">
                        {modules.map((module) => (
                            <Link
                                key={module.key}
                                href={`/bot/commandes#${module.key}`}
                                className={cn(
                                    card,
                                    'flex flex-col gap-2 p-4 text-foreground transition-colors hover:border-muted-foreground/40',
                                )}
                            >
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-semibold">
                                        {module.title}
                                    </span>
                                    {module.requires_activation && (
                                        <ActivationBadge />
                                    )}
                                </div>
                                {module.description && (
                                    <p className="m-0 text-sm text-foreground-soft">
                                        {module.description}
                                    </p>
                                )}
                                <span className="mt-auto font-mono text-xs text-muted-foreground">
                                    {module.commands_count} commande
                                    {module.commands_count > 1 ? 's' : ''}
                                </span>
                            </Link>
                        ))}
                    </div>
                </section>
            )}

            {upcoming.length > 0 && (
                <section
                    aria-labelledby="a-venir"
                    className="flex flex-col gap-4"
                >
                    <h2 id="a-venir" className="m-0 text-2xl">
                        Prochaines fonctionnalités
                    </h2>
                    <ul className="m-0 grid list-none gap-3 p-0">
                        {upcoming.map((feature) => (
                            <li key={feature.id} className={cn(card, 'p-4')}>
                                <div className="font-medium">
                                    {feature.title}
                                </div>
                                {feature.description && (
                                    <p className="m-0 mt-1 text-sm text-foreground-soft">
                                        {feature.description}
                                    </p>
                                )}
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            {releases.length > 0 && (
                <section
                    aria-labelledby="dernieres-versions"
                    className="flex flex-col gap-4"
                >
                    <div className="flex flex-wrap items-baseline justify-between gap-3">
                        <h2 id="dernieres-versions" className="m-0 text-2xl">
                            Dernières versions
                        </h2>
                        <Link
                            href="/bot/evolutions"
                            className="text-sm text-primary hover:underline"
                        >
                            Tout l'historique →
                        </Link>
                    </div>
                    <ol className="m-0 flex list-none flex-col gap-5 border-l border-border py-1 pr-0 pl-5">
                        {releases.map((release) => (
                            <ReleaseItem
                                key={release.version}
                                release={release}
                            />
                        ))}
                    </ol>
                </section>
            )}
        </div>
    );
}
