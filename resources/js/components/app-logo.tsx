/** Logo de l'espace privé : même mot-symbole que le site public. */
export default function AppLogo() {
    return (
        <>
            <div className="flex aspect-square size-8 items-center justify-center rounded-md bg-surface-2 font-mono text-base text-primary">
                ›
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="truncate font-mono leading-tight font-medium">
                    ~/mhoudin
                </span>
                <span className="truncate text-xs text-muted-foreground">
                    Espace privé
                </span>
            </div>
        </>
    );
}
