<?php

namespace App\Support;

use App\Models\User;
use App\Services\PortalService;
use Illuminate\Support\Str;

/**
 * Builds the sidebar navigation for the signed-in user.
 * One definition drives the desktop sidebar, the mobile menu and the topbar breadcrumb,
 * and every link is filtered by the same permission names the routes use.
 */
class Navigation
{
    /**
     * @param  array<string, array<string, string>>  $templateGroups  category => [name => view path], from the template manager
     * @return array<int, array<string, mixed>>
     */
    public static function for(User $user, array $templateGroups = []): array
    {
        $modules = [
            [
                'label' => 'Portal Management',
                'icon' => 'bi-globe-americas',
                'children' => [
                    self::link('Dashboard', 'bi-speedometer2', 'portal.dashboard', ['portal.dashboard'], 'portal.view'),
                    // "Create" pages have no menu entry of their own: they open from the list's Add button
                    // and highlight the list, which keeps the sidebar short.
                    self::link('Services', 'bi-grid', 'portal.services.index', ['portal.services.index', 'portal.services.show', 'portal.services.edit', 'portal.services.create'], 'portal.view'),
                    self::link('Inquiries', 'bi-inbox', 'portal.inquiries.index', ['portal.inquiries.index', 'portal.inquiries.show'], 'portal.view', 'inquiries'),
                    self::link('Archived Services', 'bi-archive', 'portal.services.archives', ['portal.services.archives'], 'portal.view'),
                    self::link('Archived Inquiries', 'bi-archive', 'portal.inquiries.archives', ['portal.inquiries.archives'], 'portal.view'),
                ],
            ],
            [
                'label' => 'Quotations',
                'icon' => 'bi-file-earmark-text',
                'children' => [
                    self::link('Dashboard', 'bi-speedometer2', 'quotations.dashboard', ['quotations.dashboard'], 'quotations.view'),
                    self::link('Quotation List', 'bi-list-ul', 'quotations.index', ['quotations.index', 'quotations.show', 'quotations.edit', 'quotations.prepare', 'quotations.create'], 'quotations.view'),
                    self::link('Archives', 'bi-archive', 'quotations.archives', ['quotations.archives'], 'quotations.view'),
                ],
            ],
            [
                'label' => 'Schedules',
                'icon' => 'bi-calendar-check',
                'children' => [
                    self::link('Dashboard', 'bi-speedometer2', 'schedules.dashboard', ['schedules.dashboard'], 'schedules.view'),
                    self::link('Schedule List', 'bi-list-ul', 'schedules.index', ['schedules.index', 'schedules.show', 'schedules.edit', 'schedules.coc', 'schedules.report.prepare', 'schedules.create', 'schedules.from-quote'], 'schedules.view'),
                    self::link('Archives', 'bi-archive', 'schedules.archives', ['schedules.archives'], 'schedules.view'),
                ],
            ],
            [
                'label' => 'Users & Access',
                'icon' => 'bi-people',
                'children' => [
                    self::link('Dashboard', 'bi-speedometer2', 'users.dashboard', ['users.dashboard'], 'users.view'),
                    self::link('Users', 'bi-person-lines-fill', 'users.index', ['users.index', 'users.show', 'users.edit', 'users.create'], 'users.view'),
                    self::link('Archived Users', 'bi-archive', 'users.archives', ['users.archives'], 'users.view'),
                    self::link('Roles', 'bi-shield-lock', 'roles.index', ['roles.*'], 'roles.view'),
                    self::link('Permissions', 'bi-key', 'permissions.index', ['permissions.*'], 'permissions.view'),
                ],
            ],
            [
                'label' => 'Templates',
                'icon' => 'bi-file-earmark-code',
                'children' => self::templateLinks($templateGroups),
            ],
        ];

        $result = [];

        foreach ($modules as $module) {
            $children = array_values(array_filter(
                $module['children'],
                fn (array $child) => $child['permission'] === null || $user->hasPermission($child['permission'])
            ));

            if ($children === []) {
                continue;
            }

            foreach ($children as &$child) {
                $child['badge'] = self::badge($child['badge']);
                $child['active'] = self::isActive($child);
            }
            unset($child);

            $result[] = [
                'label' => $module['label'],
                'icon' => $module['icon'],
                'url' => $children[0]['url'],
                'id' => 'nav-' . Str::slug($module['label']),
                'active' => collect($children)->contains(fn (array $c) => request()->routeIs(...$c['patterns'])),
                'children' => $children,
            ];
        }

        return $result;
    }

    /**
     * The active module and link, for the topbar breadcrumb.
     *
     * @return array{module: ?string, page: ?string, action?: ?string}
     */
    public static function current(array $modules): array
    {
        foreach ($modules as $module) {
            foreach ($module['children'] as $child) {
                if ($child['active']) {
                    return ['module' => $module['label'], 'page' => $child['label'], 'action' => self::action()];
                }
            }
        }

        // Inside a module but on a page with no own menu entry (e.g. the template manager start page)
        foreach ($modules as $module) {
            if ($module['active']) {
                return ['module' => null, 'page' => $module['label']];
            }
        }

        return ['module' => null, 'page' => null];
    }

    /**
     * Last breadcrumb step for pages that share a menu entry with their list.
     */
    private static function action(): ?string
    {
        return match (true) {
            request()->routeIs('*.create', 'schedules.from-quote') => 'New',
            request()->routeIs('*.edit') => 'Edit',
            request()->routeIs('*.show') => 'Details',
            default => null,
        };
    }

    private static function link(string $label, string $icon, string $route, array $patterns, ?string $permission, ?string $badge = null, array $params = []): array
    {
        return [
            'label' => $label,
            'icon' => $icon,
            'url' => route($route, $params),
            'patterns' => $patterns,
            'query' => $params,
            'permission' => $permission,
            'badge' => $badge,
        ];
    }

    private static function templateLinks(array $templateGroups): array
    {
        if ($templateGroups === []) {
            return [self::link('Template Manager', 'bi-file-earmark-code', 'templates.index', ['templates.*'], 'templates.manage')];
        }

        $links = [];

        foreach ($templateGroups as $category => $items) {
            foreach ($items as $name => $viewPath) {
                $links[] = self::link(
                    Str::headline($name) . ' (' . ucfirst($category) . ')',
                    'bi-file-earmark-code',
                    'templates.index',
                    ['templates.*'],
                    'templates.manage',
                    null,
                    ['view' => $viewPath, 'type' => $category]
                );
            }
        }

        return $links;
    }

    private static function isActive(array $link): bool
    {
        if (! request()->routeIs(...$link['patterns'])) {
            return false;
        }

        // Template links share one route and are told apart by their query string
        if (isset($link['query']['view'])) {
            return request()->input('view') === $link['query']['view'];
        }

        return true;
    }

    private static function badge(?string $type): ?int
    {
        if ($type === 'inquiries') {
            $count = PortalService::getPendingInquiriesCount();

            return $count > 0 ? $count : null;
        }

        return null;
    }
}
