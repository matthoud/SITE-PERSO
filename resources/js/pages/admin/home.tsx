import { Head, router, useForm } from '@inertiajs/react';
import { ArrowDown, ArrowUp, ExternalLink, Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmAction from '@/components/admin/confirm-action';
import { Panel } from '@/components/admin/editable-row';
import Field, { controlClass } from '@/components/admin/field';
import PageHeader from '@/components/admin/page-header';
import { StatusLabel } from '@/components/portal/status';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import type { Labelled } from '@/types';

type Block = {
    id: number;
    type: string;
    type_label: string;
    title: string | null;
    is_visible: boolean;
    has_content: boolean;
    limit: number | null;
    default_limit: number | null;
    heading: string | null;
    text: string | null;
};

type Props = {
    blocks: Block[];
    available_types: Labelled[];
    intro_defaults: { heading: string; text: string | null };
};

function BlockForm({
    block,
    introDefaults,
    onDone,
}: {
    block: Block;
    introDefaults: Props['intro_defaults'];
    onDone: () => void;
}) {
    const p = `block-${block.id}`;
    const isIntro = block.type === 'intro';
    const form = useForm({
        title: block.title ?? '',
        is_visible: block.is_visible,
        limit: block.limit ? String(block.limit) : '',
        heading: block.heading ?? '',
        text: block.text ?? '',
    });
    const { data, setData, errors, processing } = form;

    return (
        <form
            className="grid gap-4 p-4"
            onSubmit={(event) => {
                event.preventDefault();
                form.transform((values) => ({
                    title: values.title,
                    is_visible: values.is_visible,
                    ...(block.default_limit !== null && {
                        limit:
                            values.limit === '' ? null : Number(values.limit),
                    }),
                    ...(isIntro && {
                        heading: values.heading,
                        text: values.text,
                    }),
                }));
                form.put(`/admin/accueil/${block.id}`, {
                    preserveScroll: true,
                    onSuccess: onDone,
                });
            }}
        >
            <div className="grid items-start gap-4 md:grid-cols-3">
                {!isIntro && (
                    <Field
                        id={`${p}-title`}
                        label="Titre"
                        error={errors.title}
                        hint="Vide : titre par défaut du bloc."
                    >
                        <Input
                            id={`${p}-title`}
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            maxLength={120}
                        />
                    </Field>
                )}
                {block.default_limit !== null && (
                    <Field
                        id={`${p}-limit`}
                        label="Nombre d’éléments"
                        error={errors.limit}
                        hint={`Vide : ${block.default_limit}.`}
                    >
                        <Input
                            id={`${p}-limit`}
                            type="number"
                            min={1}
                            max={12}
                            placeholder={String(block.default_limit)}
                            value={data.limit}
                            onChange={(e) => setData('limit', e.target.value)}
                        />
                    </Field>
                )}
                <Field
                    id={`${p}-visible`}
                    label="Visibilité"
                    error={errors.is_visible}
                >
                    <select
                        id={`${p}-visible`}
                        value={data.is_visible ? '1' : '0'}
                        onChange={(e) =>
                            setData('is_visible', e.target.value === '1')
                        }
                        className={controlClass}
                    >
                        <option value="1">Affiché</option>
                        <option value="0">Masqué</option>
                    </select>
                </Field>
            </div>
            {isIntro && (
                <>
                    <Field
                        id={`${p}-heading`}
                        label="Accroche"
                        error={errors.heading}
                        hint="Vide : l’accroche par défaut."
                    >
                        <Input
                            id={`${p}-heading`}
                            value={data.heading}
                            placeholder={introDefaults.heading}
                            onChange={(e) => setData('heading', e.target.value)}
                            maxLength={200}
                        />
                    </Field>
                    <Field
                        id={`${p}-text`}
                        label="Texte"
                        error={errors.text}
                        hint="Vide : la description du site (Paramètres)."
                    >
                        <textarea
                            id={`${p}-text`}
                            rows={3}
                            maxLength={1000}
                            value={data.text}
                            placeholder={introDefaults.text ?? ''}
                            onChange={(e) => setData('text', e.target.value)}
                            className={controlClass}
                        />
                    </Field>
                </>
            )}
            <div className="flex flex-wrap gap-2">
                <Button type="submit" disabled={processing}>
                    {processing && <Spinner />}
                    Enregistrer
                </Button>
                <Button type="button" variant="ghost" onClick={onDone}>
                    Annuler
                </Button>
            </div>
        </form>
    );
}

function BlockRow({
    block,
    index,
    count,
    introDefaults,
    onMove,
    moving,
}: {
    block: Block;
    index: number;
    count: number;
    introDefaults: Props['intro_defaults'];
    onMove: (from: number, to: number) => void;
    moving: boolean;
}) {
    const [editing, setEditing] = useState(false);
    const name = block.title ?? block.type_label;

    if (editing) {
        return (
            <>
                <div className="px-4 pt-4 text-sm font-medium">
                    {block.type_label}
                </div>
                <BlockForm
                    block={block}
                    introDefaults={introDefaults}
                    onDone={() => setEditing(false)}
                />
            </>
        );
    }

    return (
        <div className="flex flex-wrap items-center gap-3 px-4 py-3">
            <span className="w-6 font-mono text-xs text-muted-foreground">
                {index + 1}
            </span>
            <div className="min-w-48 flex-1">
                <div className="font-medium">
                    {name}
                    {block.title && (
                        <span className="font-normal text-muted-foreground">
                            {' '}
                            · {block.type_label}
                        </span>
                    )}
                </div>
                <div className="text-xs text-muted-foreground">
                    {block.default_limit !== null &&
                        `${block.limit ?? block.default_limit} éléments`}
                    {block.type === 'intro' &&
                        (block.heading
                            ? `« ${block.heading} »`
                            : 'Accroche par défaut')}
                </div>
            </div>
            {!block.is_visible ? (
                <StatusLabel tone="muted">Masqué</StatusLabel>
            ) : !block.has_content ? (
                <StatusLabel tone="info">Vide : non affiché</StatusLabel>
            ) : (
                <StatusLabel tone="ok">Affiché</StatusLabel>
            )}
            <div className="flex gap-1">
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    disabled={moving || index === 0}
                    onClick={() => onMove(index, index - 1)}
                    aria-label={`Monter ${name}`}
                >
                    <ArrowUp aria-hidden />
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    disabled={moving || index === count - 1}
                    onClick={() => onMove(index, index + 1)}
                    aria-label={`Descendre ${name}`}
                >
                    <ArrowDown aria-hidden />
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={() => setEditing(true)}
                    aria-label={`Modifier ${name}`}
                >
                    <Pencil aria-hidden />
                </Button>
                <ConfirmAction
                    trigger={
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            aria-label={`Retirer ${name}`}
                        >
                            <Trash2 aria-hidden />
                        </Button>
                    }
                    title={`Retirer le bloc « ${block.type_label} » ?`}
                    description="Ses réglages sont perdus ; le bloc pourra être rajouté. Pour le cacher sans perdre ses réglages, choisis plutôt « Masqué »."
                    confirmLabel="Retirer"
                    href={`/admin/accueil/${block.id}`}
                />
            </div>
        </div>
    );
}

export default function AdminHome({
    blocks,
    available_types,
    intro_defaults,
}: Props) {
    const [moving, setMoving] = useState(false);
    const add = useForm({ type: available_types[0]?.value ?? '' });

    const move = (from: number, to: number) => {
        const ids = blocks.map((b) => b.id);
        const [id] = ids.splice(from, 1);
        ids.splice(to, 0, id);
        router.put(
            '/admin/accueil/ordre',
            { ids },
            {
                preserveScroll: true,
                onStart: () => setMoving(true),
                onFinish: () => setMoving(false),
            },
        );
    };

    return (
        <>
            <Head title="Accueil" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Accueil"
                    description="Blocs de la page d’accueil, de haut en bas. Un bloc sans contenu n’est pas affiché. Le parcours et les compétences restent dans le portfolio."
                    actions={
                        <Button asChild variant="outline">
                            <a
                                href="/"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <ExternalLink aria-hidden />
                                Voir l’accueil
                            </a>
                        </Button>
                    }
                />

                <Panel id="blocs" title={`Blocs (${blocks.length})`}>
                    {blocks.length === 0 ? (
                        <p className="m-0 p-4 text-sm text-muted-foreground">
                            Aucun bloc : l’accueil est vide.
                        </p>
                    ) : (
                        <ol className="m-0 list-none p-0">
                            {blocks.map((block, index) => (
                                <li
                                    key={block.id}
                                    className="border-b border-separator last:border-b-0"
                                >
                                    <BlockRow
                                        block={block}
                                        index={index}
                                        count={blocks.length}
                                        introDefaults={intro_defaults}
                                        onMove={move}
                                        moving={moving}
                                    />
                                </li>
                            ))}
                        </ol>
                    )}
                </Panel>

                {available_types.length > 0 && (
                    <Panel id="ajout" title="Ajouter un bloc">
                        <form
                            className="flex flex-wrap items-end gap-3 p-4"
                            onSubmit={(event) => {
                                event.preventDefault();
                                add.post('/admin/accueil', {
                                    preserveScroll: true,
                                });
                            }}
                        >
                            <Field
                                id="new-type"
                                label="Bloc"
                                error={add.errors.type}
                                className="min-w-64 flex-1"
                            >
                                <select
                                    id="new-type"
                                    value={add.data.type}
                                    onChange={(e) =>
                                        add.setData('type', e.target.value)
                                    }
                                    className={controlClass}
                                >
                                    {available_types.map((t) => (
                                        <option key={t.value} value={t.value}>
                                            {t.label}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                            <Button type="submit" disabled={add.processing}>
                                {add.processing && <Spinner />}
                                Ajouter en bas
                            </Button>
                        </form>
                    </Panel>
                )}
            </div>
        </>
    );
}

AdminHome.layout = {
    breadcrumbs: [
        { title: 'Tableau de bord', href: '/espace' },
        { title: 'Accueil', href: '/admin/accueil' },
    ],
};
