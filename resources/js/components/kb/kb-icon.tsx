import { FileText } from 'lucide-react';
import { DynamicIcon, iconNames, type IconName } from 'lucide-react/dynamic';

const known = new Set<string>(iconNames as readonly string[]);

/**
 * Renders a Lucide icon by name (e.g. "mail", "globe"), as stored on collections and guides.
 */
export function KbIcon({ name, className, fallback = true }: { name?: string | null; className?: string; fallback?: boolean }) {
    if (name && known.has(name)) {
        return <DynamicIcon name={name as IconName} className={className} />;
    }

    return fallback ? <FileText className={className} /> : null;
}
