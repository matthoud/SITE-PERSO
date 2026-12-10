import { Head, useForm } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import BotAdminNav, { botBreadcrumbs } from '@/components/admin/bot-admin-nav';
import ConfirmAction from '@/components/admin/confirm-action';
import Field, { controlClass } from '@/components/admin/field';
import PageHeader from '@/components/admin/page-header';
import { ActivationBadge } from '@/components/bot/bot-nav';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';

type Feature = {
    id: number;
    module: string | null;
    title: string;
    description: string | null;
    is_upcoming: boolean;
    requires_activation: boolean;
    status: string;
    position: number;
    commands_count: number;
};

type Props = {
    features: Feature[];
    orphans: string[];
};

function FeatureForm({
    feature,
    upcoming,
    onDone,
}: {
    feature?: Feature;
    upcoming: boolean;
    onDone?: () => void;
}) {
    const prefix = feature
        ? `feature-${feature.id}`
        : `feature-new-${upcoming}`;
    const form = useForm({
        title: feature?.title ?? '',
        module: feature?.module ?? '',
        description: feature?.description ?? '',
        is_upcoming: feature?.is_upcoming ?? upcoming,
        requires_activation: feature?.requires_activation ?? false,
        status: feature?.status ?? 'published',
        position: feature ? String(feature.position) : '',
    });
    const { data, setData, errors, processing } = form;

    return (
        <form
            className="grid gap-4"
            onSubmit={(event) => {
                event.preventDefault();
                form.transform((values) => ({
                    ...values,
                    module: values.module === '' ? null : values.module,
                    position:
                        values.position === '' ? null : Number(values.position),
                }));
                const options = {
                    preserveScroll: true,
                    onSuccess: () => (feature ? onDone?.() : form.reset()),
                };

                if (feature) {
                    form.put(`/admin/bot/modules/${feature.id}`, options);
                } else {
                    form.post('/admin/bot/modules', options);
                }
            }}
        >
            <div className="grid gap-4 md:grid-cols-[minmax(0,1fr)_200px_120px]">
                <Field
                    id={`${prefix}-title`}
                    label="Titre"
                    error={errors.title}
                >
                    <Input
                        id={`${prefix}-title`}
                        value={data.title}
                        onChange={(e) => setData('title', e.target.value)}
                        required
                        maxLength={255}
                    />
                </Field>
                <Field
                    id={`${prefix}-module`}
                    label="Clé du module"
                    error={errors.module}
                    hint={
                        data.is_upcoming
                            ? 'Facultative pour une fonctionnalité à venir.'
                            : 'Celle des commandes, par exemple « moderation ».'
                    }
                >
                    <Input
                        id={`${prefix}-module`}
                        value={data.module}
                        onChange={(e) => setData('module', e.target.value)}
                        className="font-mono"
                        maxLength={40}
                        aria-invalid={!!errors.module}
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
            <Field
                id={`${prefix}-description`}
                label="Description"
                error={errors.description}
            >
                <textarea
                    id={`${prefix}-description`}
                    rows={2}
                    maxLength={1000}
                    value={data.description}
                    onChange={(e) => setData('description', e.target.value)}
                    className={controlClass}
                />
            </Field>
            <div className="flex flex-wrap items-center gap-x-6 gap-y-3 text-sm">
                <label className="flex items-center gap-2">
                    <input
                        type="checkbox"
                        checked={data.status === 'published'}
                        onChange={(e) =>
                            setData(
                                'status',
                                e.target.checked ? 'published' : 'draft',
                            )
                        }
                        className="accent-primary"
                    />
                    Affiché sur le site
                </label>
                <label className="flex items-center gap-2">
                    <input
                        type="checkbox"
                        checked={data.is_upcoming}
                        onChange={(e) =>
                            setData('is_upcoming', e.target.checked)
                        }
                        className="accent-primary"
                    />
                    À venir (pas encore dans le bot)
                </label>
                {!data.is_upcoming && (
                    <label className="flex items-center gap-2">
                        <input
                            type="checkbox"
                            checked={data.requires_activation}
                            onChange={(e) =>
                                setData('requires_activation', e.target.checked)
                            }
                            className="accent-primary"
                        />
                        À activer sur chaque serveur
                    </label>
                )}
            </div>
            <div className="flex flex-wrap gap-2">
                <Button type="submit" disabled={processing}>
                    {processing && <Spinner />}
                    {feature ? 'Enregistrer' : 'Ajouter'}
                </Button>
                {feature && (
                    <Button type="button" variant="ghost" onClick={onDone}>
                        Annuler
                    </Button>
                )}
            </div>
        </form>
    );
}

function FeatureList({ items, empty }: { items: Feature[]; empty: string }) {
    const [editing, setEditing] = useState<number | null>(null);

    if (items.length === 0) {
        return <p className="m-0 p-4 text-sm text-muted-foreground">{empty}</p>;
    }

    return (
        <ul className="m-0 list-none p-0">
            {items.map((feature) => (
                <li
                    key={feature.id}
                    className="border-b border-separator px-4 py-3 last:border-b-0"
                >
                    {editing === feature.id ? (
                        <FeatureForm
                            feature={feature}
                            upcoming={feature.is_upcoming}
                            onDone={() => setEditing(null)}
                        />
                    ) : (
                        <div className="flex flex-wrap items-start gap-3">
                            <div className="min-w-48 flex-1">
                                <div className="flex flex-wrap items-center gap-2 font-medium">
                                    {feature.title}
                                    {feature.requires_activation && (
                                        <ActivationBadge />
                                    )}
                                    {feature.status !== 'published' && (
                                        <span className="text-xs font-normal text-muted-foreground">
                                            (masqué)
                                        </span>
                                    )}
                                </div>
                                <div className="font-mono text-xs text-muted-foreground">
                                    {feature.module ?? 'sans clé'} · position{' '}
                                    {feature.position}
                                    {!feature.is_upcoming &&
                                        ` · ${feature.commands_count} commande${feature.commands_count > 1 ? 's' : ''}`}
                                </div>
                                {feature.description && (
                                    <p className="m-0 mt-1 text-sm text-muted-foreground">
                                        {feature.description}
                                    </p>
                                )}
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => setEditing(feature.id)}
                                aria-label={`Modifier ${feature.title}`}
                            >
                                <Pencil aria-hidden />
                            </Button>
                            <ConfirmAction
                                trigger={
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        aria-label={`Supprimer ${feature.title}`}
                                    >
                                        <Trash2 aria-hidden />
                                    </Button>
                                }
                                title={`Supprimer « ${feature.title} » ?`}
                                description={
                                    feature.commands_count > 0
                                        ? `Ses ${feature.commands_count} commandes restent affichées, sous le titre par défaut « ${feature.module} ». Le bot n'est pas modifié.`
                                        : "La fiche disparaît du site. Le bot n'est pas modifié."
                                }
                                confirmLabel="Supprimer"
                                href={`/admin/bot/modules/${feature.id}`}
                            />
                        </div>
                    )}
                </li>
            ))}
        </ul>
    );
}

export default function AdminBotModules({ features, orphans }: Props) {
    const modules = features.filter((f) => !f.is_upcoming);
    const upcoming = features.filter((f) => f.is_upcoming);

    return (
        <>
            <Head title="Modules du bot" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Bot Discord"
                    description="Modules présentés sur /bot ; leur clé regroupe les commandes."
                />
                <BotAdminNav />

                {orphans.length > 0 && (
                    <p className="m-0 rounded-xl border border-border bg-card p-4 text-sm text-muted-foreground">
                        Des commandes citent un module sans fiche :{' '}
                        <span className="font-mono text-foreground">
                            {orphans.join(', ')}
                        </span>
                        . Elles s’affichent sous un titre par défaut ; ajoute
                        une fiche avec la même clé pour les présenter.
                    </p>
                )}

                <section
                    aria-labelledby="modules"
                    className="overflow-hidden rounded-xl border border-border bg-card"
                >
                    <h2
                        id="modules"
                        className="m-0 border-b border-separator px-4 py-3 font-sans text-sm font-medium"
                    >
                        Modules ({modules.length})
                    </h2>
                    <FeatureList items={modules} empty="Aucun module." />
                </section>

                <section
                    aria-labelledby="upcoming"
                    className="overflow-hidden rounded-xl border border-border bg-card"
                >
                    <h2
                        id="upcoming"
                        className="m-0 border-b border-separator px-4 py-3 font-sans text-sm font-medium"
                    >
                        À venir ({upcoming.length})
                    </h2>
                    <FeatureList
                        items={upcoming}
                        empty="Aucune fonctionnalité annoncée."
                    />
                </section>

                <section
                    aria-labelledby="ajout"
                    className="flex flex-col gap-4 rounded-xl border border-border bg-card p-5"
                >
                    <h2 id="ajout" className="m-0 text-lg">
                        Nouveau module ou fonctionnalité à venir
                    </h2>
                    <FeatureForm upcoming={false} />
                </section>
            </div>
        </>
    );
}

AdminBotModules.layout = {
    breadcrumbs: botBreadcrumbs('Modules', '/admin/bot/modules'),
};
