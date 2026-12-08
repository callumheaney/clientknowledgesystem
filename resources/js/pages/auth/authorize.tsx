import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/auth-layout';
import { type SharedData } from '@/types';
import { Head, usePage } from '@inertiajs/react';
import { Check } from 'lucide-react';

interface Props {
    client: { name: string };
    scopes: string[];
    request: { state: string | null; client_id: string; auth_token: string };
    csrf: string;
    approveUrl: string;
    mcpEnabled: boolean;
}

/**
 * OAuth consent screen, shown when an AI app (e.g. a Claude.ai connector) asks to connect.
 * Uses plain form posts because approval redirects back to the app's own domain.
 */
export default function Authorize({ client, scopes, request, csrf, approveUrl, mcpEnabled }: Props) {
    const { auth } = usePage<SharedData>().props;

    const hidden = (
        <>
            <input type="hidden" name="_token" value={csrf} />
            <input type="hidden" name="state" value={request.state ?? ''} />
            <input type="hidden" name="client_id" value={request.client_id} />
            <input type="hidden" name="auth_token" value={request.auth_token} />
        </>
    );

    return (
        <AuthLayout
            title={`Connect ${client.name}?`}
            description={
                <>
                    Signed in as <strong className="text-foreground">{auth.user.email}</strong>
                </>
            }
        >
            <Head title="Authorise app" />

            {!mcpEnabled && (
                <div className="mb-5 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm dark:border-amber-800 dark:bg-amber-950/40">
                    MCP access is turned off for your account, so this app won't be able to read your guides until you turn it on under{' '}
                    <strong>Settings → AI &amp; MCP</strong>.
                </div>
            )}

            <p className="mb-3 text-sm font-medium">{client.name} will be able to:</p>
            <ul className="mb-6 space-y-2">
                {scopes.map((scope) => (
                    <li key={scope} className="flex items-start gap-2 text-sm">
                        <Check className="mt-0.5 size-4 shrink-0 text-green-600" />
                        {scope}
                    </li>
                ))}
            </ul>

            <div className="grid grid-cols-2 gap-3">
                <form method="post" action={approveUrl}>
                    <input type="hidden" name="_method" value="DELETE" />
                    {hidden}
                    <Button type="submit" variant="outline" className="w-full">
                        Cancel
                    </Button>
                </form>
                <form method="post" action={approveUrl}>
                    {hidden}
                    <Button type="submit" className="w-full">
                        Allow
                    </Button>
                </form>
            </div>
        </AuthLayout>
    );
}
