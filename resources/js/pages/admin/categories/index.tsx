import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import ConfirmAction from '@/components/admin/confirm-action';
import Field, { controlClass } from '@/components/admin/field';
import PageHeader from '@/components/admin/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Category = {
    id: number;
    name: string;
    slug: string;
    depth: number;
    parent_id: number | null;
    description: string | null;
    position: number;
    items_count: number;
    children_count: number;
};

type Props = {
    scope: string;
    label: string;
    section: string;
    back_url: string;
    categories: Category[];
};

type FormData = {
    name: string;
    slug: string;
    parent_id: number | '';
    description: string;
    position: number;
};

function CategoryForm({
    scope,
    categories,
    category,
    onDone,
}: {
    scope: string;
    categories: Category[];
    category?: Category;
    onDone?: () => void;
}) {
    const form = useForm<FormData>({
        name: category?.name ?? '',
        slug: category?.slug ?? '',
        parent_id: category?.parent_id ?? '',
        description: category?.description ?? '',
        position: category?.position ?? 0,
    });
    const { data, setData, errors, processing } = form;
    const prefix = category ? `edit-${category.id}` : 'new';

    return (
        <form
            className="grid gap-4 md:grid-cols-2"
            onSubmit={(event) => {
                event.preventDefault();
                form.transform((v) => ({
                    ...v,
                    parent_id: v.parent_id === '' ? null : v.parent_id,
                }));
                const options = {
                    preserveScroll: true,
                    onSuccess: () => {
                        if (!category) {
                            form.reset();
                        }
                        onDone?.();
                    },
                };

                if (category) {
                    form.put(
                        `/admin/categories/${scope}/${category.id}`,
                        options,
                    );
                } else {
                    form.post(`/admin/categories/${scope}`, options);
                }
            }}
        >
            <Field id={`${prefix}-name`} label="Nom" error={errors.name}>
                <Input
                    id={`${prefix}-name`}
                    value={data.name}
                    onChange={(e) => setData('name', e.target.value)}
                    required
                    maxLength={100}
                />
            </Field>
            <Field
                id={`${prefix}-parent`}
                label="Catégorie parente"
                error={errors.parent_id}
            >
                <select
                    id={`${prefix}-parent`}
                    value={data.parent_id === '' ? '' : String(data.parent_id)}
                    onChange={(e) =>
                        setData(
                            'parent_id',
                            e.target.value === '' ? '' : Number(e.target.value),
                        )
                    }
                    className={controlClass}
                >
                    <option value="">Aucune (racine)</option>
                    {categories
                        .filter((c) => c.id !== category?.id)
                        .map((c) => (
                            <option key={c.id} value={String(c.id)}>
                                {'— '.repeat(c.depth)}
                                {c.name}
                            </option>
                        ))}
                </select>
            </Field>
            <Field
                id={`${prefix}-slug`}
                label="Adresse"
                error={errors.slug}
                hint="Vide : calculée à partir du nom."
            >
                <Input
                    id={`${prefix}-slug`}
                    value={data.slug}
                    onChange={(e) => setData('slug', e.target.value)}
                    className="font-mono"
                />
            </Field>
            <Field
                id={`${prefix}-position`}
                label="Position"
                error={errors.position}
                hint="Les plus petites d'abord."
            >
                <Input
                    id={`${prefix}-position`}
                    type="number"
                    min={0}
                    value={data.position}
                    onChange={(e) =>
                        setData('position', Number(e.target.value))
                    }
                />
            </Field>
            <Field
                id={`${prefix}-description`}
                label="Description"
                error={errors.description}
                className="md:col-span-2"
            >
                <textarea
                    id={`${prefix}-description`}
                    rows={2}
                    maxLength={500}
                    value={data.description}
                    onChange={(e) => setData('description', e.target.value)}
                    className={controlClass}
                />
            </Field>
            <div className="flex gap-2 md:col-span-2">
                <Button type="submit" disabled={processing}>
                    {category ? 'Enregistrer' : 'Ajouter la catégorie'}
                </Button>
                {onDone && (
                    <Button type="button" variant="ghost" onClick={onDone}>
                        Annuler
                    </Button>
                )}
            </div>
        </form>
    );
}

export default function AdminCategories({
    scope,
    label,
    back_url,
    categories,
}: Props) {
    const [editing, setEditing] = useState<number | null>(null);

    return (
        <>
            <Head title={label} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={label}
                    description="Une catégorie peut contenir des sous-catégories. Supprimer une catégorie ne supprime aucun contenu."
                    actions={
                        <Button asChild variant="outline">
                            <Link href={back_url}>
                                <ArrowLeft aria-hidden />
                                Retour
                            </Link>
                        </Button>
                    }
                />

                <section
                    aria-labelledby="liste"
                    className="overflow-hidden rounded-xl border border-border bg-card"
                >
                    <h2 id="liste" className="sr-only">
                        Catégories existantes
                    </h2>
                    {categories.length === 0 ? (
                        <p className="m-0 p-6 text-sm text-muted-foreground">
                            Aucune catégorie pour le moment.
                        </p>
                    ) : (
                        <ul className="m-0 list-none p-0">
                            {categories.map((category) => (
                                <li
                                    key={category.id}
                                    className="border-b border-separator px-4 py-3 last:border-b-0"
                                >
                                    {editing === category.id ? (
                                        <CategoryForm
                                            scope={scope}
                                            categories={categories}
                                            category={category}
                                            onDone={() => setEditing(null)}
                                        />
                                    ) : (
                                        <div
                                            className="flex items-center gap-3"
                                            style={{
                                                paddingLeft: `${category.depth * 20}px`,
                                            }}
                                        >
                                            <div className="min-w-0 flex-1">
                                                <div className="font-medium">
                                                    {category.name}
                                                </div>
                                                <div className="font-mono text-xs text-muted-foreground">
                                                    {category.slug} ·{' '}
                                                    {category.items_count}{' '}
                                                    contenu
                                                    {category.items_count > 1
                                                        ? 's'
                                                        : ''}
                                                    {category.children_count >
                                                        0 &&
                                                        ` · ${category.children_count} sous-catégorie${category.children_count > 1 ? 's' : ''}`}
                                                </div>
                                            </div>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    setEditing(category.id)
                                                }
                                                aria-label={`Modifier ${category.name}`}
                                            >
                                                <Pencil aria-hidden />
                                            </Button>
                                            <ConfirmAction
                                                trigger={
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        aria-label={`Supprimer ${category.name}`}
                                                    >
                                                        <Trash2 aria-hidden />
                                                    </Button>
                                                }
                                                title={`Supprimer « ${category.name} » ?`}
                                                description={
                                                    <>
                                                        {category.items_count >
                                                        0
                                                            ? `Ses ${category.items_count} contenu(s) passeront « sans catégorie »${scope === 'doc' ? ' (et leur adresse changera)' : ''}. `
                                                            : ''}
                                                        {category.children_count >
                                                        0
                                                            ? 'Ses sous-catégories remonteront à la racine.'
                                                            : ''}
                                                        {category.items_count ===
                                                            0 &&
                                                        category.children_count ===
                                                            0
                                                            ? 'Elle ne contient rien.'
                                                            : ''}
                                                    </>
                                                }
                                                confirmLabel="Supprimer"
                                                href={`/admin/categories/${scope}/${category.id}`}
                                            />
                                        </div>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section
                    aria-labelledby="ajout"
                    className="flex flex-col gap-4 rounded-xl border border-border bg-card p-5"
                >
                    <h2 id="ajout" className="m-0 text-lg">
                        Nouvelle catégorie
                    </h2>
                    <CategoryForm scope={scope} categories={categories} />
                </section>
            </div>
        </>
    );
}

AdminCategories.layout = ({ scope, section, back_url }: Props) => ({
    breadcrumbs: [
        { title: 'Tableau de bord', href: '/espace' },
        { title: section, href: back_url },
        { title: 'Catégories', href: `/admin/categories/${scope}` },
    ],
});
