import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/react';
import { Building2, ExternalLink, FileText, FolderTree, Images, LayoutGrid, Settings } from 'lucide-react';
import AppLogo from './app-logo';

const mainNavItems: NavItem[] = [
    { title: 'Dashboard', url: '/admin', icon: LayoutGrid },
    { title: 'Guides', url: '/admin/guides', icon: FileText },
    { title: 'Collections', url: '/admin/collections', icon: FolderTree },
    { title: 'Organisations', url: '/admin/organisations', icon: Building2 },
    { title: 'Media', url: '/admin/media', icon: Images },
    { title: 'Settings & MCP', url: '/admin/settings', icon: Settings },
];

const footerNavItems: NavItem[] = [{ title: 'View knowledge base', url: '/', icon: ExternalLink }];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/admin" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
