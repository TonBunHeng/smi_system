<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Sidebar groups for each role (IIS specification §4–6) and breadcrumbs.
 *
 * An item appears only when its route exists and the user may open it, so the
 * menu grows as modules are added. Each item: label, route, optional query
 * params, permission module (or 'super' for Super Admin–only) and icon.
 */
class Navigation
{
    /** @var array<int, array{label: string, items: array}> */
    private array $groups;

    private ?array $current = null;

    public function __construct(private User $user, private Request $request)
    {
        $this->groups = $this->visible(match (true) {
            $user->isAdministrator() => $this->administration(),
            $user->isSupervisor() => $this->supervisor(),
            default => $this->student(),
        });
    }

    public static function for(Request $request): self
    {
        return new self($request->user(), $request);
    }

    public function groups(): array
    {
        return $this->groups;
    }

    /** The item matching the current page, with its group label. */
    public function current(): ?array
    {
        if ($this->current !== null) {
            return $this->current ?: null;
        }
        $best = [];
        $bestScore = 0;
        $route = $this->request->route()?->getName();
        foreach ($this->groups as $group) {
            foreach ($group['items'] as $item) {
                if (! in_array($route, $item['match'], true)) {
                    continue;
                }
                $params = $item['params'];
                $matches = collect($params)->every(fn ($value, $key) => (string) $this->request->query($key) === (string) $value);
                // Prefer the item whose query parameters match the request most specifically.
                $score = $matches ? 1 + count($params) : (empty($params) ? 1 : 0);
                if ($score > $bestScore) {
                    [$best, $bestScore] = [$item + ['group' => $group['label']], $score];
                }
            }
        }
        $this->current = $best;

        return $best ?: null;
    }

    public function isCurrent(array $item): bool
    {
        $current = $this->current();

        return $current && $current['route'] === $item['route'] && $current['params'] === $item['params'];
    }

    /** [label => url|null] from the home page to the current page. */
    public function breadcrumbs(?string $title = null): array
    {
        $home = [__('Home') => route('dashboard')];
        $current = $this->current();
        if (! $current) {
            return $home + ($title ? [$title => null] : []);
        }
        if ($current['route'] === 'dashboard') {
            return [__('Home') => null];
        }
        $trail = $home;
        if ($current['group'] !== $current['label']) {
            $trail[$current['group']] = null;
        }
        // A detail page (e.g. users.show) links back to its list and ends with its own title.
        $detail = $title && $this->request->route()?->getName() !== $current['route'];
        $trail[$current['label']] = $detail ? $current['url'] : null;
        if ($detail && $title !== $current['label']) {
            $trail[$title] = null;
        }

        return $trail;
    }

    private function visible(array $groups): array
    {
        $result = [];
        foreach ($groups as $label => $items) {
            $shown = [];
            foreach ($items as $item) {
                $item += ['params' => [], 'module' => null, 'action' => 'view', 'icon' => 'file', 'match' => []];
                if (! Route::has($item['route']) || ! $this->allowed($item)) {
                    continue;
                }
                $item['match'] = array_values(array_unique(array_merge([$item['route']], $item['match'])));
                $item['label'] = __($item['label']);
                $item['url'] = route($item['route'], $item['params']);
                $shown[] = $item;
            }
            if ($shown) {
                $result[] = ['label' => __($label), 'items' => $shown];
            }
        }

        return $result;
    }

    private function allowed(array $item): bool
    {
        if ($item['module'] === 'super') {
            return $this->user->isSuperAdmin();
        }

        return $item['module'] === null || $this->user->hasPermission($item['module'], $item['action']);
    }

    private function administration(): array
    {
        return [
            'Dashboard' => [
                ['label' => 'Overview', 'route' => 'dashboard', 'icon' => 'grid'],
                ['label' => 'System Statistics', 'route' => 'statistics.index', 'module' => 'analytics', 'icon' => 'chart'],
            ],
            'User Management' => [
                ['label' => 'Students', 'route' => 'users.index', 'params' => ['role' => 'intern'], 'module' => 'users', 'icon' => 'users', 'match' => ['users.show']],
                ['label' => 'Supervisors', 'route' => 'users.index', 'params' => ['role' => 'supervisor'], 'module' => 'users', 'icon' => 'user-check'],
                ['label' => 'Administrators', 'route' => 'users.index', 'params' => ['role' => 'admin'], 'module' => 'super', 'icon' => 'shield'],
                ['label' => 'User Accounts', 'route' => 'users.index', 'module' => 'users', 'icon' => 'users'],
            ],
            'Internship Management' => [
                ['label' => 'Internship Programs', 'route' => 'programs.index', 'module' => 'programs', 'icon' => 'case', 'match' => ['programs.show', 'programs.edit']],
                ['label' => 'Companies / Organizations', 'route' => 'companies.index', 'module' => 'companies', 'icon' => 'building', 'match' => ['companies.show', 'companies.edit']],
                ['label' => 'Internship Applications', 'route' => 'registrations.applications', 'module' => 'registrations', 'icon' => 'file'],
                ['label' => 'Student Registrations', 'route' => 'registrations.index', 'module' => 'registrations', 'icon' => 'user-check', 'match' => ['registrations.show']],
                ['label' => 'Internship Placements', 'route' => 'assignments.index', 'module' => 'registrations', 'icon' => 'case', 'match' => ['placements.show']],
                ['label' => 'Supervisor Assignments', 'route' => 'supervisor-assignments.index', 'module' => 'registrations', 'icon' => 'user-check'],
            ],
            'Academic Management' => [
                ['label' => 'Academic Years', 'route' => 'academic-years.index', 'module' => 'academics', 'match' => ['academic-years.edit'], 'icon' => 'calendar-check'],
                ['label' => 'Academic Cohorts', 'route' => 'academics.index', 'module' => 'academics', 'match' => ['academics.edit'], 'icon' => 'cap'],
                ['label' => 'Departments', 'route' => 'departments.index', 'module' => 'academics', 'match' => ['departments.edit'], 'icon' => 'building'],
                ['label' => 'Majors', 'route' => 'majors.index', 'module' => 'academics', 'match' => ['majors.edit'], 'icon' => 'cap'],
                ['label' => 'Student Groups', 'route' => 'student-groups.index', 'module' => 'academics', 'match' => ['student-groups.show'], 'icon' => 'users'],
            ],
            'Internship Monitoring' => [
                ['label' => 'Attendance', 'route' => 'attendance.index', 'module' => 'attendance', 'icon' => 'clock', 'match' => ['attendance.code']],
                ['label' => 'Internship Schedule', 'route' => 'calendar.index', 'module' => 'schedule', 'icon' => 'calendar-check'],
                ['label' => 'Student Progress', 'route' => 'progress.index', 'module' => 'registrations', 'icon' => 'chart'],
                ['label' => 'Weekly Reports', 'route' => 'reports.index', 'params' => ['type' => 'weekly'], 'module' => 'reports', 'match' => ['reports.show'], 'icon' => 'file'],
                ['label' => 'Final Reports', 'route' => 'reports.index', 'params' => ['type' => 'final'], 'module' => 'reports', 'match' => ['reports.show'], 'icon' => 'file'],
            ],
            'Assessment & Evaluation' => [
                ['label' => 'Evaluation Criteria', 'route' => 'criteria.index', 'module' => 'evaluations', 'match' => ['criteria.edit'], 'icon' => 'checks'],
                ['label' => 'Supervisor Evaluations', 'route' => 'evaluations.index', 'module' => 'evaluations', 'icon' => 'checks'],
                ['label' => 'Final Results', 'route' => 'results.index', 'module' => 'evaluations', 'icon' => 'chart'],
            ],
            'Documents & Certificates' => [
                ['label' => 'Document Management', 'route' => 'documents.index', 'module' => 'documents', 'icon' => 'file'],
                ['label' => 'Certificate Management', 'route' => 'certificates.index', 'module' => 'certificates', 'icon' => 'cap', 'match' => ['certificates.print']],
            ],
            'Communication' => [
                ['label' => 'Messages', 'route' => 'messages.index', 'module' => 'communication', 'icon' => 'mail'],
                ['label' => 'Notifications', 'route' => 'notifications.index', 'icon' => 'bell'],
                ['label' => 'Announcements', 'route' => 'announcements.index', 'module' => 'communication', 'icon' => 'megaphone', 'match' => ['announcements.edit']],
            ],
            'Reports & Analytics' => [
                ['label' => 'Institutional Reports', 'route' => 'institutional-reports.index', 'module' => 'analytics', 'icon' => 'file'],
                ['label' => 'Internship Statistics', 'route' => 'analytics.index', 'module' => 'analytics', 'icon' => 'chart'],
            ],
            'System Administration' => [
                ['label' => 'Excel / CSV Import', 'route' => 'imports.index', 'module' => 'imports', 'icon' => 'download'],
                ['label' => 'Activity Logs', 'route' => 'activities.index', 'module' => 'activity', 'icon' => 'clock'],
                ['label' => 'Roles & Permissions', 'route' => 'permissions.index', 'module' => 'super', 'icon' => 'shield'],
                ['label' => 'System Settings', 'route' => 'settings.index', 'module' => 'super', 'icon' => 'settings'],
                ['label' => 'Backup & Data Management', 'route' => 'backups.index', 'module' => 'super', 'icon' => 'download'],
            ],
        ];
    }

    private function student(): array
    {
        return [
            'Main menu' => [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'grid'],
                ['label' => 'My Profile', 'route' => 'profile.show', 'icon' => 'users'],
            ],
            'Internship' => [
                ['label' => 'Internship Programs', 'route' => 'opportunities.index', 'module' => 'programs', 'icon' => 'case'],
                ['label' => 'My Applications', 'route' => 'my-applications.index', 'module' => 'registrations', 'icon' => 'file'],
                ['label' => 'My Internship Placement', 'route' => 'portal.index', 'icon' => 'building', 'match' => ['placements.show']],
                ['label' => 'Attendance', 'route' => 'attendance.index', 'module' => 'attendance', 'icon' => 'clock', 'match' => ['attendance.scan']],
                ['label' => 'Internship Schedule', 'route' => 'calendar.index', 'module' => 'schedule', 'icon' => 'calendar-check'],
            ],
            'Reports & Results' => [
                ['label' => 'Weekly Reports', 'route' => 'submissions.index', 'params' => ['type' => 'weekly'], 'module' => 'reports', 'match' => ['reports.show'], 'icon' => 'file'],
                ['label' => 'Final Report', 'route' => 'submissions.index', 'params' => ['type' => 'final'], 'module' => 'reports', 'match' => ['reports.show'], 'icon' => 'file'],
                ['label' => 'Documents', 'route' => 'documents.index', 'module' => 'documents', 'icon' => 'file'],
                ['label' => 'Evaluations & Results', 'route' => 'evaluations.index', 'module' => 'evaluations', 'icon' => 'checks'],
                ['label' => 'Certificates', 'route' => 'certificates.index', 'module' => 'certificates', 'icon' => 'cap', 'match' => ['certificates.print']],
            ],
            'Communication' => [
                ['label' => 'Messages', 'route' => 'messages.index', 'module' => 'communication', 'icon' => 'mail'],
                ['label' => 'Announcements', 'route' => 'announcements.board', 'icon' => 'megaphone'],
                ['label' => 'Notifications', 'route' => 'inbox.index', 'icon' => 'bell'],
                ['label' => 'Settings', 'route' => 'profile.settings', 'icon' => 'settings'],
            ],
        ];
    }

    private function supervisor(): array
    {
        return [
            'Main menu' => [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'grid'],
                ['label' => 'My Profile', 'route' => 'profile.show', 'icon' => 'users'],
            ],
            'Students' => [
                ['label' => 'Assigned Students', 'route' => 'portal.index', 'icon' => 'users', 'match' => ['placements.show']],
                ['label' => 'Internship Monitoring', 'route' => 'progress.index', 'icon' => 'chart'],
                ['label' => 'Attendance Management', 'route' => 'attendance.index', 'module' => 'attendance', 'icon' => 'clock', 'match' => ['attendance.code']],
                ['label' => 'Internship Schedule', 'route' => 'calendar.index', 'module' => 'schedule', 'icon' => 'calendar-check'],
            ],
            'Review & Assessment' => [
                ['label' => 'Report Review', 'route' => 'submissions.index', 'module' => 'reports', 'match' => ['reports.show'], 'icon' => 'file'],
                ['label' => 'Student Evaluations', 'route' => 'evaluations.index', 'module' => 'evaluations', 'icon' => 'checks'],
                ['label' => 'Documents', 'route' => 'documents.index', 'module' => 'documents', 'icon' => 'file'],
                ['label' => 'Reports', 'route' => 'supervisor-reports.index', 'module' => 'analytics', 'icon' => 'chart'],
            ],
            'Communication' => [
                ['label' => 'Messages', 'route' => 'messages.index', 'module' => 'communication', 'icon' => 'mail'],
                ['label' => 'Announcements', 'route' => 'announcements.board', 'icon' => 'megaphone'],
                ['label' => 'Notifications', 'route' => 'inbox.index', 'icon' => 'bell'],
                ['label' => 'Settings', 'route' => 'profile.settings', 'icon' => 'settings'],
            ],
        ];
    }
}
