import type { LiveState } from './portal';

export type BotStatusData = {
    state: LiveState;
    version: string | null;
    online_since: string | null;
    last_seen: string | null;
    guild_count: number | null;
    member_count: number | null;
};

export type BotRelease = {
    version: string;
    title: string | null;
    released_at: string | null;
    notes_html: string | null;
};

export type BotOption = { name: string; type: string; description: string };

export type BotSubcommand = {
    name: string;
    description: string | null;
    usage: string | null;
    options: BotOption[];
};

export type BotCommand = BotSubcommand & {
    permission: string | null;
    subcommands: BotSubcommand[];
};

export type BotModule = {
    key: string;
    title: string;
    description: string | null;
    requires_activation: boolean;
};
