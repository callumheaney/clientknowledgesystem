import { LucideIcon } from 'lucide-react';
import type { Config } from 'ziggy-js';

export interface Organisation {
    id: number;
    name: string;
    logo_url?: string | null;
    accent_color?: string | null;
}

export interface User {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    avatar?: string;
    organisation?: Organisation | null;
    [key: string]: unknown;
}

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    url: string;
    icon?: LucideIcon | null;
    isActive?: boolean;
}

export interface Brand {
    name: string;
    logo?: string | null;
    logo_dark?: string | null;
    mark?: string | null;
    url?: string | null;
    mcp_name: string;
}

export interface SharedData {
    name: string;
    brand: Brand;
    auth: Auth;
    flash: { success?: string | null; token?: string | null };
    ziggy: Config & { location: string };
    [key: string]: unknown;
}

export interface NavGuide {
    id: number;
    title: string;
    slug: string;
    icon?: string | null;
    url: string;
    children: NavGuide[];
}

export interface NavCollection {
    id: number;
    title: string;
    slug: string;
    description?: string | null;
    icon?: string | null;
    guides: NavGuide[];
}

export interface PortalShell {
    organisation: Organisation;
    navigation: NavCollection[];
    organisations: { id: number; name: string }[];
}

export interface TocItem {
    id: string;
    text: string;
    level: number;
}

export interface SearchResult {
    id: number;
    title: string;
    description?: string | null;
    collection: string;
    excerpt: string;
    url: string;
}

export interface McpToken {
    id: string;
    name: string;
    type: 'token' | 'oauth';
    scopes: string[];
    created_at: string | null;
    expires_at: string | null;
}

export interface Paginated<T> {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    total: number;
}
