<aside class="main-sidebar sidebar-dark-primary sidebar-premium">


    <a href="{{ route('dashboard') }}" class="brand-link" title="{{ __('វិទ្យាស្ថាន សន្តប៉ូល') }}">
        <img src="{{ asset('backend/dist/img/spilogo.png') }}" alt="SPI Logo" class="brand-image">
        <span class="brand-text">{{ __('វិទ្យាស្ថាន សន្តប៉ូល') }}</span>
    </a>

    <div class="sidebar">
        <input id="menu-filter" type="search" placeholder="{{ __('ស្វែងរកម៉ឺនុយ...') }}" aria-label="{{ __('ស្វែងរកម៉ឺនុយ') }}" autocomplete="off">

        @php
            $sidebarUser = Auth::user();
            // Load the user's permissions once, then decide every link from that list.
            $userPerms = $sidebarUser ? $sidebarUser->permissions() : [];
            request()->attributes->set('user_permission_set', $userPerms);
            $can = fn (string ...$perms) => (bool) array_intersect($perms, $userPerms);

            $item = fn (string $route, string $icon, string $label, string $active, array $perms = []) =>
                compact('route', 'icon', 'label', 'active', 'perms');

            $sections = [
                ['title' => null, 'items' => [
                    $item('dashboard', 'fa-tachometer-alt', __('ផ្ទាំងគ្រប់គ្រង'), 'dashboard', ['dashboard.view']),
                ]],
                ['title' => __('ប្រព័ន្ធ LMS'), 'group' => ['icon' => 'fa-laptop-house', 'label' => __('ការសិក្សាអនឡាញ')], 'items' => [
                    $item('lessons.index', 'fa-book-open', __('មេរៀន'), 'lessons.*', ['contents.view']),
                    $item('exams.index', 'fa-question-circle', __('តេស្ត និងប្រឡង'), 'exams.*', ['quizzes.view']),
                    $item('assignments.index', 'fa-tasks', __('កិច្ចការ'), 'assignments.*', ['assignments.view']),
                    $item('progress.index', 'fa-chart-line', __('វឌ្ឍនភាពសិក្សា'), 'progress.*', ['progress.view']),
                    $item('discussions.index', 'fa-comments', __('វេទិកាពិភាក្សា'), 'discussions.*', ['discussions.view']),
                    $item('calendar.index', 'fa-calendar-week', __('ប្រតិទិនសិក្សា'), 'calendar.*', ['calendar.view']),
                ]],
                ['title' => __('រចនាសម្ព័ន្ធសិក្សា'), 'items' => [
                    $item('academic-years.index', 'fa-calendar-alt', __('ឆ្នាំសិក្សា'), 'academic-years.*', ['academics.view']),
                    $item('semesters.index', 'fa-columns', __('ឆមាស'), 'semesters.*', ['academics.view']),
                    $item('faculties.index', 'fa-university', __('មហាវិទ្យាល័យ'), 'faculties.*', ['academics.view']),
                    $item('departments.index', 'fa-building', __('ដេប៉ាតឺម៉ង់'), 'departments.*', ['academics.view']),
                    $item('course-categories.index', 'fa-tags', __('ប្រភេទវគ្គសិក្សា'), 'course-categories.*', ['categories.view']),
                    $item('courses.index', 'fa-layer-group', __('វគ្គសិក្សា'), 'courses.*', ['courses.view']),
                ]],
                ['title' => __('គ្រប់គ្រងគ្រូបង្រៀន'), 'items' => [
                    $item('teachers.index', 'fa-chalkboard-teacher', __('គ្រូបង្រៀន'), 'teachers.*', ['instructors.view']),
                ]],
                ['title' => __('គ្រប់គ្រងនិស្សិត'), 'items' => [
                    $item('students.index', 'fa-user-graduate', __('និស្សិត'), 'students.*', ['students.view']),
                    $item('enrollments.index', 'fa-user-plus', __('ការចុះឈ្មោះ'), 'enrollments.*', ['enrollments.view']),
                    $item('scores.index', 'fa-graduation-cap', __('ពិន្ទុ'), 'scores.*', ['grades.view']),
                    ...($sidebarUser->hasRole(['teacher','instructor']) ? [$item('collaboration', 'fa-laptop', __('ថ្នាក់អនឡាញ'), 'collaboration', [])] : []),
                    $item('certificates.index', 'fa-award', __('វិញ្ញាបនបត្រ'), 'certificates.*', ['certificates.create']),
                    $item('reports.index', 'fa-chart-pie', __('របាយការណ៍'), 'reports.*', ['reports.view']),
                ]],
                ['title' => __('ប្រព័ន្ធ'), 'items' => [
                    $item('users.index', 'fa-users-cog', __('អ្នកប្រើប្រាស់'), 'users.*', ['users.view']),
                    $item('admin.roles.index', 'fa-user-shield', __('តួនាទី'), 'admin.roles.*', ['roles.view']),
                    $item('admin.permissions.index', 'fa-key', __('សិទ្ធិអនុញ្ញាត'), 'admin.permissions.*', ['permissions.view']),
                    $item('settings.index', 'fa-cogs', __('ការកំណត់'), 'settings.*', ['settings.view']),
                    $item('audit-logs.index', 'fa-history', __('កំណត់ហេតុសកម្មភាព'), 'audit-logs.*', ['audit.view']),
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
                            <a href="#" aria-label="{{ $section['group']['label'] }}" class="nav-link {{ $groupOpen ? 'active' : '' }}">
                                <i class="nav-icon fas {{ $section['group']['icon'] }}"></i>
                                <p>{{ $section['group']['label'] }} <i class="right fas fa-angle-left"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @foreach ($section['visible'] as $link)
                                    <li class="nav-item">
                                        <a href="{{ route($link['route']) }}" aria-label="{{ $link['label'] }}" class="nav-link {{ request()->routeIs($link['active']) ? 'active' : '' }}">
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
                                <a href="{{ route($link['route']) }}" aria-label="{{ $link['label'] }}" class="nav-link {{ request()->routeIs($link['active']) ? 'active' : '' }}">
                                    <i class="nav-icon fas {{ $link['icon'] }}"></i>
                                    <p>{{ $link['label'] }}</p>
                                </a>
                            </li>
                        @endforeach
                    @endif
                @endforeach
            </ul>
            <p id="menu-empty" role="status" hidden>{{ __('រកមិនឃើញម៉ឺនុយ') }}</p>
        </nav>
    </div>
</aside>
@push('scripts')
<script>
(() => {
    const input = document.getElementById('menu-filter');
    const menu = input.closest('.sidebar').querySelector('.nav-sidebar');
    const normalize = text => text.trim().normalize().toLowerCase();
    input.addEventListener('input', () => {
        const query = normalize(input.value);
        let heading;
        let found = false;
        for (const row of menu.children) {
            if (row.classList.contains('nav-header')) {
                heading = row;
                heading.hidden = !!query;
                continue;
            }
            const matches = normalize(row.firstElementChild.textContent).includes(query)
                || (heading && normalize(heading.textContent).includes(query));
            const children = row.querySelectorAll('.nav-treeview .nav-item');
            let childMatch = false;
            for (const child of children) {
                child.hidden = !matches && !normalize(child.textContent).includes(query);
                if (!child.hidden) childMatch = true;
            }
            row.hidden = !matches && !childMatch;
            row.classList.toggle('filter-open', !!query && childMatch);
            if (!row.hidden) {
                found = true;
                if (heading) heading.hidden = false;
            }
        }
        document.getElementById('menu-empty').hidden = found;
    });
})();
</script>
@endpush
