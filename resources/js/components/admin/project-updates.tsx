import { useForm } from '@inertiajs/react';
import { CalendarClock, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmAction from '@/components/admin/confirm-action';
import Field, { controlClass } from '@/components/admin/field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatDate } from '@/lib/format';

export type ProjectUpdateRow = {
    id: number;
    version: string | null;
    title: string;
    body: string | null;
    published_at: string | null;
    is_future: boolean;
    url: string;
};

type UpdateData = {
    version: string;
    title: string;
    body: string;
    published_at: string;
};

/** Formulaire d'ajout ou de modification d'une évolution (sac d'erreurs séparé de la fiche projet). */
function UpdateForm({
    projectId,
    update,
    onDone,
}: {
    projectId: number;
    update?: ProjectUpdateRow;
    onDone?: () => void;
}) {
    const prefix = update ? `update-${update.id}` : 'update-new';
    const form = useForm<UpdateData>({
        version: update?.version ?? '',
        title: update?.title ?? '',
        body: update?.body ?? '',
        published_at: update?.published_at ?? '',
    });
    const { data, setData, errors, processing } = form;

    const submit = () => {
        const options = {
            errorBag: 'projectUpdate',
            preserveScroll: true,
            onSuccess: () => {
                if (update) {
                    onDone?.();
                } else {
                    form.reset();
                }
            },
        };

        if (update) {
            form.put(update.url, options);
        } else {
            form.post(`/admin/projets/${projectId}/evolutions`, options);
        }
    };

    return (
        <div
            className="grid gap-4"
            onKeyDown={(event) => {
                // La fiche projet capte Ctrl+S : ici, Entrée dans un champ court enregistre l'évolution.
                if (
                    event.key === 'Enter' &&
                    event.target instanceof HTMLInputElement
                ) {
                    event.preventDefault();
                    submit();
                }
            }}
        >
            <div className="grid gap-4 sm:grid-cols-[140px_minmax(0,1fr)_220px]">
                <Field
                    id={`${prefix}-version`}
                    label="Version"
                    error={errors.version}
                >
                    <Input
                        id={`${prefix}-version`}
                        value={data.version}
                        onChange={(e) => setData('version', e.target.value)}
                        placeholder="v1.2.0"
                        maxLength={40}
                        className="font-mono"
                    />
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
                        aria-invalid={!!errors.title}
                    />
                </Field>
                <Field
                    id={`${prefix}-date`}
                    label="Date"
                    error={errors.published_at}
                    hint="Vide : maintenant."
                >
                    <Input
                        id={`${prefix}-date`}
                        type="datetime-local"
                        value={data.published_at}
                        onChange={(e) =>
                            setData('published_at', e.target.value)
                        }
                    />
                </Field>
            </div>
            <Field
                id={`${prefix}-body`}
                label="Détail"
                error={errors.body}
                hint="Markdown accepté."
            >
                <textarea
                    id={`${prefix}-body`}
                    rows={3}
                    maxLength={20000}
                    value={data.body}
                    onChange={(e) => setData('body', e.target.value)}
                    className={controlClass}
                />
            </Field>
            <div className="flex flex-wrap gap-2">
                <Button type="button" onClick={submit} disabled={processing}>
                    {processing && <Spinner />}
                    {update ? 'Enregistrer l’évolution' : 'Ajouter l’évolution'}
                </Button>
                {update && (
                    <Button type="button" variant="ghost" onClick={onDone}>
                        Annuler
                    </Button>
                )}
            </div>
        </div>
    );
}

/** Historique des évolutions d'un projet, affiché sur sa page publique. */
export default function ProjectUpdates({
    projectId,
    updates,
}: {
    projectId: number;
    updates: ProjectUpdateRow[];
}) {
    const [editing, setEditing] = useState<number | null>(null);
    const [adding, setAdding] = useState(false);

    return (
        <section
            aria-labelledby="evolutions"
            className="flex flex-col gap-4 rounded-xl border border-border bg-card p-4"
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2
                    id="evolutions"
                    className="m-0 font-sans text-sm font-medium"
                >
                    Évolutions
                </h2>
                {!adding && (
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => setAdding(true)}
                    >
                        <Plus aria-hidden />
                        Ajouter une évolution
                    </Button>
                )}
            </div>

            {updates.length === 0 && !adding && (
                <p className="m-0 text-sm text-muted-foreground">
                    Aucune évolution. Chaque entrée apparaît dans l’historique
                    de la page publique du projet.
                </p>
            )}

            {adding && (
                <div className="rounded-lg border border-dashed border-border p-4">
                    <UpdateForm
                        projectId={projectId}
                        onDone={() => setAdding(false)}
                    />
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="mt-2"
                        onClick={() => setAdding(false)}
                    >
                        Fermer
                    </Button>
                </div>
            )}

            {updates.length > 0 && (
                <ul className="m-0 flex list-none flex-col p-0">
                    {updates.map((update) => (
                        <li
                            key={update.id}
                            className="border-b border-separator py-3 last:border-b-0"
                        >
                            {editing === update.id ? (
                                <UpdateForm
                                    projectId={projectId}
                                    update={update}
                                    onDone={() => setEditing(null)}
                                />
                            ) : (
                                <div className="flex items-start gap-3">
                                    <div className="min-w-0 flex-1">
                                        <div className="text-sm font-medium">
                                            {update.version && (
                                                <span className="mr-2 font-mono text-xs text-muted-foreground">
                                                    {update.version}
                                                </span>
                                            )}
                                            {update.title}
                                        </div>
                                        <div className="flex items-center gap-1.5 font-mono text-xs text-muted-foreground">
                                            {update.is_future && (
                                                <CalendarClock
                                                    className="size-3.5"
                                                    aria-label="Programmée"
                                                />
                                            )}
                                            {update.published_at
                                                ? formatDate(
                                                      update.published_at,
                                                  )
                                                : 'sans date'}
                                            {update.is_future &&
                                                ' · programmée'}
                                        </div>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => setEditing(update.id)}
                                        aria-label={`Modifier l’évolution « ${update.title} »`}
                                    >
                                        <Pencil aria-hidden />
                                    </Button>
                                    <ConfirmAction
                                        trigger={
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                aria-label={`Supprimer l’évolution « ${update.title} »`}
                                            >
                                                <Trash2 aria-hidden />
                                            </Button>
                                        }
                                        title="Supprimer cette évolution ?"
                                        description="Elle disparaît de l’historique public. Cette suppression est définitive."
                                        confirmLabel="Supprimer"
                                        href={update.url}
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
