import { Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmAction from '@/components/admin/confirm-action';
import { Button } from '@/components/ui/button';

/**
 * Ligne d'une liste modifiable sur place : affichage, bouton « Modifier » qui
 * remplace la ligne par son formulaire, et suppression confirmée.
 */
export default function EditableRow({
    label,
    view,
    form,
    deleteHref,
    deleteTitle,
    deleteDescription,
}: {
    label: string;
    view: React.ReactNode;
    form: (done: () => void) => React.ReactNode;
    deleteHref?: string;
    deleteTitle?: string;
    deleteDescription?: React.ReactNode;
}) {
    const [editing, setEditing] = useState(false);

    if (editing) {
        return <>{form(() => setEditing(false))}</>;
    }

    return (
        <div className="flex flex-wrap items-start gap-3">
            <div className="min-w-48 flex-1">{view}</div>
            <Button
                type="button"
                variant="ghost"
                size="sm"
                onClick={() => setEditing(true)}
                aria-label={`Modifier ${label}`}
            >
                <Pencil aria-hidden />
            </Button>
            {deleteHref && (
                <ConfirmAction
                    trigger={
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            aria-label={`Supprimer ${label}`}
                        >
                            <Trash2 aria-hidden />
                        </Button>
                    }
                    title={deleteTitle ?? `Supprimer ${label} ?`}
                    description={deleteDescription ?? ''}
                    confirmLabel="Supprimer"
                    href={deleteHref}
                />
            )}
        </div>
    );
}

/** Carte avec un titre, pour regrouper une liste ou un formulaire d'ajout. */
export function Panel({
    id,
    title,
    actions,
    children,
}: {
    id: string;
    title: React.ReactNode;
    actions?: React.ReactNode;
    children: React.ReactNode;
}) {
    return (
        <section
            aria-labelledby={id}
            className="overflow-hidden rounded-xl border border-border bg-card"
        >
            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-separator px-4 py-3">
                <h2 id={id} className="m-0 font-sans text-sm font-medium">
                    {title}
                </h2>
                {actions}
            </div>
            {children}
        </section>
    );
}
