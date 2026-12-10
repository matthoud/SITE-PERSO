import { Head, useForm } from '@inertiajs/react';
import { Check, Copy } from 'lucide-react';
import { useState } from 'react';
import EditableRow, { Panel } from '@/components/admin/editable-row';
import Field, { controlClass } from '@/components/admin/field';
import PageHeader from '@/components/admin/page-header';
import PortfolioAdminNav, {
    portfolioBreadcrumbs,
} from '@/components/admin/portfolio-admin-nav';
import { StatusLabel } from '@/components/portal/status';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { formatBytes } from '@/lib/format';
import type { Labelled } from '@/types';

type Doc = {
    id: number;
    title: string;
    type: string;
    description: string | null;
    visibility: string;
    position: number;
    file: { name: string; size: number; url: string } | null;
    share_url: string | null;
};

type Props = {
    documents: Doc[];
    types: Labelled[];
    visibilities: Labelled[];
    accept: string;
    max_mb: number;
};

const visibilityTone = {
    public: 'ok',
    link: 'info',
    private: 'muted',
} as const;

function DocumentForm({
    doc,
    types,
    visibilities,
    accept,
    maxMb,
    onDone,
}: {
    doc?: Doc;
    types: Labelled[];
    visibilities: Labelled[];
    accept: string;
    maxMb: number;
    onDone?: () => void;
}) {
    const p = `doc-${doc?.id ?? 'new'}`;
    const form = useForm<{
        title: string;
        type: string;
        description: string;
        visibility: string;
        position: string;
        file: File | null;
    }>({
        title: doc?.title ?? '',
        type: doc?.type ?? types[0]?.value ?? 'cv',
        description: doc?.description ?? '',
        visibility: doc?.visibility ?? 'private',
        position: doc ? String(doc.position) : '',
        file: null,
    });
    const { data, setData, errors, processing, progress } = form;
    const [inputKey, setInputKey] = useState(0);

    return (
        <form
            className="grid gap-4 p-4"
            onSubmit={(event) => {
                event.preventDefault();
                form.post(
                    doc
                        ? `/admin/portfolio/documents/${doc.id}`
                        : '/admin/portfolio/documents',
                    {
                        preserveScroll: true,
                        forceFormData: true,
                        onSuccess: () => {
                            if (doc) {
                                onDone?.();
                            } else {
                                form.reset();
                                setInputKey((key) => key + 1);
                            }
                        },
                    },
                );
            }}
        >
            <div className="grid items-start gap-4 md:grid-cols-3">
                <Field id={`${p}-title`} label="Titre" error={errors.title}>
                    <Input
                        id={`${p}-title`}
                        value={data.title}
                        onChange={(e) => setData('title', e.target.value)}
                        required
                        maxLength={255}
                    />
                </Field>
                <Field id={`${p}-type`} label="Type" error={errors.type}>
                    <select
                        id={`${p}-type`}
                        value={data.type}
                        onChange={(e) => setData('type', e.target.value)}
                        className={controlClass}
                    >
                        {types.map((t) => (
                            <option key={t.value} value={t.value}>
                                {t.label}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field
                    id={`${p}-visibility`}
                    label="Visibilité"
                    error={errors.visibility}
                    hint="« Accessible par lien » : non listé sur le site, téléchargeable seulement avec le lien de partage proposé dans la liste."
                >
                    <select
                        id={`${p}-visibility`}
                        value={data.visibility}
                        onChange={(e) => setData('visibility', e.target.value)}
                        className={controlClass}
                    >
                        {visibilities.map((v) => (
                            <option key={v.value} value={v.value}>
                                {v.label}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field
                    id={`${p}-file`}
                    label={doc?.file ? 'Remplacer le fichier' : 'Fichier'}
                    error={errors.file}
                    hint={`${maxMb} Mo au plus. Toujours stocké en privé.`}
                    className="md:col-span-2"
                >
                    <input
                        key={inputKey}
                        id={`${p}-file`}
                        type="file"
                        accept={accept}
                        onChange={(e) =>
                            setData('file', e.target.files?.[0] ?? null)
                        }
                        className={controlClass}
                    />
                </Field>
                <Field
                    id={`${p}-position`}
                    label="Position"
                    error={errors.position}
                >
                    <Input
                        id={`${p}-position`}
                        type="number"
                        min={0}
                        value={data.position}
                        onChange={(e) => setData('position', e.target.value)}
                    />
                </Field>
            </div>
            <Field
                id={`${p}-description`}
                label="Description"
                error={errors.description}
            >
                <textarea
                    id={`${p}-description`}
                    rows={2}
                    maxLength={1000}
                    value={data.description}
                    onChange={(e) => setData('description', e.target.value)}
                    className={controlClass}
                />
            </Field>
            <div className="flex flex-wrap items-center gap-2">
                <Button type="submit" disabled={processing}>
                    {processing && <Spinner />}
                    {doc ? 'Enregistrer' : 'Ajouter le document'}
                </Button>
                {doc && (
                    <Button type="button" variant="ghost" onClick={onDone}>
                        Annuler
                    </Button>
                )}
                {progress && (
                    <span className="font-mono text-xs text-muted-foreground">
                        {progress.percentage} %
                    </span>
                )}
            </div>
        </form>
    );
}

function ShareLink({ url }: { url: string }) {
    const [copied, setCopied] = useState(false);

    return (
        <Button
            type="button"
            size="sm"
            variant="outline"
            onClick={() => {
                void navigator.clipboard.writeText(url).then(() => {
                    setCopied(true);
                    window.setTimeout(() => setCopied(false), 1500);
                });
            }}
        >
            {copied ? <Check aria-hidden /> : <Copy aria-hidden />}
            {copied ? 'Lien copié' : 'Copier le lien de partage'}
        </Button>
    );
}

export default function AdminPortfolioDocuments({
    documents,
    types,
    visibilities,
    accept,
    max_mb,
}: Props) {
    const label = (list: Labelled[], value: string) =>
        list.find((item) => item.value === value)?.label ?? value;

    return (
        <>
            <Head title="Documents du portfolio" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Portfolio"
                    description="CV, attestations et autres documents. Les documents publics apparaissent sous la présentation du portfolio."
                />
                <PortfolioAdminNav />

                <Panel id="liste" title={`Documents (${documents.length})`}>
                    {documents.length === 0 ? (
                        <p className="m-0 p-4 text-sm text-muted-foreground">
                            Aucun document.
                        </p>
                    ) : (
                        <ul className="m-0 list-none p-0">
                            {documents.map((d) => (
                                <li
                                    key={d.id}
                                    className="border-b border-separator last:border-b-0"
                                >
                                    <EditableRow
                                        label={d.title}
                                        view={
                                            <div className="flex flex-col gap-1 px-4 py-3">
                                                <div className="flex flex-wrap items-center gap-2 font-medium">
                                                    {d.title}
                                                    <span className="font-normal text-muted-foreground">
                                                        · {label(types, d.type)}
                                                    </span>
                                                    <StatusLabel
                                                        tone={
                                                            visibilityTone[
                                                                d.visibility as keyof typeof visibilityTone
                                                            ] ?? 'muted'
                                                        }
                                                    >
                                                        {label(
                                                            visibilities,
                                                            d.visibility,
                                                        )}
                                                    </StatusLabel>
                                                </div>
                                                <div className="text-sm text-muted-foreground">
                                                    {d.file ? (
                                                        <a
                                                            href={d.file.url}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            className="underline-offset-2 hover:underline"
                                                        >
                                                            {d.file.name} (
                                                            {formatBytes(
                                                                d.file.size,
                                                            )}
                                                            )
                                                        </a>
                                                    ) : (
                                                        <span className="text-amber-600 dark:text-amber-400">
                                                            Fichier à envoyer :
                                                            non affiché sur le
                                                            site.
                                                        </span>
                                                    )}
                                                </div>
                                                {d.share_url && (
                                                    <div>
                                                        <ShareLink
                                                            url={d.share_url}
                                                        />
                                                    </div>
                                                )}
                                            </div>
                                        }
                                        form={(done) => (
                                            <DocumentForm
                                                doc={d}
                                                types={types}
                                                visibilities={visibilities}
                                                accept={accept}
                                                maxMb={max_mb}
                                                onDone={done}
                                            />
                                        )}
                                        deleteHref={`/admin/portfolio/documents/${d.id}`}
                                        deleteTitle={`Supprimer « ${d.title} » ?`}
                                        deleteDescription="Le document et son fichier sont supprimés ; les liens déjà partagés ne fonctionneront plus."
                                    />
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>

                <Panel id="ajout" title="Nouveau document">
                    <DocumentForm
                        types={types}
                        visibilities={visibilities}
                        accept={accept}
                        maxMb={max_mb}
                    />
                </Panel>
            </div>
        </>
    );
}

AdminPortfolioDocuments.layout = {
    breadcrumbs: portfolioBreadcrumbs(
        'Documents',
        '/admin/portfolio/documents',
    ),
};
