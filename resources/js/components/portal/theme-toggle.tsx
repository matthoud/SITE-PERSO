import { Moon, Sun } from 'lucide-react';
import { useAppearance } from '@/hooks/use-appearance';

export default function ThemeToggle() {
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const next = resolvedAppearance === 'dark' ? 'light' : 'dark';

    return (
        <button
            type="button"
            onClick={() => updateAppearance(next)}
            aria-label={
                next === 'light'
                    ? 'Passer en thème clair'
                    : 'Passer en thème sombre'
            }
            className="grid size-10 place-items-center rounded-[10px] border border-border bg-card text-muted-foreground transition-colors hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            {next === 'light' ? (
                <Sun className="size-[18px]" aria-hidden />
            ) : (
                <Moon className="size-[18px]" aria-hidden />
            )}
        </button>
    );
}
