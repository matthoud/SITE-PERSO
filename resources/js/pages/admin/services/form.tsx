import { Head, Link, router, useForm } from '@inertiajs/react';
import { ExternalLink, ShieldCheck, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import ConfirmAction from '@/components/admin/confirm-action';
import Field, { controlClass } from '@/components/admin/field';
import PageHeader from '@/components/admin/page-header';
import ServiceIncidents from '@/components/admin/service-incidents';
import type { IncidentRow } from '@/components/admin/service-incidents';
import { serviceTone, StatusLabel } from '@/components/portal/status';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatSince } from '@/lib/format';
import type { Labelled, ServiceStatus } from '@/types';

type ServiceData = {
    name: string;
    slug: string;
    category_id: number | '';
    description: string;
    public_url: string;
    is_public: boolean;
    position: string;
    monitoring: string;
    check_url: string;
    kuma_monitor_id: string;
    manual_status: string;
};

type Props = {
    service:
        | (Record<keyof ServiceData, unknown> & {
              id: number;
              displayed_status: Labelled<ServiceStatus>;
              measured_status: Labelled<ServiceStatus>;
              last_checked_at: string | null;
              last_response_ms: number | null;
              public_url_page: string | null;
              updated_at: string | null;
          })
        | null;
    incidents: IncidentRow[];
    categories: { id: number; name: string; depth: number }[];
    monitorings: Labelled[];
    statuses: Labelled<ServiceStatus>[];
    incident_statuses: Labelled[];
};

const text = (value: unknown): string =>
    typeof value === 'string' ? value : '';

const numberText = (value: unknown): string =>
    typeof value === 'number' ? String(value) : '';

const panel = 'flex flex-col gap-4 rounded-xl border border-border bg-card p-4';
const panelTitle = 'm-0 font-sans text-sm font-medium';

export default function AdminServiceForm({
    service,
    incidents,
    categories,
    monitorings,
    statuses,
    incident_statuses,
}: Props) {
    const [checking, setChecking] = useState(false);
    const form = useForm<ServiceData>({
        name: text(service?.name),
        slug: text(service?.slug),
        category_id:
            typeof service?.category_id === 'number' ? service.category_id : '',
        description: text(service?.description),
        public_url: text(service?.public_url),
        is_public: service ? service.is_public === true : true,
        position: numberText(service?.position),
        monitoring: text(service?.monitoring) || 'none',
        check_url: text(service?.check_url),
        kuma_monitor_id: numberText(service?.kuma_monitor_id),
        manual_status: text(service?.manual_status),
    });
    const { data, setData, errors, processing, isDirty } = form;

    const submit = () => {
        form.transform((values) => ({
            ...values,
            category_id: values.category_id === '' ? null : values.category_id,
            position: values.position === '' ? null : Number(values.position),
            kuma_monitor_id:
                values.kuma_monitor_id === ''
                    ? null
                    : Number(values.kuma_monitor_id),
            manual_status:
                values.manual_status === '' ? null : values.manual_status,
        }));

        if (service) {
            form.put(`/admin/services/${service.id}`, { preserveScroll: true });
        } else {
            form.post('/admin/services');
        }
    };

    // Ctrl+S / Cmd+S enregistre ; quitter la page avec des modifications non enregistrées demande confirmation.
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

    const title = service ? 'Modifier le service' : 'Nouveau service';
    const manual = data.monitoring === 'none';

    return (
        <>
            <Head title={service ? text(service.name) : title} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <form
                    className="flex flex-col gap-6"
                    onSubmit={(event) => {
                        event.preventDefault();
                        submit();
                    }}
                >
                    <PageHeader
                        title={title}
                        description={
                            service?.updated_at ? (
                                <span className="inline-flex flex-wrap items-center gap-3">
                                    <StatusLabel
                                        tone={
                                            serviceTone[
                                                service.displayed_status.value
                                            ]
                                        }
                                    >
                                        {service.displayed_status.label}
                                    </StatusLabel>
                                    <span>
                                        enregistré il y a{' '}
                                        {formatSince(service.updated_at)}
                                    </span>
                                </span>
                            ) : (
                                'Un service masqué n’apparaît ni sur la page d’état ni dans les statistiques publiques.'
                            )
                        }
                        actions={
                            <>
                                {service?.public_url_page && (
                                    <Button asChild variant="outline">
                                        <a
                                            href={service.public_url_page}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            <ExternalLink aria-hidden />
                                            Voir sur le site
                                        </a>
                                    </Button>
                                )}
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Enregistrer
                                </Button>
                            </>
                        }
                    />

                    <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
                        <div className="flex min-w-0 flex-col gap-5">
                            <Field id="name" label="Nom" error={errors.name}>
                                <Input
                                    id="name"
                                    value={data.name}
                                    onChange={(e) =>
                                        setData('name', e.target.value)
                                    }
                                    required
                                    maxLength={255}
                                    aria-invalid={!!errors.name}
                                />
                            </Field>
                            <Field
                                id="description"
                                label="Description"
                                error={errors.description}
                                hint="Ce que propose le service, en une ou deux phrases."
                            >
                                <textarea
                                    id="description"
                                    rows={3}
                                    maxLength={2000}
                                    value={data.description}
                                    onChange={(e) =>
                                        setData('description', e.target.value)
                                    }
                                    className={controlClass}
                                />
                            </Field>
                            <Field
                                id="public_url"
                                label="Adresse publique"
                                error={errors.public_url}
                                hint="Lien « Ouvrir le service » montré aux visiteurs. Vide : aucun lien."
                            >
                                <Input
                                    id="public_url"
                                    type="url"
                                    value={data.public_url}
                                    onChange={(e) =>
                                        setData('public_url', e.target.value)
                                    }
                                    placeholder="https://"
                                    aria-invalid={!!errors.public_url}
                                />
                            </Field>

                            <section className={panel}>
                                <h2 className={panelTitle}>État</h2>
                                <div className="grid items-start gap-4 md:grid-cols-2">
                                    <Field
                                        id="monitoring"
                                        label="Surveillance"
                                        error={errors.monitoring}
                                    >
                                        <select
                                            id="monitoring"
                                            value={data.monitoring}
                                            onChange={(e) =>
                                                setData(
                                                    'monitoring',
                                                    e.target.value,
                                                )
                                            }
                                            className={controlClass}
                                        >
                                            {monitorings.map((m) => (
                                                <option
                                                    key={m.value}
                                                    value={m.value}
                                                >
                                                    {m.label}
                                                </option>
                                            ))}
                                        </select>
                                    </Field>
                                    <Field
                                        id="manual_status"
                                        label="Statut manuel"
                                        error={errors.manual_status}
                                        hint={
                                            manual
                                                ? 'Seul statut affiché pour un service sans surveillance.'
                                                : '« En maintenance » prime sur la mesure ; les autres valeurs ne servent qu’en statut manuel.'
                                        }
                                    >
                                        <select
                                            id="manual_status"
                                            value={data.manual_status}
                                            onChange={(e) =>
                                                setData(
                                                    'manual_status',
                                                    e.target.value,
                                                )
                                            }
                                            className={controlClass}
                                        >
                                            <option value="">Aucun</option>
                                            {statuses.map((s) => (
                                                <option
                                                    key={s.value}
                                                    value={s.value}
                                                >
                                                    {s.label}
                                                </option>
                                            ))}
                                        </select>
                                    </Field>
                                </div>
                                {data.monitoring === 'http' && (
                                    <Field
                                        id="check_url"
                                        label="Adresse à vérifier"
                                        error={errors.check_url}
                                    >
                                        <Input
                                            id="check_url"
                                            type="url"
                                            value={data.check_url}
                                            onChange={(e) =>
                                                setData(
                                                    'check_url',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="https://"
                                            className="font-mono"
                                            aria-invalid={!!errors.check_url}
                                        />
                                    </Field>
                                )}
                                {data.monitoring === 'uptime_kuma' && (
                                    <Field
                                        id="kuma_monitor_id"
                                        label="Identifiant de la sonde Uptime Kuma"
                                        error={errors.kuma_monitor_id}
                                    >
                                        <Input
                                            id="kuma_monitor_id"
                                            type="number"
                                            min={1}
                                            value={data.kuma_monitor_id}
                                            onChange={(e) =>
                                                setData(
                                                    'kuma_monitor_id',
                                                    e.target.value,
                                                )
                                            }
                                            className="font-mono"
                                            aria-invalid={
                                                !!errors.kuma_monitor_id
                                            }
                                        />
                                    </Field>
                                )}
                                {!manual && (
                                    <p className="m-0 flex items-start gap-2 text-xs text-muted-foreground">
                                        <ShieldCheck
                                            className="mt-0.5 size-3.5 shrink-0"
                                            aria-hidden
                                        />
                                        <span>
                                            Ce réglage reste dans
                                            l’administration : il n’est jamais
                                            envoyé aux visiteurs. Le portail la
                                            vérifie toutes les 5 minutes (tâche
                                            planifiée).
                                        </span>
                                    </p>
                                )}
                                {service && !manual && (
                                    <p className="m-0 text-sm text-muted-foreground">
                                        Dernière mesure :{' '}
                                        <StatusLabel
                                            tone={
                                                serviceTone[
                                                    service.measured_status
                                                        .value
                                                ]
                                            }
                                        >
                                            {service.measured_status.label}
                                        </StatusLabel>
                                        {service.last_checked_at
                                            ? ` · il y a ${formatSince(service.last_checked_at)}`
                                            : ' · aucune mesure'}
                                        {service.last_response_ms !== null &&
                                            ` · ${service.last_response_ms} ms`}
                                    </p>
                                )}
                                {service &&
                                    service.monitoring === 'http' &&
                                    data.monitoring === 'http' && (
                                        <div>
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                disabled={checking}
                                                onClick={() =>
                                                    router.post(
                                                        `/admin/services/${service.id}/verifier`,
                                                        {},
                                                        {
                                                            preserveScroll: true,
                                                            onStart: () =>
                                                                setChecking(
                                                                    true,
                                                                ),
                                                            onFinish: () =>
                                                                setChecking(
                                                                    false,
                                                                ),
                                                        },
                                                    )
                                                }
                                            >
                                                {checking && <Spinner />}
                                                Vérifier maintenant
                                            </Button>
                                        </div>
                                    )}
                            </section>
                        </div>

                        <aside className="flex flex-col gap-5">
                            <section className={panel}>
                                <h2 className={panelTitle}>Affichage</h2>
                                <label className="flex items-start gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={data.is_public}
                                        onChange={(e) =>
                                            setData(
                                                'is_public',
                                                e.target.checked,
                                            )
                                        }
                                        className="mt-1 accent-primary"
                                    />
                                    <span>
                                        Afficher sur le site
                                        <span className="block text-xs text-muted-foreground">
                                            Décoché : le service reste suivi
                                            ici, mais les visiteurs ne le voient
                                            pas.
                                        </span>
                                    </span>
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
                                    id="category_id"
                                    label="Catégorie"
                                    error={errors.category_id}
                                >
                                    <select
                                        id="category_id"
                                        value={
                                            data.category_id === ''
                                                ? ''
                                                : String(data.category_id)
                                        }
                                        onChange={(e) =>
                                            setData(
                                                'category_id',
                                                e.target.value === ''
                                                    ? ''
                                                    : Number(e.target.value),
                                            )
                                        }
                                        className={controlClass}
                                    >
                                        <option value="">Sans catégorie</option>
                                        {categories.map((c) => (
                                            <option
                                                key={c.id}
                                                value={String(c.id)}
                                            >
                                                {'— '.repeat(c.depth)}
                                                {c.name}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field
                                    id="slug"
                                    label="Adresse de la fiche"
                                    error={errors.slug}
                                    hint={
                                        service
                                            ? 'Changer l’adresse casse les liens déjà partagés.'
                                            : 'Vide : calculée à partir du nom.'
                                    }
                                >
                                    <Input
                                        id="slug"
                                        value={data.slug}
                                        onChange={(e) =>
                                            setData('slug', e.target.value)
                                        }
                                        placeholder="mon-service"
                                        className="font-mono"
                                        aria-invalid={!!errors.slug}
                                    />
                                </Field>
                            </section>
                        </aside>
                    </div>
                </form>

                {service ? (
                    <ServiceIncidents
                        serviceId={service.id}
                        incidents={incidents}
                        statuses={incident_statuses}
                    />
                ) : (
                    <p className="m-0 rounded-xl border border-dashed border-border p-4 text-sm text-muted-foreground">
                        Les incidents pourront être déclarés après le premier
                        enregistrement.
                    </p>
                )}

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className="m-0 text-xs text-muted-foreground">
                        Astuce :{' '}
                        <kbd className="rounded border border-border px-1 font-mono">
                            Ctrl
                        </kbd>{' '}
                        +{' '}
                        <kbd className="rounded border border-border px-1 font-mono">
                            S
                        </kbd>{' '}
                        enregistre la fiche.{' '}
                        <Link
                            href="/admin/services"
                            className="underline-offset-2 hover:underline"
                        >
                            Retour à la liste
                        </Link>
                    </p>
                    {service && (
                        <ConfirmAction
                            trigger={
                                <Button
                                    type="button"
                                    variant="ghost"
                                    className="text-red-600 hover:text-red-600 dark:text-red-400"
                                >
                                    <Trash2 aria-hidden />
                                    Supprimer le service
                                </Button>
                            }
                            title="Supprimer ce service ?"
                            description="Il disparaît du site et de l'administration, avec ses statistiques. Il reste conservé en base (suppression réversible), mais aucun écran ne permet encore de le récupérer."
                            confirmLabel="Supprimer"
                            href={`/admin/services/${service.id}`}
                        />
                    )}
                </div>
            </div>
        </>
    );
}

AdminServiceForm.layout = {
    breadcrumbs: [
        { title: 'Tableau de bord', href: '/espace' },
        { title: 'Services', href: '/admin/services' },
    ],
};
