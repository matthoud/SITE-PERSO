import { Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import BotNav, { ActivationBadge } from '@/components/bot/bot-nav';
import type { BotCommand, BotModule, BotOption, BotSubcommand } from '@/types';

type Props = {
    modules: (BotModule & { commands: BotCommand[] })[];
    total: number;
};

function normalize(value: string): string {
    return value
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '')
        .toLowerCase();
}

function matches(command: BotCommand, query: string): boolean {
    const haystack = [
        command.name,
        command.description,
        ...command.subcommands.flatMap((sub) => [sub.name, sub.description]),
    ]
        .filter(Boolean)
        .join(' ');

    return normalize(haystack).includes(query);
}

function Options({ options }: { options: BotOption[] }) {
    if (options.length === 0) {
        return null;
    }

    return (
        <div className="overflow-x-auto">
            <table className="w-full border-collapse text-sm">
                <thead>
                    <tr className="text-left text-xs text-muted-foreground">
                        <th className="border-b border-separator py-1.5 pr-4 font-medium">
                            Option
                        </th>
                        <th className="border-b border-separator py-1.5 pr-4 font-medium">
                            Type
                        </th>
                        <th className="border-b border-separator py-1.5 font-medium">
                            Description
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {options.map((option) => (
                        <tr key={option.name} className="align-top">
                            <td className="border-b border-separator py-1.5 pr-4 font-mono text-[13px] whitespace-nowrap text-foreground">
                                {option.name}
                            </td>
                            <td className="border-b border-separator py-1.5 pr-4 text-muted-foreground">
                                {option.type}
                            </td>
                            <td className="border-b border-separator py-1.5 text-foreground-soft">
                                {option.description}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function Usage({ usage }: { usage: string | null }) {
    return usage ? (
        <code className="block overflow-x-auto rounded-md bg-surface-2 px-3 py-2 font-mono text-[13px] whitespace-pre text-foreground">
            {usage}
        </code>
    ) : null;
}

function Subcommand({ sub }: { sub: BotSubcommand }) {
    return (
        <div className="flex flex-col gap-2 border-t border-separator pt-3">
            <div>
                <span className="font-mono text-sm text-foreground">
                    {sub.name}
                </span>
                {sub.description && (
                    <span className="text-sm text-foreground-soft">
                        {' '}
                        : {sub.description}
                    </span>
                )}
            </div>
            <Usage usage={sub.usage} />
            <Options options={sub.options} />
        </div>
    );
}

function Command({ command, open }: { command: BotCommand; open: boolean }) {
    return (
        <details
            open={open}
            className="group rounded-xl border border-border bg-card"
        >
            <summary className="flex cursor-pointer list-none flex-wrap items-baseline gap-x-3 gap-y-1 p-4">
                <span className="font-mono text-[15px] font-medium text-foreground">
                    {command.name}
                </span>
                {command.description && (
                    <span className="text-sm text-foreground-soft">
                        {command.description}
                    </span>
                )}
                <span
                    aria-hidden
                    className="ml-auto text-xs text-muted-foreground group-open:rotate-90"
                >
                    ›
                </span>
            </summary>
            <div className="flex flex-col gap-3 px-4 pb-4">
                {command.permission && (
                    <p className="m-0 text-xs text-muted-foreground">
                        {command.permission}
                    </p>
                )}
                <Usage usage={command.usage} />
                <Options options={command.options} />
                {command.subcommands.map((sub) => (
                    <Subcommand key={sub.name} sub={sub} />
                ))}
            </div>
        </details>
    );
}

export default function BotCommands({ modules, total }: Props) {
    const [query, setQuery] = useState('');
    const needle = normalize(query.trim());
    const filtered = useMemo(
        () =>
            modules
                .map((module) => ({
                    ...module,
                    commands:
                        needle === ''
                            ? module.commands
                            : module.commands.filter((c) => matches(c, needle)),
                }))
                .filter((module) => module.commands.length > 0),
        [modules, needle],
    );
    const count = filtered.reduce(
        (sum, module) => sum + module.commands.length,
        0,
    );

    return (
        <div className="flex flex-col gap-10">
            <BotNav />
            <header className="flex flex-col gap-3">
                <div className="font-mono text-[13px] text-primary">
                    /bot/commandes
                </div>
                <h1 className="m-0 text-4xl">Commandes</h1>
                <p className="m-0 max-w-2xl text-foreground-soft">
                    {total} commandes slash réparties en {modules.length}{' '}
                    modules. Les options entre crochets sont facultatives.
                </p>
            </header>

            <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:gap-10">
                <nav
                    aria-label="Modules"
                    className="lg:sticky lg:top-24 lg:w-56 lg:shrink-0"
                >
                    <div className="relative mb-4">
                        <label htmlFor="bot-filter" className="sr-only">
                            Filtrer les commandes
                        </label>
                        <Search
                            aria-hidden
                            className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <input
                            id="bot-filter"
                            type="search"
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder="Filtrer…"
                            className="h-10 w-full rounded-lg border border-border bg-card pr-3 pl-9 text-sm placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        />
                    </div>
                    <ul className="m-0 flex list-none flex-wrap gap-1 p-0 lg:flex-col">
                        {filtered.map((module) => (
                            <li key={module.key}>
                                <a
                                    href={`#${module.key}`}
                                    className="flex items-center justify-between gap-3 rounded-md px-2 py-1 text-sm text-muted-foreground hover:bg-surface-2 hover:text-foreground"
                                >
                                    {module.title}
                                    <span className="font-mono text-xs">
                                        {module.commands.length}
                                    </span>
                                </a>
                            </li>
                        ))}
                    </ul>
                </nav>

                <div className="flex min-w-0 flex-1 flex-col gap-10">
                    {needle !== '' && (
                        <p
                            role="status"
                            className="m-0 text-sm text-muted-foreground"
                        >
                            {count === 0
                                ? `Aucune commande ne correspond à « ${query.trim()} ».`
                                : `${count} commande${count > 1 ? 's' : ''} pour « ${query.trim()} ».`}
                        </p>
                    )}
                    {filtered.map((module) => (
                        <section
                            key={module.key}
                            id={module.key}
                            aria-labelledby={`${module.key}-titre`}
                            className="flex scroll-mt-24 flex-col gap-3"
                        >
                            <div className="flex flex-col gap-1">
                                <div className="flex flex-wrap items-center gap-2">
                                    <h2
                                        id={`${module.key}-titre`}
                                        className="m-0 text-2xl"
                                    >
                                        {module.title}
                                    </h2>
                                    {module.requires_activation && (
                                        <ActivationBadge />
                                    )}
                                </div>
                                {module.description && (
                                    <p className="m-0 text-sm text-muted-foreground">
                                        {module.description}
                                    </p>
                                )}
                            </div>
                            <div className="flex flex-col gap-2">
                                {module.commands.map((command) => (
                                    <Command
                                        key={`${command.name}-${needle !== ''}`}
                                        command={command}
                                        open={needle !== ''}
                                    />
                                ))}
                            </div>
                        </section>
                    ))}
                </div>
            </div>
        </div>
    );
}
