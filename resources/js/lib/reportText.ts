import { balanceStatus } from '@/lib/balanceStatus';
import type { Report } from '@/types/report';

type Translate = (key: string) => string;
type Money = (piasters: number) => string;

/** Compact WhatsApp-friendly summary (*bold* markers) of a Period's KPIs, Member statuses and Transfer Plan. */
export function buildReportText(
    report: Report,
    t: Translate,
    money: Money,
): string {
    const names = new Map(report.members.map((m) => [m.id, m.name]));

    const plan = report.transfers.length
        ? report.transfers.map(
              (x) =>
                  `• ${names.get(x.from)} ${t('dashboard.pays')} ${names.get(x.to)}: ${money(x.piasters)}`,
          )
        : [t('dashboard.plan_empty')];

    return [
        `*${t('reports.card_title')}*`,
        `${t('reports.period')}: ${report.period.label}`,
        '',
        `${t('reports.bills')}: ${money(report.totals.bills)}`,
        `${t('reports.settled')}: ${money(report.totals.settled)}`,
        `${t('reports.unsettled')}: ${money(report.totals.unsettled)}`,
        '',
        `*${t('reports.members')}*`,
        ...report.members.map(
            (m) =>
                `• ${m.name}: ${money(m.balance)} (${t(balanceStatus(m.balance).label)})`,
        ),
        '',
        `*${t('dashboard.plan')}*`,
        ...plan,
    ].join('\n');
}
