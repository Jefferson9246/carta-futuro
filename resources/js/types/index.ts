import type { LucideIcon } from 'lucide-vue-next';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export interface SharedData {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    flash: { status: string | null };
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export type BreadcrumbItemType = BreadcrumbItem;

export type LetterStatus = 'awaiting_confirmation' | 'scheduled' | 'sending' | 'delivered' | 'failed' | 'cancelled';

export interface LetterSummary {
    id: string;
    /** null quando a carta está selada e ainda não foi entregue. */
    subject: string | null;
    deliveryDate: string;
    deliverAt: string;
    createdAt: string;
    status: LetterStatus;
    statusLabel: string;
    isToSelf: boolean;
    recipient: string;
    isChangeable: boolean;
    canCancel: boolean;
    isSealed: boolean;
    openedAt: string | null;
    attachmentsCount: number;
}

export interface LetterAttachmentItem {
    id: number;
    name: string;
    size: number;
    url: string;
}

export interface LetterDetail extends LetterSummary {
    body: string | null;
    attachments: LetterAttachmentItem[];
}

export interface LetterFormData {
    subject: string;
    body: string;
    deliver_on: string;
    timezone: string;
    sender_email?: string;
    sender_name: string;
    recipient_type: 'self' | 'other';
    recipient_email: string;
    recipient_name: string;
    is_sealed: boolean;
    attachments: File[];
    remove_attachments?: number[];
    website?: string;
}
