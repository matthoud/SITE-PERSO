import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import BotAdminNav, { botBreadcrumbs } from '@/components/admin/bot-admin-nav';
import PageHeader from '@/components/admin/page-header';
import { publicationTone } from '@/components/admin/publication';
import { StatusLabel } from '@/components/portal/status';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import type { Labelled } from '@/types';

type Release = {
    id: number;
    version: string;
    title: string | null;
    released_at: string | null;
    status: Labelled;
    has_notes: boolean;
    source: string | null;
    edit_url: string;
};

export default function AdminBotReleases({
    releases,
}: {
    releases: Release[];
}) {
    return (
        <>
            <Head title="Versions du bot" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Bot Discord"
                    description="Versions et patchnotes affichées sur /bot/evolutions, en attendant le système de patchnotes du bot."
                    actions={
                        <Button asChild>
                            <Link href="/admin/bot/versions/nouvelle">
                                <Plus aria-hidden />
                                Nouvelle version
                            </Link>
                        </Button>
                    }
                />
                <BotAdminNav />

                {releases.length === 0 ? (
                    <p className="m-0 rounded-xl border border-dashed border-border p-8 text-center text-sm text-muted-foreground">
                        Aucune version pour le moment.
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-xl border border-border bg-card">
                        <table className="w-full min-w-[600px] border-collapse text-sm">
                            <thead>
                                <tr className="border-b border-separator text-left text-xs text-muted-foreground">
                                    <th className="px-4 py-2.5 font-medium">
                                        Version
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Sortie
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Statut
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        Notes
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {releases.map((release) => (
                                    <tr
                                        key={release.id}
                                        className="border-b border-separator last:border-b-0 hover:bg-surface-2/50"
                                    >
                                        <td className="px-4 py-3">
                                            <Link
                                                href={release.edit_url}
                                                className="font-mono font-medium hover:text-primary"
                                            >
                                                {release.version}
                                            </Link>
                                            {release.title && (
                                                <span className="block text-muted-foreground">
                                                    {release.title}
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 font-mono text-xs whitespace-nowrap text-muted-foreground">
                                            {release.released_at
                                                ? formatDate(
                                                      release.released_at,
                                                  )
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusLabel
                                                tone={
                                                    publicationTone[
                                                        release.status.value
                                                    ]
                                                }
                                            >
                                                {release.status.label}
                                            </StatusLabel>
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {release.has_notes
                                                ? 'Rédigées'
                                                : 'Titre seul'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}

AdminBotReleases.layout = {
    breadcrumbs: botBreadcrumbs('Versions', '/admin/bot/versions'),
};
