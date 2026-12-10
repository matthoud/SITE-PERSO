import { Head, router, useForm } from '@inertiajs/react';
import { Check, Copy, FileText, Lock, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmAction from '@/components/admin/confirm-action';
import { Panel } from '@/components/admin/editable-row';
import Field, { controlClass } from '@/components/admin/field';
import PageHeader from '@/components/admin/page-header';
import Pagination from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatBytes } from '@/lib/format';

type MediaItem = {
    id: number;
    is_image: boolean;
    is_public: boolean;
    url: string;
    thumb_url: string | null;
    original_name: string;
    mime_type: string;
    size: number;
    width: number | null;
    height: number | null;
    alt: string | null;
    title: string | null;
    folder: string | null;
    usage_count: number;
    created_at: string | null;
};

type Filters = { q: string; kind: string; folder: string };

type Props = {
    media: Paginated<MediaItem>;
    filters: Filters;
    folders: string[];
    accept: string;
    max_mb: number;
};

function UploadForm({
    accept,
    maxMb,
    folders,
}: {
    accept: string;
    maxMb: number;
    folders: string[];
}) {
    const form = useForm<{ files: File[]; folder: string }>({
        files: [],
        folder: '',
    });
    const { data, setData, errors, processing, progress } = form;
    // Change à chaque envoi réussi pour vider le champ fichier (non contrôlable).
    const [inputKey, setInputKey] = useState(0);
    const fileError =
        errors.files ??
        Object.entries(errors).find(([key]) => key.startsWith('files.'))?.[1];

    return (
        <form
            className="grid gap-4 p-4"
            onSubmit={(event) => {
                event.preventDefault();
                form.post('/admin/medias', {
                    preserveScroll: true,
                    forceFormData: true,
                    onSuccess: () => {
                        form.reset();
                        setInputKey((key) => key + 1);
                    },
                });
            }}
        >
            <div className="grid items-start gap-4 md:grid-cols-3">
                <Field
                    id="upload-files"
                    label="Fichiers"
                    error={fileError}
                    hint={`10 fichiers à la fois, ${maxMb} Mo chacun au plus. Images JPEG, PNG ou WebP converties en WebP (publiques) ; autres fichiers privés. SVG refusé.`}
                    className="md:col-span-2"
                >
                    <input
                        key={inputKey}
                        id="upload-files"
                        type="file"
                        multiple
                        accept={accept}
                        onChange={(e) =>
                            setData('files', Array.from(e.target.files ?? []))
                        }
                        className={controlClass}
                        required
                    />
                </Field>
                <Field
                    id="upload-folder"
                    label="Dossier"
                    error={errors.folder}
                    hint="Facultatif, pour ranger."
                >
                    <Input
                        id="upload-folder"
                        list="media-folders"
                        value={data.folder}
                        onChange={(e) => setData('folder', e.target.value)}
                        maxLength={60}
                    />
                    <datalist id="media-folders">
                        {folders.map((f) => (
                            <option key={f} value={f} />
                        ))}
                    </datalist>
                </Field>
            </div>
            <div className="flex flex-wrap items-center gap-3">
                <Button
                    type="submit"
                    disabled={processing || data.files.length === 0}
                >
                    {processing && <Spinner />}
                    Envoyer
                    {data.files.length > 1 && ` ${data.files.length} fichiers`}
                </Button>
                {progress && (
                    <span className="font-mono text-xs text-muted-foreground">
                        {progress.percentage} %
                    </span>
                )}
            </div>
        </form>
    );
}

function MediaCard({ item }: { item: MediaItem }) {
    const [editing, setEditing] = useState(false);
    const [copied, setCopied] = useState(false);
    const form = useForm({
        alt: item.alt ?? '',
        title: item.title ?? '',
        folder: item.folder ?? '',
    });
    const p = `media-${item.id}`;
    const markdown = item.is_image
        ? `![${item.alt ?? ''}](${item.url})`
        : `[${item.title ?? item.original_name}](${item.url})`;

    return (
        <li className="flex flex-col overflow-hidden rounded-xl border border-border bg-card">
            <a
                href={item.url}
                target="_blank"
                rel="noopener noreferrer"
                className="flex aspect-[4/3] items-center justify-center bg-surface-2"
                aria-label={`Ouvrir ${item.original_name} (nouvel onglet)`}
            >
                {item.thumb_url ? (
                    <img
                        src={item.thumb_url}
                        alt=""
                        loading="lazy"
                        className="h-full w-full object-cover"
                    />
                ) : (
                    <FileText
                        className="size-10 text-muted-foreground"
                        aria-hidden
                    />
                )}
            </a>
            <div className="flex flex-1 flex-col gap-2 p-3 text-sm">
                <div className="font-medium break-all">
                    {item.title ?? item.original_name}
                </div>
                <div className="flex flex-wrap items-center gap-x-2 font-mono text-xs text-muted-foreground">
                    {!item.is_public && (
                        <span className="inline-flex items-center gap-1">
                            <Lock className="size-3" aria-hidden />
                            privé
                        </span>
                    )}
                    <span>{formatBytes(item.size)}</span>
                    {item.width && (
                        <span>
                            {item.width}×{item.height}
                        </span>
                    )}
                    {item.folder && <span>· {item.folder}</span>}
                    <span>
                        ·{' '}
                        {item.usage_count > 0
                            ? `utilisé ${item.usage_count}×`
                            : 'inutilisé'}
                    </span>
                </div>
                {item.is_image && !item.alt && (
                    <div className="text-xs text-amber-600 dark:text-amber-400">
                        Texte alternatif manquant
                    </div>
                )}

                {editing ? (
                    <form
                        className="mt-1 grid gap-3"
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.put(`/admin/medias/${item.id}`, {
                                preserveScroll: true,
                                onSuccess: () => setEditing(false),
                            });
                        }}
                    >
                        {item.is_image && (
                            <Field
                                id={`${p}-alt`}
                                label="Texte alternatif"
                                error={form.errors.alt}
                                hint="Ce que montre l’image, pour qui ne la voit pas."
                            >
                                <Input
                                    id={`${p}-alt`}
                                    value={form.data.alt}
                                    onChange={(e) =>
                                        form.setData('alt', e.target.value)
                                    }
                                    maxLength={255}
                                />
                            </Field>
                        )}
                        <Field
                            id={`${p}-title`}
                            label="Titre"
                            error={form.errors.title}
                        >
                            <Input
                                id={`${p}-title`}
                                value={form.data.title}
                                onChange={(e) =>
                                    form.setData('title', e.target.value)
                                }
                                maxLength={255}
                            />
                        </Field>
                        <Field
                            id={`${p}-folder`}
                            label="Dossier"
                            error={form.errors.folder}
                        >
                            <Input
                                id={`${p}-folder`}
                                list="media-folders"
                                value={form.data.folder}
                                onChange={(e) =>
                                    form.setData('folder', e.target.value)
                                }
                                maxLength={60}
                            />
                        </Field>
                        <div className="flex gap-2">
                            <Button
                                type="submit"
                                size="sm"
                                disabled={form.processing}
                            >
                                Enregistrer
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant="ghost"
                                onClick={() => setEditing(false)}
                            >
                                Annuler
                            </Button>
                        </div>
                    </form>
                ) : (
                    <div className="mt-auto flex flex-wrap gap-1 pt-1">
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() => setEditing(true)}
                        >
                            Décrire
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="ghost"
                            onClick={() => {
                                void navigator.clipboard
                                    .writeText(markdown)
                                    .then(() => {
                                        setCopied(true);
                                        window.setTimeout(
                                            () => setCopied(false),
                                            1500,
                                        );
                                    });
                            }}
                            aria-label={`Copier le Markdown de ${item.original_name}`}
                            title="Copier le Markdown à coller dans une documentation"
                        >
                            {copied ? (
                                <Check aria-hidden />
                            ) : (
                                <Copy aria-hidden />
                            )}
                            Markdown
                        </Button>
                        <ConfirmAction
                            trigger={
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    aria-label={`Supprimer ${item.original_name}`}
                                >
                                    <Trash2 aria-hidden />
                                </Button>
                            }
                            title={`Supprimer « ${item.original_name} » ?`}
                            description={
                                item.usage_count > 0
                                    ? 'Il est encore utilisé : la suppression sera refusée tant qu’il sert.'
                                    : 'Le fichier est effacé du serveur. Les liens déjà copiés ne fonctionneront plus.'
                            }
                            confirmLabel="Supprimer"
                            href={`/admin/medias/${item.id}`}
                        />
                    </div>
                )}
            </div>
        </li>
    );
}

export default function AdminMedia({
    media,
    filters,
    folders,
    accept,
    max_mb,
}: Props) {
    const [form, setForm] = useState<Filters>(filters);

    const apply = (next: Filters) => {
        setForm(next);
        router.get(
            '/admin/medias',
            Object.fromEntries(
                Object.entries(next).filter(([, value]) => value !== ''),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Médias" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Médias"
                    description="Images et fichiers du portail. Les images sont publiques ; les autres fichiers sont privés et ne s’ouvrent que pour toi, sauf s’ils sont joints à un contenu public."
                />

                <Panel id="envoi" title="Envoyer des fichiers">
                    <UploadForm
                        accept={accept}
                        maxMb={max_mb}
                        folders={folders}
                    />
                </Panel>

                <div className="flex flex-wrap items-end gap-3">
                    <Field
                        id="q"
                        label="Rechercher"
                        className="min-w-56 flex-1"
                    >
                        <Input
                            id="q"
                            type="search"
                            value={form.q}
                            onChange={(e) =>
                                apply({ ...form, q: e.target.value })
                            }
                        />
                    </Field>
                    <Field id="kind" label="Type">
                        <select
                            id="kind"
                            value={form.kind}
                            onChange={(e) =>
                                apply({ ...form, kind: e.target.value })
                            }
                            className={controlClass}
                        >
                            <option value="">Tous</option>
                            <option value="image">Images publiques</option>
                            <option value="document">Fichiers privés</option>
                        </select>
                    </Field>
                    {folders.length > 0 && (
                        <Field id="folder" label="Dossier">
                            <select
                                id="folder"
                                value={form.folder}
                                onChange={(e) =>
                                    apply({ ...form, folder: e.target.value })
                                }
                                className={controlClass}
                            >
                                <option value="">Tous</option>
                                {folders.map((f) => (
                                    <option key={f} value={f}>
                                        {f}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    )}
                </div>

                {media.data.length === 0 ? (
                    <p className="m-0 text-sm text-muted-foreground">
                        Aucun média
                        {filters.q || filters.kind || filters.folder
                            ? ' pour ces filtres.'
                            : ' pour l’instant.'}
                    </p>
                ) : (
                    <ul className="m-0 grid list-none grid-cols-1 gap-4 p-0 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                        {media.data.map((item) => (
                            <MediaCard key={item.id} item={item} />
                        ))}
                    </ul>
                )}
                <Pagination page={media} />
            </div>
        </>
    );
}

AdminMedia.layout = {
    breadcrumbs: [
        { title: 'Tableau de bord', href: '/espace' },
        { title: 'Médias', href: '/admin/medias' },
    ],
};
