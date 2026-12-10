import { Link } from '@inertiajs/react';
import {
    BookLock,
    Bot,
    BriefcaseBusiness,
    FileText,
    FolderKanban,
    GitBranch,
    Globe,
    House,
    Images,
    LayoutGrid,
    NotebookPen,
    Server,
    SlidersHorizontal,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard, home } from '@/routes';
import type { NavItem } from '@/types';

const spaceItems: NavItem[] = [
    {
        title: 'Tableau de bord',
        href: dashboard(),
        icon: LayoutGrid,
        exact: true,
    },
    { title: 'Docs privées', href: '/espace/docs', icon: BookLock },
    { title: 'Notes', href: '/espace/notes', icon: NotebookPen },
];

// Les rubriques s'ajoutent ici au fil de la phase 5 : aucun lien vers un écran qui n'existe pas.
const adminItems: NavItem[] = [
    { title: 'Accueil', href: '/admin/accueil', icon: House },
    { title: 'Portfolio', href: '/admin/portfolio', icon: BriefcaseBusiness },
    { title: 'Documentations', href: '/admin/docs', icon: FileText },
    { title: 'Projets', href: '/admin/projets', icon: FolderKanban },
    { title: 'Services', href: '/admin/services', icon: Server },
    { title: 'Bot Discord', href: '/admin/bot', icon: Bot },
    { title: 'GitHub', href: '/admin/github', icon: GitBranch },
    { title: 'Médias', href: '/admin/medias', icon: Images },
    { title: 'Paramètres', href: '/admin/parametres', icon: SlidersHorizontal },
];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={spaceItems} label="Espace" />
                <NavMain items={adminItems} label="Administration" />
            </SidebarContent>

            <SidebarFooter>
                <SidebarGroup className="p-0">
                    <SidebarGroupContent>
                        <SidebarMenu>
                            <SidebarMenuItem>
                                <SidebarMenuButton
                                    asChild
                                    tooltip={{ children: 'Voir le site' }}
                                >
                                    <Link href={home()}>
                                        <Globe />
                                        <span>Voir le site</span>
                                    </Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        </SidebarMenu>
                    </SidebarGroupContent>
                </SidebarGroup>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
