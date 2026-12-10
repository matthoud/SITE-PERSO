import type { Tone } from '@/components/portal/status';

/** Couleur de l'état de publication : brouillon, publiée, programmée. */
export const publicationTone: Record<string, Tone> = {
    draft: 'muted',
    published: 'ok',
    scheduled: 'info',
};
