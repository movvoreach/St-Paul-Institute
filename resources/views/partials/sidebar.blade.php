<aside class="main-sidebar sidebar-light-success sidebar-premium">


    <a href="{{ route('dashboard') }}" class="brand-link" title="វិទ្យាស្ថាន សន្តប៉ូល">
        <img src="{{ asset('backend/dist/img/spilogo.png') }}" alt="SPI Logo" class="brand-image">
        <span class="brand-text">វិទ្យាស្ថាន សន្តប៉ូល</span>
    </a>

    <div class="sidebar">
        @php
            $sidebarUser = Auth::user();
            $sidebarRoleSlug = $sidebarUser ? \App\Http\Controllers\Api\Auth\AuthController::primaryRole($sidebarUser) : null;
            $sidebarRole = $sidebarRoleSlug ? optional($sidebarUser->roles->firstWhere('slug', $sidebarRoleSlug))->name : null;
        @endphp
        <div class="user-panel">
            <a href="{{ route('profile.edit') }}" class="image" title="ប្រវត្តិរូប">
                <img src="{{ $sidebarUser?->avatar_url ?: asset('backend/dist/img/avatar.png') }}" alt="{{ $sidebarUser->name ?? 'Admin' }}">
            </a>
            <div class="info">
                <a href="{{ route('profile.edit') }}" class="user-name" title="{{ $sidebarUser->name ?? 'Admin' }}">{{ $sidebarUser->name ?? 'Admin' }}</a>
                <span class="user-role">{{ $sidebarRole ?? 'Administrator' }}</span>
            </div>
            <div class="user-actions">
                <form action="{{ route('logout') }}" method="POST" class="m-0" data-logout-form>
                    @csrf
                    <button type="submit" class="user-action is-danger" title="ចាកចេញ" aria-label="ចាកចេញ">
                        <i class="fas fa-sign-out-alt"></i>
                    </button>
                </form>
            </div>
        </div>

        @php
            // Load the user's permissions once, then decide every link from that list.
            $userPerms = $sidebarUser ? $sidebarUser->permissions() : [];
            request()->attributes->set('user_permission_set', $userPerms);
            $can = fn (string ...$perms) => (bool) array_intersect($perms, $userPerms);

            $item = fn (string $route, string $icon, string $label, string $active, array $perms = []) =>
                compact('route', 'icon', 'label', 'active', 'perms');

            $sections = [
                ['title' => null, 'items' => [
                    $item('dashboard', 'fa-tachometer-alt', 'ផ្ទាំងគ្រប់គ្រង', 'dashboard', ['dashboard.view']),
                ]],
                ['title' => 'ប្រព័ន្ធ LMS', 'group' => ['icon' => 'fa-laptop-house', 'label' => 'ការសិក្សាអនឡាញ'], 'items' => [
                    $item('lessons.index', 'fa-book-open', 'មេរៀន', 'lessons.*', ['contents.view']),
                    $item('exams.index', 'fa-question-circle', 'តេស្ត និងប្រឡង', 'exams.*', ['quizzes.view']),
                    $item('assignments.index', 'fa-tasks', 'កិច្ចការ', 'assignments.*', ['assignments.view']),
                    $item('progress.index', 'fa-chart-line', 'វឌ្ឍនភាពសិក្សា', 'progress.*', ['progress.view']),
                    $item('discussions.index', 'fa-comments', 'វេទិកាពិភាក្សា', 'discussions.*', ['discussions.view']),
                    $item('calendar.index', 'fa-calendar-week', 'ប្រតិទិនសិក្សា', 'calendar.*', ['calendar.view']),
                ]],
                ['title' => 'រចនាសម្ព័ន្ធសិក្សា', 'items' => [
                    $item('academic-years.index', 'fa-calendar-alt', 'ឆ្នាំសិក្សា', 'academic-years.*', ['academics.view']),
                    $item('semesters.index', 'fa-columns', 'ឆមាស', 'semesters.*', ['academics.view']),
                    $item('faculties.index', 'fa-university', 'មហាវិទ្យាល័យ', 'faculties.*', ['academics.view']),
                    $item('departments.index', 'fa-building', 'ដេប៉ាតឺម៉ង់', 'departments.*', ['academics.view']),
                    $item('course-categories.index', 'fa-tags', 'ប្រភេទវគ្គសិក្សា', 'course-categories.*', ['categories.view']),
                    $item('courses.index', 'fa-layer-group', 'វគ្គសិក្សា', 'courses.*', ['courses.view']),
                ]],
                ['title' => 'គ្រប់គ្រងគ្រូបង្រៀន', 'items' => [
                    $item('teachers.index', 'fa-chalkboard-teacher', 'គ្រូបង្រៀន', 'teachers.*', ['instructors.view']),
                ]],
                ['title' => 'គ្រប់គ្រងនិស្សិត', 'items' => [
                    $item('students.index', 'fa-user-graduate', 'និស្សិត', 'students.*', ['students.view']),
                    $item('promotions.index', 'fa-level-up-alt', 'ដំឡើងឆ្នាំសិក្សា', 'promotions.*', ['students.promote']),
                    $item('enrollments.index', 'fa-user-plus', 'ការចុះឈ្មោះ', 'enrollments.*', ['enrollments.view']),
                    $item('scores.index', 'fa-graduation-cap', 'ពិន្ទុ', 'scores.*', ['grades.view']),
                    $item('attendances.index', 'fa-clipboard-check', 'វត្តមាន', 'attendances.*', ['attendance.view']),
                    $item('certificates.index', 'fa-award', 'វិញ្ញាបនបត្រ', 'certificates.*', ['certificates.create']),
                    $item('reports.index', 'fa-chart-pie', 'របាយការណ៍', 'reports.*', ['reports.view']),
                ]],
                ['title' => 'ប្រព័ន្ធ', 'items' => [
                    $item('users.index', 'fa-users-cog', 'អ្នកប្រើប្រាស់', 'users.*', ['users.view']),
                    $item('notifications.index', 'fa-bell', 'ការជូនដំណឹង', 'notifications.*'),
                    $item('admin.roles.index', 'fa-user-shield', 'តួនាទី', 'admin.roles.*', ['roles.view']),
                    $item('admin.permissions.index', 'fa-key', 'សិទ្ធិអនុញ្ញាត', 'admin.permissions.*', ['permissions.view']),
                    $item('settings.index', 'fa-cogs', 'ការកំណត់', 'settings.*', ['settings.view']),
                    $item('audit-logs.index', 'fa-history', 'កំណត់ហេតុសកម្មភាព', 'audit-logs.*', ['audit.view']),
                ]],
            ];

            // Keep only links the user may open; drop sections that end up empty.
            $sections = collect($sections)
                ->map(fn ($section) => $section + ['visible' => array_values(array_filter($section['items'], fn ($i) => ! $i['perms'] || $can(...$i['perms'])))])
                ->filter(fn ($section) => count($section['visible']) > 0);
        @endphp

        <nav class="mt-2" aria-label="Main menu">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                @foreach ($sections as $section)
                    @if ($section['title'])
                        <li class="nav-header">{{ $section['title'] }}</li>
                    @endif

                    @if (isset($section['group']))
                        @php $groupOpen = collect($section['visible'])->contains(fn ($i) => request()->routeIs($i['active'])); @endphp
                        <li class="nav-item has-treeview {{ $groupOpen ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $groupOpen ? 'active' : '' }}">
                                <i class="nav-icon fas {{ $section['group']['icon'] }}"></i>
                                <p>{{ $section['group']['label'] }} <i class="right fas fa-angle-left"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @foreach ($section['visible'] as $link)
                                    <li class="nav-item">
                                        <a href="{{ route($link['route']) }}" class="nav-link {{ request()->routeIs($link['active']) ? 'active' : '' }}">
                                            <i class="fas {{ $link['icon'] }} nav-icon"></i>
                                            <p>{{ $link['label'] }}</p>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @else
                        @foreach ($section['visible'] as $link)
                            <li class="nav-item">
                                <a href="{{ route($link['route']) }}" class="nav-link {{ request()->routeIs($link['active']) ? 'active' : '' }}">
                                    <i class="nav-icon fas {{ $link['icon'] }}"></i>
                                    <p>{{ $link['label'] }}</p>
                                </a>
                            </li>
                        @endforeach
                    @endif
                @endforeach
            </ul>
        </nav>
    </div>
</aside>