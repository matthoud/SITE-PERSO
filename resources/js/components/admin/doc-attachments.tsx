import { useForm } from '@inertiajs/react';
import { FileText, Image, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmAction from '@/components/admin/confirm-action';
import { Panel } from '@/components/admin/editable-row';
import Field, { controlClass } from '@/components/admin/field';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { formatBytes } from '@/lib/format';

export type Attachment = {
    id: number;
    name: string;
    size: number;
    is_image: boolean;
    url: string;
};

/**
 * Fichiers joints d'une documentation. Formulaire séparé de celui de la
 * documentation (un formulaire ne peut pas en contenir un autre).
 */
export default function DocAttachments({
    docId,
    attachments,
    accept,
}: {
    docId: number;
    attachments: Attachment[];
    accept: string;
}) {
    const form = useForm<{ files: File[] }>({ files: [] });
    const [inputKey, setInputKey] = useState(0);
    const error =
        form.errors.files ??
        Object.entries(form.errors).find(([key]) =>
            key.startsWith('files.'),
        )?.[1];

    return (
        <Panel
            id="fichiers-joints"
            title={`Fichiers joints (${attachments.length})`}
        >
            {attachments.length > 0 && (
                <ul className="m-0 list-none border-b border-separator p-0">
                    {attachments.map((a) => (
                        <li
                            key={a.id}
                            className="flex items-center gap-3 border-b border-separator px-4 py-2 text-sm last:border-b-0"
                        >
                            {a.is_image ? (
                                <Image
                                    className="size-4 text-muted-foreground"
                                    aria-hidden
                                />
                            ) : (
                                <FileText
                                    className="size-4 text-muted-foreground"
                                    aria-hidden
                                />
                            )}
                            <a
                                href={a.url}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="min-w-0 flex-1 truncate underline-offset-2 hover:underline"
                            >
                                {a.name}
                            </a>
                            <span className="font-mono text-xs text-muted-foreground">
                                {formatBytes(a.size)}
                            </span>
                            <ConfirmAction
                                trigger={
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        aria-label={`Retirer ${a.name}`}
                                    >
                                        <Trash2 aria-hidden />
                                    </Button>
                                }
                                title={`Retirer « ${a.name} » ?`}
                                description="Le fichier est retiré de la documentation et supprimé du serveur."
                                confirmLabel="Retirer"
                                href={`/admin/docs/${docId}/fichiers/${a.id}`}
                            />
                        </li>
                    ))}
                </ul>
            )}
            <form
                className="flex flex-wrap items-end gap-3 p-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(`/admin/docs/${docId}/fichiers`, {
                        preserveScroll: true,
                        forceFormData: true,
                        onSuccess: () => {
                            form.reset();
                            setInputKey((key) => key + 1);
                        },
                    });
                }}
            >
                <Field
                    id="attachment-files"
                    label="Ajouter des fichiers"
                    error={error}
                    hint="Ils suivent la visibilité de la documentation : joints à une doc privée, ils restent privés."
                    className="min-w-64 flex-1"
                >
                    <input
                        key={inputKey}
                        id="attachment-files"
                        type="file"
                        multiple
                        accept={accept}
                        onChange={(e) =>
                            form.setData(
                                'files',
                                Array.from(e.target.files ?? []),
                            )
                        }
                        className={controlClass}
                    />
                </Field>
                <Button
                    type="submit"
                    variant="outline"
                    disabled={form.processing || form.data.files.length === 0}
                >
                    {form.processing && <Spinner />}
                    Joindre
                </Button>
            </form>
        </Panel>
    );
}
