import BotNav from '@/components/bot/bot-nav';
import ReleaseItem from '@/components/bot/release-item';
import type { BotRelease } from '@/types';

export default function BotReleases({ releases }: { releases: BotRelease[] }) {
    return (
        <div className="flex flex-col gap-10">
            <BotNav />
            <header className="flex flex-col gap-3">
                <div className="font-mono text-[13px] text-primary">
                    /bot/evolutions
                </div>
                <h1 className="m-0 text-4xl">Évolutions</h1>
                <p className="m-0 max-w-2xl text-foreground-soft">
                    Historique des versions du bot, de la plus récente à la plus
                    ancienne.
                </p>
            </header>
            {releases.length > 0 ? (
                <ol className="m-0 flex max-w-3xl list-none flex-col gap-7 border-l border-border py-1 pr-0 pl-5">
                    {releases.map((release) => (
                        <ReleaseItem key={release.version} release={release} />
                    ))}
                </ol>
            ) : (
                <p className="text-muted-foreground">
                    Aucune version publiée pour le moment.
                </p>
            )}
        </div>
    );
}
