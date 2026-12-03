<div id="sidebarEdge" aria-hidden="true"></div>
<?php
$workspaceNavIcons = [
    'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    'scholars' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    'scholarships' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h8M8 11h8M8 15h5"/>',
    'reports' => '<path d="M3 3v18h18M8 16V9m5 7V5m5 11v-4"/>',
    'renewals' => '<path d="M20 7v5h-5M4 17v-5h5"/><path d="M5.6 9a7 7 0 0 1 11.6-2L20 12M4 12l2.8 5a7 7 0 0 0 11.6-2"/>',
    'activity' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
    'user-management' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 8v6m3-3h-6"/>',
    'system-settings' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>',
    'settings' => '<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1a1.7 1.7 0 0 1-2.4 2.4l-.1-.1a1.7 1.7 0 0 0-2.9 1.2v.2a1.7 1.7 0 0 1-3.4 0v-.2a1.7 1.7 0 0 0-2.9-1.2l-.1.1a1.7 1.7 0 0 1-2.4-2.4l.1-.1a1.7 1.7 0 0 0-1.2-2.9H4a1.7 1.7 0 0 1 0-3.4h.2a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a1.7 1.7 0 0 1 2.4-2.4l.1.1a1.7 1.7 0 0 0 2.9-1.2V2a1.7 1.7 0 0 1 3.4 0v.2a1.7 1.7 0 0 0 2.9 1.2l.1-.1a1.7 1.7 0 0 1 2.4 2.4l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.2a1.7 1.7 0 0 1 0 3.4h-.2a1.7 1.7 0 0 0-1.2 2.9Z"/>',
];
$renderWorkspaceIcon = static function (string $name) use ($workspaceNavIcons): void {
    if (isset($workspaceNavIcons[$name])) echo '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $workspaceNavIcons[$name] . '</svg>';
};
?>
<aside id="sidebar" inert aria-label="Workspace navigation" class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
    <div class="workspace-sidebar-brand flex h-20 shrink-0 items-center gap-3 border-b border-slate-200 px-6 dark:border-slate-800">
        <div class="h-11 w-11 flex-shrink-0 flex items-center justify-center">
            <img src="<?= $config['logo_path'] ?>" alt="DYCI Logo" class="h-full w-full object-contain drop-shadow-sm">
        </div>
        <div><b>DYSL</b><div class="text-xs text-slate-500">Scholarship Library</div></div>
    </div>
    <div class="min-h-0 flex-1 overflow-y-auto py-4">
        <nav aria-label="Scholarship workspace">
            <?php foreach (['dashboard' => 'Dashboard', 'scholars' => 'Scholars &amp; Discounts', 'scholarships' => 'Scholarship Library', 'reports' => 'Reports &amp; Records'] as $view => $label): ?>
                <?php if (isset($workspacePageTitle)): ?>
                    <a href="index#<?= $view ?>" class="nav<?= ($workspaceActiveView ?? '') === $view ? ' active' : '' ?>"
                        <?= ($workspaceActiveView ?? '') === $view ? 'aria-current="location"' : '' ?>><?php $renderWorkspaceIcon($view); ?><?= $label ?></a>
                <?php else: ?>
                    <button type="button" data-view="<?= $view ?>" class="nav<?= $view === 'dashboard' ? ' active' : '' ?>"><?php $renderWorkspaceIcon($view); ?><?= $label ?></button>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (canManageRecords($account['role'])): ?>
                <?php if (isset($workspacePageTitle)): ?>
                    <a href="index#renewals" class="nav"><?php $renderWorkspaceIcon('renewals'); ?>Scholarship Renewals</a>
                <?php else: ?>
                    <button type="button" data-click="openScholarshipRenewals" class="nav"><?php $renderWorkspaceIcon('renewals'); ?>Scholarship Renewals</button>
                <?php endif; ?>
            <?php endif; ?>
        </nav>
        <nav class="mt-5" aria-label="Administration">
            <?php if ($isAdmin): ?>
                <?php if (isset($workspacePageTitle)): ?><a href="index#activity" class="nav"><?php $renderWorkspaceIcon('activity'); ?>Audit Logs</a>
                <?php else: ?><button type="button" data-view="activity" class="nav"><?php $renderWorkspaceIcon('activity'); ?>Audit Logs</button><?php endif; ?>
                <a href="/user-management" class="nav<?= ($workspaceActiveView ?? '') === 'user-management' ? ' active' : '' ?>"<?= ($workspaceActiveView ?? '') === 'user-management' ? ' aria-current="page"' : '' ?>><?php $renderWorkspaceIcon('user-management'); ?>User Management</a>
                <?php if (isset($workspacePageTitle)): ?><a href="index#system-settings" class="nav"><?php $renderWorkspaceIcon('system-settings'); ?>System Settings</a>
                <?php else: ?><button type="button" data-view="system-settings" class="nav"><?php $renderWorkspaceIcon('system-settings'); ?>System Settings</button><?php endif; ?>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
                <?php if (isset($workspacePageTitle)): ?><a href="index#settings" class="nav"><?php $renderWorkspaceIcon('settings'); ?>Settings</a>
                <?php else: ?><button type="button" data-view="settings" class="nav"><?php $renderWorkspaceIcon('settings'); ?>Settings</button><?php endif; ?>
            <?php endif; ?>
        </nav>
    </div>
<div class="shrink-0 border-t border-slate-200 dark:border-slate-800">
    <div class="flex items-center justify-between bg-slate-50 px-6 py-4 dark:bg-slate-800">
        <div class="flex items-center gap-3">
            <span class="sidebar-account-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/></svg></span>
<b class="text-sm"><?= accountRoleLabel($account['role']) ?></b>
        </div>
        <form method="post" action="logout">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit" aria-label="Log out" class="rounded-lg p-2 text-slate-600 hover:text-red-700 dark:text-slate-300" title="Log out">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
        </button>
        </form>
    </div>
</div>
</aside>
