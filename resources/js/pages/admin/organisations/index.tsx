import { EmptyState, PageBody, PageHeader } from '@/components/admin/page';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { OrganisationMark } from '@/layouts/portal-layout';
import { Head, Link, router } from '@inertiajs/react';
import { Bot, Eye, Plus } from 'lucide-react';

interface Organisation {
    id: number;
    name: string;
    slug: string;
    logo_url?: string | null;
    accent_color?: string | null;
    mcp_allowed: boolean;
    users_count: number;
    collections_count: number;
}

export default function OrganisationsIndex({ organisations }: { organisations: Organisation[] }) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Organisations', href: '/admin/organisations' }]}>
            <Head title="Organisations" />
            <PageBody>
                <PageHeader
                    title="Organisations"
                    description="Your clients. Each organisation's contacts can sign in and see the collections shared with it."
                    actions={
                        <Button asChild>
                            <Link href={route('admin.organisations.create')}>
                                <Plus /> New organisation
                            </Link>
                        </Button>
                    }
                />

                {organisations.length === 0 ? (
                    <EmptyState>No organisations yet. Create one, then add contacts who can sign in.</EmptyState>
                ) : (
                    <div className="bg-card overflow-hidden rounded-xl border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-muted-foreground text-left text-xs">
                                <tr>
                                    <th className="px-4 py-2.5 font-medium">Organisation</th>
                                    <th className="px-4 py-2.5 font-medium">Contacts</th>
                                    <th className="px-4 py-2.5 font-medium">Collections</th>
                                    <th className="px-4 py-2.5 font-medium">MCP</th>
                                    <th className="px-4 py-2.5" />
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {organisations.map((org) => (
                                    <tr key={org.id} className="hover:bg-muted/30">
                                        <td className="px-4 py-3">
                                            <Link
                                                href={route('admin.organisations.edit', org.id)}
                                                className="flex items-center gap-3 font-medium hover:underline"
                                            >
                                                <span style={{ ['--kb-accent' as string]: org.accent_color || '#346ddb' }}>
                                                    <OrganisationMark organisation={org} className="size-7" />
                                                </span>
                                                {org.name}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3 tabular-nums">{org.users_count}</td>
                                        <td className="px-4 py-3 tabular-nums">{org.collections_count}</td>
                                        <td className="px-4 py-3">
                                            {org.mcp_allowed ? (
                                                <span className="inline-flex items-center gap-1 text-xs text-green-700 dark:text-green-400">
                                                    <Bot className="size-3.5" /> Allowed
                                                </span>
                                            ) : (
                                                <span className="text-muted-foreground text-xs">Off</span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                onClick={() => router.post(route('admin.view-as'), { organisation_id: org.id })}
                                                title="Preview their knowledge base"
                                            >
                                                <Eye /> Preview
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </PageBody>
        </AppLayout>
    );
}
