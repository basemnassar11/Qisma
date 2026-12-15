import type { Period } from '@/lib/period';

/** Props of one Period report; shared by the page, PNG card, text summary and printable report. */
export type Report = {
    period: Period;
    totals: { bills: number; settled: number; unsettled: number };
    members: {
        id: number;
        name: string;
        is_active: boolean;
        default_bps: number;
        paid: number;
        share: number;
        balance: number;
    }[];
    transfers: { from: number; to: number; piasters: number }[];
    bills: {
        id: number;
        title: string;
        category: string;
        amount: number;
        bill_date: string;
        payer: string;
    }[];
    settlements: {
        id: number;
        from: string;
        to: string;
        amount: number;
        settled_at: string;
        note: string | null;
    }[];
};
