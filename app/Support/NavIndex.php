<?php

namespace App\Support;

use App\Models\User;

/**
 * Searchable index of admin pages shown in the Ctrl+K command palette (role-aware).
 */
class NavIndex
{
    /** @return array<int, array{title: string, group: string, icon: string, url: string}> */
    public function forUser(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $all = [
            ['Dashboard', 'Overview', 'speedometer2', 'admin.dashboard', null],
            ['Alerts Center', 'Overview', 'bell', 'admin.alerts', null],
            ['Analytics', 'Reports', 'graph-up-arrow', 'admin.analytics', ['super_admin', 'accountant']],
            ['Routers', 'Network', 'router', 'admin.network.routers', ['super_admin', 'network_admin']],
            ['Access Points', 'Network', 'broadcast', 'admin.network.access-points', ['super_admin', 'network_admin']],
            ['Active Sessions', 'Network', 'activity', 'admin.network.sessions', ['super_admin', 'network_admin']],
            ['Command Queue', 'Network', 'terminal', 'admin.network.commands', ['super_admin', 'network_admin']],
            ['Reconcile Router Users', 'Network', 'arrow-left-right', 'admin.network.reconcile', ['super_admin', 'network_admin']],
            ['Packages', 'Sales', 'box-seam', 'admin.packages.index', ['super_admin']],
            ['Voucher Batches', 'Sales', 'layers', 'admin.vouchers.batches', ['super_admin', 'cashier', 'accountant']],
            ['Vouchers', 'Sales', 'ticket-perforated', 'admin.vouchers.index', ['super_admin', 'cashier', 'accountant']],
            ['Cashier POS', 'Sales', 'shop', 'cashier.pos', ['super_admin', 'cashier', 'accountant']],
            ['Resellers', 'Sales', 'people', 'admin.resellers', ['super_admin', 'accountant']],
            ['Customers', 'Customers', 'person-lines-fill', 'admin.customers', ['super_admin', 'support_agent', 'cashier', 'accountant']],
            ['Payments', 'Finance', 'credit-card', 'admin.finance.payments', ['super_admin', 'accountant', 'cashier']],
            ['Bank Verification', 'Finance', 'bank', 'admin.finance.bank-transfers', ['super_admin', 'accountant', 'cashier']],
            ['Expenses', 'Finance', 'receipt', 'admin.finance.expenses', ['super_admin', 'accountant']],
            ['Cash Registers', 'Finance', 'cash-stack', 'admin.finance.cash-registers', ['super_admin', 'accountant']],
            ['Reports', 'Reports', 'bar-chart-line', 'admin.reports', ['super_admin', 'accountant']],
            ['Audit Logs', 'System', 'shield-check', 'admin.audit-logs', ['super_admin']],
            ['Sync Outbox', 'System', 'cloud-arrow-up', 'admin.sync', ['super_admin', 'network_admin']],
            ['Backups', 'System', 'database-check', 'admin.backups', ['super_admin']],
            ['Settings & Branding', 'System', 'gear', 'admin.settings', ['super_admin']],
            ['Customer Captive Portal', 'System', 'box-arrow-up-right', 'portal.index', null],
        ];

        $out = [];
        foreach ($all as [$title, $group, $icon, $route, $roles]) {
            if ($roles === null || $user->hasRole($roles)) {
                $out[] = ['title' => $title, 'group' => $group, 'icon' => $icon, 'url' => route($route)];
            }
        }

        return $out;
    }
}
