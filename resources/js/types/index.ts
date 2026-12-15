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
    [key: string]: unknown;
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    flash: { status: string | null };
    uploadLimits: { maxRequestBytes: number | null; maxFileBytes: number | null };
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
    is_admin?: boolean;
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
    isSurpriseDate: boolean;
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
    mime: string;
    url: string;
}

export type GoalOutcome = 'achieved' | 'partial' | 'missed';

export interface LetterGoalItem {
    id: number;
    text: string;
    outcome: GoalOutcome | null;
    outcomeLabel: string | null;
}

/** Carta ligada (original ou resposta) do mesmo usuário. */
export interface LinkedLetter {
    id: string;
    subject: string | null;
    writtenOn: string;
    deliveryDate: string;
    status: LetterStatus;
}

export interface LetterDetail extends LetterSummary {
    body: string | null;
    attachments: LetterAttachmentItem[];
    voice: LetterAttachmentItem | null;
    goals: LetterGoalItem[];
    parent: LinkedLetter | null;
    replies: LinkedLetter[];
}

/** Dados da carta que está sendo respondida (formulário de resposta). */
export interface ReplyTo {
    token: string;
    subject: string;
    writtenOn: string;
    isToSelf: boolean;
    senderName: string | null;
    goalsTotal: number;
    goalsAchieved: number;
    readerEmail: string;
    readerName: string | null;
}

export type LetterFormData = {
    subject: string;
    body: string;
    date_mode: 'exact' | 'surprise';
    deliver_on: string;
    deliver_from: string;
    deliver_until: string;
    timezone: string;
    sender_email?: string;
    sender_name: string;
    recipient_type: 'self' | 'other' | 'sender';
    recipient_email: string;
    recipient_name: string;
    is_sealed: boolean;
    goals: string[];
    reply_token?: string;
    attachments: File[];
    voice: File | null;
    remove_attachments?: number[];
    website?: string;
};
