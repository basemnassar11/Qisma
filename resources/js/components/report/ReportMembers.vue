<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { useI18n } from '@/composables/useI18n';
import { balanceStatus } from '@/lib/balanceStatus';
import type { Report } from '@/types/report';

defineProps<{ members: Report['members'] }>();

const { t, money } = useI18n();

/** 5000 bps -> "50%", 3333 -> "33.33%". */
const percent = (bps: number) => `${bps / 100}%`;
</script>

<template>
    <div class="overflow-x-auto rounded-xl border">
        <table class="w-full text-sm" data-test="report-members">
            <thead class="bg-muted/50 text-muted-foreground">
                <tr>
                    <th class="px-3 py-2 text-start font-medium">
                        {{ t('reports.member') }}
                    </th>
                    <th class="px-3 py-2 text-end font-medium">
                        {{ t('reports.default_share') }}
                    </th>
                    <th class="px-3 py-2 text-end font-medium">
                        {{ t('reports.paid') }}
                    </th>
                    <th class="px-3 py-2 text-end font-medium">
                        {{ t('reports.share') }}
                    </th>
                    <th class="px-3 py-2 text-end font-medium">
                        {{ t('reports.balance') }}
                    </th>
                    <th class="px-3 py-2 text-start font-medium">
                        {{ t('reports.status') }}
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <tr v-for="member in members" :key="member.id">
                    <td class="px-3 py-2 font-medium">{{ member.name }}</td>
                    <td class="px-3 py-2 text-end" dir="ltr">
                        {{ percent(member.default_bps) }}
                    </td>
                    <td class="px-3 py-2 text-end" dir="ltr">
                        {{ money(member.paid) }}
                    </td>
                    <td class="px-3 py-2 text-end" dir="ltr">
                        {{ money(member.share) }}
                    </td>
                    <td
                        class="px-3 py-2 text-end font-semibold"
                        :class="balanceStatus(member.balance).text"
                        dir="ltr"
                    >
                        {{ money(member.balance) }}
                    </td>
                    <td class="px-3 py-2">
                        <Badge
                            class="border-transparent"
                            :class="balanceStatus(member.balance).class"
                        >
                            {{ t(balanceStatus(member.balance).label) }}
                        </Badge>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
