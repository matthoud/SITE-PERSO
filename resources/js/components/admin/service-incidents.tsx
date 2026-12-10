import { router, useForm } from '@inertiajs/react';
import { CircleCheck, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmAction from '@/components/admin/confirm-action';
import Field, { controlClass } from '@/components/admin/field';
import { serviceTone, StatusLabel } from '@/components/portal/status';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatDate } from '@/lib/format';
import type { Labelled, ServiceStatus } from '@/types';

export type IncidentRow = {
    id: number;
    status: ServiceStatus;
    title: string;
    note: string | null;
    started_at: string;
    ended_at: string | null;
    is_public: boolean;
    url: string;
};

type IncidentData = {
    status: string;
    title: string;
    note: string;
    started_at: string;
    ended_at: string;
    is_public: boolean;
};

/** Heure locale au format attendu par un champ datetime-local. */
const nowLocal = (): string => {
    const d = new Date();
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());

    return d.toISOString().slice(0, 16);
};

const time = (value: string): string => value.slice(11, 16);

function IncidentForm({
    serviceId,
    incident,
    statuses,
    onDone,
}: {
    serviceId: number;
    incident?: IncidentRow;
    statuses: Labelled[];
    onDone: () => void;
}) {
    const prefix = incident ? `incident-${incident.id}` : 'incident-new';
    const form = useForm<IncidentData>({
        status: incident?.status ?? 'degraded',
        title: incident?.title ?? '',
        note: incident?.note ?? '',
        started_at: incident?.started_at ?? nowLocal(),
        ended_at: incident?.ended_at ?? '',
        is_public: incident?.is_public ?? true,
    });
    const { data, setData, errors, processing } = form;

    const submit = () => {
        const options = {
            errorBag: 'incident',
            preserveScroll: true,
            onSuccess: onDone,
        };

        if (incident) {
            form.put(incident.url, options);
        } else {
            form.post(`/admin/services/${serviceId}/incidents`, options);
        }
    };

    return (
        <div
            className="grid gap-4"
            onKeyDown={(event) => {
                if (
                    event.key === 'Enter' &&
                    event.target instanceof HTMLInputElement &&
                    event.target.type !== 'checkbox'
                ) {
                    event.preventDefault();
                    submit();
                }
            }}
        >
            <div className="grid gap-4 sm:grid-cols-[180px_minmax(0,1fr)]">
                <Field
                    id={`${prefix}-status`}
                    label="Type"
                    error={errors.status}
                >
                    <select
                        id={`${prefix}-status`}
                        value={data.status}
                        onChange={(e) => setData('status', e.target.value)}
                        className={controlClass}
                    >
                        {statuses.map((s) => (
                            <option key={s.value} value={s.value}>
                                {s.label}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field
                    id={`${prefix}-title`}
                    label="Titre"
                    error={errors.title}
                >
                    <Input
                        id={`${prefix}-title`}
                        value={data.title}
                        onChange={(e) => setData('title', e.target.value)}
                        maxLength={255}
                        placeholder="Lenteurs à l’ouverture des pages"
                        aria-invalid={!!errors.title}
                    />
                </Field>
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
                <Field
                    id={`${prefix}-start`}
                    label="Début"
                    error={errors.started_at}
                >
                    <Input
                        id={`${prefix}-start`}
                        type="datetime-local"
                        value={data.started_at}
                        onChange={(e) => setData('started_at', e.target.value)}
                    />
                </Field>
                <Field
                    id={`${prefix}-end`}
                    label="Fin"
                    error={errors.ended_at}
                    hint="Vide : incident en cours."
                >
                    <Input
                        id={`${prefix}-end`}
                        type="datetime-local"
                        value={data.ended_at}
                        onChange={(e) => setData('ended_at', e.target.value)}
                    />
                </Field>
            </div>
            <Field
                id={`${prefix}-note`}
                label="Explication"
                error={errors.note}
                hint="Affichée aux visiteurs si l’incident est public."
            >
                <textarea
                    id={`${prefix}-note`}
                    rows={3}
                    maxLength={5000}
                    value={data.note}
                    onChange={(e) => setData('note', e.target.value)}
                    className={controlClass}
                />
            </Field>
            <label className="flex items-start gap-2 text-sm">
                <input
                    type="checkbox"
                    checked={data.is_public}
                    onChange={(e) => setData('is_public', e.target.checked)}
                    className="mt-1 accent-primary"
                />
                <span>
                    Afficher sur le site
                    <span className="block text-xs text-muted-foreground">
                        Décoché : visible seulement ici.
                    </span>
                </span>
            </label>
            <div className="flex flex-wrap gap-2">
                <Button type="button" onClick={submit} disabled={processing}>
                    {processing && <Spinner />}
                    {incident
                        ? 'Enregistrer l’incident'
                        : 'Déclarer l’incident'}
                </Button>
                <Button type="button" variant="ghost" onClick={onDone}>
                    Annuler
                </Button>
            </div>
        </div>
    );
}

/** Incidents d'un service : en cours d'abord, puis les plus récents. */
export default function ServiceIncidents({
    serviceId,
    incidents,
    statuses,
}: {
    serviceId: number;
    incidents: IncidentRow[];
    statuses: Labelled[];
}) {
    const [editing, setEditing] = useState<number | null>(null);
    const [adding, setAdding] = useState(false);
    const label = (value: string) =>
        statuses.find((s) => s.value === value)?.label ?? value;

    return (
        <section
            aria-labelledby="incidents"
            className="flex flex-col gap-4 rounded-xl border border-border bg-card p-4"
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2
                    id="incidents"
                    className="m-0 font-sans text-sm font-medium"
                >
                    Incidents
                </h2>
                {!adding && (
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => setAdding(true)}
                    >
                        <Plus aria-hidden />
                        Déclarer un incident
                    </Button>
                )}
            </div>

            {adding && (
                <div className="rounded-lg border border-dashed border-border p-4">
                    <IncidentForm
                        serviceId={serviceId}
                        statuses={statuses}
                        onDone={() => setAdding(false)}
                    />
                </div>
            )}

            {incidents.length === 0 && !adding && (
                <p className="m-0 text-sm text-muted-foreground">
                    Aucun incident. Un incident public apparaît sur la page
                    d’état et sur la fiche du service.
                </p>
            )}

            {incidents.length > 0 && (
                <ul className="m-0 flex list-none flex-col p-0">
                    {incidents.map((incident) => (
                        <li
                            key={incident.id}
                            className="border-b border-separator py-3 last:border-b-0"
                        >
                            {editing === incident.id ? (
                                <IncidentForm
                                    serviceId={serviceId}
                                    incident={incident}
                                    statuses={statuses}
                                    onDone={() => setEditing(null)}
                                />
                            ) : (
                                <div className="flex flex-wrap items-start gap-3">
                                    <div className="min-w-48 flex-1">
                                        <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                                            <StatusLabel
                                                tone={
                                                    incident.ended_at
                                                        ? 'muted'
                                                        : serviceTone[
                                                              incident.status
                                                          ]
                                                }
                                            >
                                                {incident.ended_at
                                                    ? 'Résolu'
                                                    : label(incident.status)}
                                            </StatusLabel>
                                            <span className="text-sm font-medium">
                                                {incident.title}
                                            </span>
                                            {!incident.is_public && (
                                                <span className="text-xs text-muted-foreground">
                                                    (non affiché)
                                                </span>
                                            )}
                                        </div>
                                        <div className="font-mono text-xs text-muted-foreground">
                                            {formatDate(incident.started_at)}{' '}
                                            {time(incident.started_at)}
                                            {incident.ended_at
                                                ? ` → ${formatDate(incident.ended_at)} ${time(incident.ended_at)}`
                                                : ' → en cours'}
                                        </div>
                                    </div>
                                    {!incident.ended_at && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() =>
                                                router.post(
                                                    `${incident.url}/clore`,
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <CircleCheck aria-hidden />
                                            Clore maintenant
                                        </Button>
                                    )}
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => setEditing(incident.id)}
                                        aria-label={`Modifier l’incident « ${incident.title} »`}
                                    >
                                        <Pencil aria-hidden />
                                    </Button>
                                    <ConfirmAction
                                        trigger={
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                aria-label={`Supprimer l’incident « ${incident.title} »`}
                                            >
                                                <Trash2 aria-hidden />
                                            </Button>
                                        }
                                        title="Supprimer cet incident ?"
                                        description="Il disparaît de l’historique public. Pour garder une trace, clos-le plutôt. Cette suppression est définitive."
                                        confirmLabel="Supprimer"
                                        href={incident.url}
                                    />
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
