import PortalLayout from '@/layouts/portal-layout';
import { Head } from '@inertiajs/react';

export default function NoAccess() {
    return (
        <PortalLayout bare>
            <Head title="No knowledge base yet" />
            <main className="mx-auto max-w-lg px-6 py-24 text-center">
                <h1 className="text-2xl font-semibold">Your knowledge base isn't set up yet</h1>
                <p className="text-muted-foreground mt-3">
                    Your account isn't linked to an organisation yet. Please get in touch with us and we'll get you connected.
                </p>
            </main>
        </PortalLayout>
    );
}
