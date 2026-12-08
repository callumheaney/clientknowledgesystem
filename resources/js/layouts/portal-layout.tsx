import AppearanceToggleDropdown from '@/components/appearance-dropdown';
import { BrandLogo } from '@/components/brand-logo';
import { FlashToast } from '@/components/flash-toast';
import { SearchDialog } from '@/components/kb/search-dialog';
import { SidebarNav } from '@/components/kb/sidebar-nav';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet';
import { useInitials } from '@/hooks/use-initials';
import { type Organisation, type PortalShell, type SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Building2, ChevronDown, LogOut, Menu, Search, Settings, Shield } from 'lucide-react';
import { type CSSProperties, type ReactNode, useEffect, useState } from 'react';

export function OrganisationMark({ organisation, className = 'size-8' }: { organisation: Organisation; className?: string }) {
    const initials = useInitials();

    if (organisation.logo_url) {
        return <img src={organisation.logo_url} alt="" className={`${className} rounded-lg object-contain`} />;
    }

    return (
        <span className={`${className} bg-kb grid place-items-center rounded-lg text-xs font-semibold text-white`}>
            {initials(organisation.name)}
        </span>
    );
}

function ViewAsSwitcher({ current, organisations }: { current: Organisation; organisations: { id: number; name: string }[] }) {
    if (organisations.length === 0) return null;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="outline" size="sm" className="hidden h-8 gap-1.5 border-dashed text-xs lg:inline-flex">
                    <Building2 className="size-3.5" />
                    Viewing as {current.name}
                    <ChevronDown className="size-3.5 opacity-60" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="max-h-80 w-64 overflow-y-auto">
                <DropdownMenuItem asChild>
                    <Link href={route('admin.dashboard')} className="w-full">
                        <ArrowLeft className="mr-2" /> Back to admin
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuLabel className="text-muted-foreground text-xs font-normal">Preview the knowledge base as…</DropdownMenuLabel>
                {organisations.map((org) => (
                    <DropdownMenuItem
                        key={org.id}
                        onClick={() => router.post(route('admin.view-as'), { organisation_id: org.id })}
                        className={org.id === current.id ? 'font-medium' : ''}
                    >
                        {org.name}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

export function UserMenu() {
    const { auth } = usePage<SharedData>().props;
    const initials = useInitials();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    className="bg-secondary text-secondary-foreground hover:ring-border grid size-8 place-items-center rounded-full text-xs font-semibold hover:ring-2"
                    aria-label="Account menu"
                >
                    {initials(auth.user.name)}
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-60">
                <DropdownMenuLabel className="font-normal">
                    <div className="truncate font-medium">{auth.user.name}</div>
                    <div className="text-muted-foreground truncate text-xs">{auth.user.email}</div>
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                    <Link href={route('settings')} className="w-full">
                        <Settings className="mr-2" /> Settings
                    </Link>
                </DropdownMenuItem>
                {auth.user.is_admin && (
                    <DropdownMenuItem asChild>
                        <Link href={route('admin.dashboard')} className="w-full">
                            <Shield className="mr-2" /> Admin
                        </Link>
                    </DropdownMenuItem>
                )}
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                    <Link href={route('logout')} method="post" as="button" className="w-full">
                        <LogOut className="mr-2" /> Log out
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function ProvidedBy() {
    const { brand } = usePage<SharedData>().props;

    return (
        <a
            href={brand.url ?? '#'}
            target="_blank"
            rel="noopener noreferrer"
            className="text-muted-foreground hover:text-foreground mt-10 flex flex-col items-start gap-2 border-t px-3 pt-6 text-xs transition-colors"
        >
            Provided by
            <BrandLogo className="h-7 opacity-90" />
        </a>
    );
}

interface PortalLayoutProps {
    shell?: PortalShell;
    children: ReactNode;
    /** Hide the guide sidebar (e.g. on the settings page). */
    bare?: boolean;
}

export default function PortalLayout({ shell, children, bare = false }: PortalLayoutProps) {
    const { auth, name } = usePage<SharedData>().props;
    const [searchOpen, setSearchOpen] = useState(false);
    const [menuOpen, setMenuOpen] = useState(false);

    const organisation = shell?.organisation ?? auth.user.organisation ?? null;
    const accent = organisation?.accent_color || '#346ddb';

    useEffect(() => {
        document.documentElement.style.setProperty('--kb-accent', accent);
    }, [accent]);

    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            const typing = (event.target as HTMLElement)?.closest('input, textarea, [contenteditable]');

            if ((event.key === 'k' && (event.metaKey || event.ctrlKey)) || (event.key === '/' && !typing)) {
                event.preventDefault();
                setSearchOpen(true);
            }
        };

        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, []);

    const isMac = typeof navigator !== 'undefined' && /Mac|iPhone|iPad/.test(navigator.platform);

    return (
        <div className="min-h-svh" style={{ '--kb-accent': accent } as CSSProperties}>
            <header className="bg-background/85 supports-[backdrop-filter]:bg-background/70 sticky top-0 z-40 border-b backdrop-blur">
                <div className="mx-auto flex h-16 max-w-[90rem] items-center gap-3 px-4 sm:px-6">
                    {!bare && shell && (
                        <Button
                            variant="ghost"
                            size="icon"
                            className="-ml-2 size-9 lg:hidden"
                            onClick={() => setMenuOpen(true)}
                            aria-label="Open menu"
                        >
                            <Menu className="size-5" />
                        </Button>
                    )}

                    <Link href="/" className="flex min-w-0 items-center gap-2.5 lg:w-[15.5rem]">
                        {organisation && <OrganisationMark organisation={organisation} />}
                        <span className="line-clamp-2 text-[0.95rem] leading-tight font-semibold" title={organisation?.name ?? name}>
                            {organisation?.name ?? name}
                        </span>
                    </Link>

                    {shell && (
                        <button
                            type="button"
                            onClick={() => setSearchOpen(true)}
                            className="bg-muted/60 hover:bg-muted text-muted-foreground mx-auto hidden h-10 w-full max-w-md items-center gap-2 rounded-full border px-4 text-sm transition-colors sm:flex"
                        >
                            <Search className="size-4" />
                            <span className="flex-1 text-left">Search…</span>
                            <kbd className="bg-background rounded border px-1.5 py-0.5 font-sans text-[0.7rem]">{isMac ? '⌘' : 'Ctrl'} K</kbd>
                        </button>
                    )}

                    <div className="ml-auto flex items-center gap-1.5">
                        {shell && (
                            <Button variant="ghost" size="icon" className="size-9 sm:hidden" onClick={() => setSearchOpen(true)} aria-label="Search">
                                <Search className="size-5" />
                            </Button>
                        )}
                        {auth.user.is_admin && shell && organisation && <ViewAsSwitcher current={organisation} organisations={shell.organisations} />}
                        <AppearanceToggleDropdown />
                        <UserMenu />
                    </div>
                </div>
            </header>

            <div className="mx-auto flex max-w-[90rem]">
                {!bare && shell && (
                    <aside className="sticky top-16 hidden h-[calc(100svh-4rem)] w-[17.5rem] shrink-0 flex-col overflow-y-auto border-r px-4 py-8 lg:flex">
                        <SidebarNav navigation={shell.navigation} />
                        <div className="mt-auto">
                            <ProvidedBy />
                        </div>
                    </aside>
                )}

                <div className="min-w-0 flex-1">{children}</div>
            </div>

            {!bare && shell && (
                <Sheet open={menuOpen} onOpenChange={setMenuOpen}>
                    <SheetContent side="left" className="w-[18rem] overflow-y-auto p-4 pt-12">
                        <SheetTitle className="sr-only">Navigation</SheetTitle>
                        <SidebarNav navigation={shell.navigation} onNavigate={() => setMenuOpen(false)} />
                        <ProvidedBy />
                    </SheetContent>
                </Sheet>
            )}

            {shell && <SearchDialog open={searchOpen} onOpenChange={setSearchOpen} />}
            <FlashToast />
        </div>
    );
}
