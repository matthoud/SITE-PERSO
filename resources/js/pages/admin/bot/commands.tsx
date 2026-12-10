import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Search, Trash2, X } from 'lucide-react';
import { useId, useState } from 'react';
import BotAdminNav, { botBreadcrumbs } from '@/components/admin/bot-admin-nav';
import ConfirmAction from '@/components/admin/confirm-action';
import Field, { controlClass } from '@/components/admin/field';
import PageHeader from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import type { Labelled } from '@/types';

type CommandOption = { name: string; type: string; description: string };

type Command = {
    id: number;
    module: string;
    name: string;
    description: string | null;
    permission: string | null;
    usage: string | null;
    options: CommandOption[];
    subcommands_count: number;
    position: number;
    source: string | null;
};

type Props = {
    filters: { q: string; module: string };
    commands: Command[];
    modules: Labelled[];
};

function CommandForm({
    command,
    modules,
    onDone,
}: {
    command?: Command;
    modules: Labelled[];
    onDone?: () => void;
}) {
    const prefix = command ? `command-${command.id}` : 'command-new';
    const listId = useId();
    const form = useForm({
        name: command?.name ?? '/',
        module: command?.module ?? '',
        description: command?.description ?? '',
        permission: command?.permission ?? '',
        usage: command?.usage ?? '',
        options: command?.options ?? ([] as CommandOption[]),
        position: command ? String(command.position) : '',
    });
    const { data, setData, errors, processing } = form;

    const setOption = (
        index: number,
        key: keyof CommandOption,
        value: string,
    ) =>
        setData(
            'options',
            data.options.map((option, i) =>
                i === index ? { ...option, [key]: value } : option,
            ),
        );

    const optionError = Object.entries(errors).find(([key]) =>
        key.startsWith('options'),
    )?.[1];

    return (
        <form
            className="grid gap-4"
            onSubmit={(event) => {
                event.preventDefault();
                form.transform((values) => ({
                    ...values,
                    position:
                        values.position === '' ? null : Number(values.position),
                }));
                const options = {
                    preserveScroll: true,
                    onSuccess: () => (command ? onDone?.() : form.reset()),
                };

                if (command) {
                    form.put(`/admin/bot/commandes/${command.id}`, options);
                } else {
                    form.post('/admin/bot/commandes', options);
                }
            }}
        >
            <div className="grid gap-4 md:grid-cols-[200px_200px_minmax(0,1fr)]">
                <Field id={`${prefix}-name`} label="Nom" error={errors.name}>
                    <Input
                        id={`${prefix}-name`}
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        className="font-mono"
                        required
                        maxLength={100}
                    />
                </Field>
                <Field
                    id={`${prefix}-module`}
                    label="Module"
                    error={errors.module}
                >
                    <Input
                        id={`${prefix}-module`}
                        list={listId}
                        value={data.module}
                        onChange={(e) => setData('module', e.target.value)}
                        className="font-mono"
                        required
                        maxLength={40}
                    />
                    <datalist id={listId}>
                        {modules.map((m) => (
                            <option key={m.value} value={m.value}>
                                {m.label}
                            </option>
                        ))}
                    </datalist>
                </Field>
                <Field
                    id={`${prefix}-description`}
                    label="Description"
                    error={errors.description}
                >
                    <Input
                        id={`${prefix}-description`}
                        value={data.description}
                        onChange={(e) => setData('description', e.target.value)}
                        maxLength={255}
                    />
                </Field>
            </div>
            <div className="grid gap-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_120px]">
                <Field
                    id={`${prefix}-usage`}
                    label="Utilisation"
                    error={errors.usage}
                >
                    <Input
                        id={`${prefix}-usage`}
                        value={data.usage}
                        onChange={(e) => setData('usage', e.target.value)}
                        className="font-mono"
                        placeholder="/commande option [facultative]"
                        maxLength={255}
                    />
                </Field>
                <Field
                    id={`${prefix}-permission`}
                    label="Permission"
                    error={errors.permission}
                >
                    <Input
                        id={`${prefix}-permission`}
                        value={data.permission}
                        onChange={(e) => setData('permission', e.target.value)}
                        placeholder="Réservée aux membres ayant : …"
                        maxLength={255}
                    />
                </Field>
                <Field
                    id={`${prefix}-position`}
                    label="Position"
                    error={errors.position}
                >
                    <Input
                        id={`${prefix}-position`}
                        type="number"
                        min={0}
                        value={data.position}
                        onChange={(e) => setData('position', e.target.value)}
                    />
                </Field>
            </div>

            <fieldset className="m-0 grid gap-2 border-0 p-0">
                <legend className="mb-2 text-sm font-medium">Options</legend>
                {data.options.map((option, index) => (
                    <div
                        key={index}
                        className="grid gap-2 sm:grid-cols-[160px_160px_minmax(0,1fr)_auto]"
                    >
                        <Input
                            aria-label={`Nom de l’option ${index + 1}`}
                            value={option.name}
                            onChange={(e) =>
                                setOption(index, 'name', e.target.value)
                            }
                            placeholder="nom"
                            className="font-mono"
                            maxLength={50}
                        />
                        <Input
                            aria-label={`Type de l’option ${index + 1}`}
                            value={option.type}
                            onChange={(e) =>
                                setOption(index, 'type', e.target.value)
                            }
                            placeholder="texte, obligatoire"
                            maxLength={80}
                        />
                        <Input
                            aria-label={`Description de l’option ${index + 1}`}
                            value={option.description}
                            onChange={(e) =>
                                setOption(index, 'description', e.target.value)
                            }
                            placeholder="description"
                            maxLength={255}
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={() =>
                                setData(
                                    'options',
                                    data.options.filter((_, i) => i !== index),
                                )
                            }
                            aria-label={`Retirer l’option ${index + 1}`}
                        >
                            <X aria-hidden />
                        </Button>
                    </div>
                ))}
                <div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() =>
                            setData('options', [
                                ...data.options,
                                { name: '', type: '', description: '' },
                            ])
                        }
                    >
                        <Plus aria-hidden />
                        Ajouter une option
                    </Button>
                </div>
                {optionError && (
                    <p className="m-0 text-sm text-red-600 dark:text-red-400">
                        {optionError}
                    </p>
                )}
                {command && command.subcommands_count > 0 && (
                    <p className="m-0 text-xs text-muted-foreground">
                        Ses {command.subcommands_count} sous-commandes, reprises
                        du dépôt du bot, sont conservées telles quelles.
                    </p>
                )}
            </fieldset>

            <div className="flex flex-wrap gap-2">
                <Button type="submit" disabled={processing}>
                    {processing && <Spinner />}
                    {command ? 'Enregistrer' : 'Ajouter la commande'}
                </Button>
                {command && (
                    <Button type="button" variant="ghost" onClick={onDone}>
                        Annuler
                    </Button>
                )}
            </div>
        </form>
    );
}

export default function AdminBotCommands({
    filters,
    commands,
    modules,
}: Props) {
    const [form, setForm] = useState(filters);
    const [editing, setEditing] = useState<number | null>(null);
    const active = filters.q !== '' || filters.module !== '';
    const label = (key: string) =>
        modules.find((m) => m.value === key)?.label ?? key;

    const apply = (next: typeof filters) => {
        setForm(next);
        router.get(
            '/admin/bot/commandes',
            Object.fromEntries(
                Object.entries(next).filter(([, value]) => value !== ''),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const groups = commands.reduce<Record<string, Command[]>>(
        (acc, command) => {
            (acc[command.module] ??= []).push(command);

            return acc;
        },
        {},
    );

    return (
        <>
            <Head title="Commandes du bot" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Bot Discord"
                    description="Commandes affichées sur /bot/commandes. Les modifier ici ne change pas le bot."
                />
                <BotAdminNav />

                <form
                    role="search"
                    className="flex flex-wrap items-end gap-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        apply(form);
                    }}
                >
                    <div className="relative min-w-56 flex-1">
                        <label htmlFor="q" className="sr-only">
                            Rechercher une commande
                        </label>
                        <Search
                            aria-hidden
                            className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <input
                            id="q"
                            type="search"
                            value={form.q}
                            onChange={(e) =>
                                setForm({ ...form, q: e.target.value })
                            }
                            placeholder="Rechercher une commande…"
                            className={cn(controlClass, 'h-9 pl-9')}
                        />
                    </div>
                    <label className="sr-only" htmlFor="module">
                        Module
                    </label>
                    <select
                        id="module"
                        value={form.module}
                        onChange={(e) =>
                            apply({ ...form, module: e.target.value })
                        }
                        className={cn(controlClass, 'h-9 w-auto py-0')}
                    >
                        <option value="">Tous les modules</option>
                        {modules.map((m) => (
                            <option key={m.value} value={m.value}>
                                {m.label}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" variant="secondary" className="h-9">
                        Filtrer
                    </Button>
                    {active && (
                        <Button
                            type="button"
                            variant="ghost"
                            className="h-9"
                            onClick={() => apply({ q: '', module: '' })}
                        >
                            Effacer
                        </Button>
                    )}
                </form>

                {commands.length === 0 && (
                    <p className="m-0 rounded-xl border border-dashed border-border p-8 text-center text-sm text-muted-foreground">
                        {active
                            ? 'Aucune commande ne correspond à ces filtres.'
                            : 'Aucune commande pour le moment.'}
                    </p>
                )}

                {Object.entries(groups).map(([module, items]) => (
                    <section
                        key={module}
                        aria-labelledby={`module-${module}`}
                        className="overflow-hidden rounded-xl border border-border bg-card"
                    >
                        <h2
                            id={`module-${module}`}
                            className="m-0 flex items-baseline gap-2 border-b border-separator px-4 py-3 font-sans text-sm font-medium"
                        >
                            {label(module)}
                            <span className="font-mono text-xs font-normal text-muted-foreground">
                                {module} · {items.length}
                            </span>
                        </h2>
                        <ul className="m-0 list-none p-0">
                            {items.map((command) => (
                                <li
                                    key={command.id}
                                    className="border-b border-separator px-4 py-3 last:border-b-0"
                                >
                                    {editing === command.id ? (
                                        <CommandForm
                                            command={command}
                                            modules={modules}
                                            onDone={() => setEditing(null)}
                                        />
                                    ) : (
                                        <div className="flex flex-wrap items-start gap-3">
                                            <div className="min-w-48 flex-1">
                                                <div className="font-mono text-sm font-medium">
                                                    {command.name}
                                                </div>
                                                <div className="text-sm text-muted-foreground">
                                                    {command.description ??
                                                        'Sans description'}
                                                </div>
                                                <div className="font-mono text-xs text-muted-foreground">
                                                    {command.options.length}{' '}
                                                    option
                                                    {command.options.length > 1
                                                        ? 's'
                                                        : ''}
                                                    {command.subcommands_count >
                                                        0 &&
                                                        ` · ${command.subcommands_count} sous-commandes`}
                                                    {command.source &&
                                                        ` · ${command.source.toLowerCase()}`}
                                                </div>
                                            </div>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    setEditing(command.id)
                                                }
                                                aria-label={`Modifier ${command.name}`}
                                            >
                                                <Pencil aria-hidden />
                                            </Button>
                                            <ConfirmAction
                                                trigger={
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        aria-label={`Retirer ${command.name}`}
                                                    >
                                                        <Trash2 aria-hidden />
                                                    </Button>
                                                }
                                                title={`Retirer ${command.name} du portail ?`}
                                                description="La commande disparaît de la page /bot/commandes. Le bot n'est pas modifié."
                                                confirmLabel="Retirer"
                                                href={`/admin/bot/commandes/${command.id}`}
                                            />
                                        </div>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </section>
                ))}

                <section
                    aria-labelledby="ajout"
                    className="flex flex-col gap-4 rounded-xl border border-border bg-card p-5"
                >
                    <h2 id="ajout" className="m-0 text-lg">
                        Nouvelle commande
                    </h2>
                    <CommandForm modules={modules} />
                </section>
            </div>
        </>
    );
}

AdminBotCommands.layout = {
    breadcrumbs: botBreadcrumbs('Commandes', '/admin/bot/commandes'),
};
