import { useEffect, useRef } from 'react';
import { enhanceCodeBlocks } from '@/lib/code-blocks';
import { cn } from '@/lib/utils';

/**
 * Affiche du HTML produit par le serveur à partir de Markdown (App\\Support\\Markdown) :
 * le HTML brut saisi y est retiré et les liens dangereux refusés, il n'y a donc
 * rien à assainir côté navigateur. Les blocs de code reçoivent un bouton « Copier ».
 */
export default function Prose({
    html,
    className,
}: {
    html: string;
    className?: string;
}) {
    const ref = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (ref.current && html.includes('<pre>')) {
            enhanceCodeBlocks(ref.current);
        }
    }, [html]);

    return (
        <div
            ref={ref}
            className={cn('prose-portal', className)}
            dangerouslySetInnerHTML={{ __html: html }}
        />
    );
}
