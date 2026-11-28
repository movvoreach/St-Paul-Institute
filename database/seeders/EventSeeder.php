<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\EventRsvp;
use App\Models\MediaAsset;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Upcoming + past school events with agendas, covers, RSVPs and photo galleries. Safe to re-run.
 */
class EventSeeder extends Seeder
{
    private function img(string $id, int $w = 1200): string
    {
        return "https://images.unsplash.com/photo-{$id}?w={$w}";
    }

    public function run(): void
    {
        $admin = User::where('email', 'admin@example.com')->first();
        // Times are written in the school's local time zone, then stored as UTC.
        $tz = config('app.school_timezone', 'Asia/Phnom_Penh');
        $at = fn (int $days, string $time) => now($tz)->startOfDay()->addDays($days)->setTimeFromTimeString($time)->utc();

        $events = [
            // code, title, kh, category, startDays, start, end, location, speaker, desc, cover, capacity, base, featured, agenda
            ['EVT-101', 'Flutter & Mobile AI Innovation Workshop', 'សិក្ខាសាលាអភិវឌ្ឍកម្មវិធីទូរស័ព្ទ Flutter & AI', 'Workshop', 3, '08:30', '11:30',
                'Lab 3, IT Building & Online Stream', 'Prof. Vicheka Chan',
                'Hands-on workshop on building cross-platform Flutter apps with Material 3, animations and AI features. Bring your laptop with Flutter installed.',
                '1531482615713-2afd69097998', 60, 38, true,
                [['08:30', 'Welcome & setup check'], ['09:00', 'Material 3 layouts & theming'], ['10:00', 'Coffee break'], ['10:15', 'Calling an AI API from Flutter'], ['11:15', 'Show & tell']]],
            ['EVT-102', 'Web Capstone Project Submission', 'ដាក់គម្រោងបញ្ចប់ការសិក្សា Web Development', 'Deadline', 1, '23:00', '23:59',
                'E-Learning Portal / GitHub', 'Dr. Sovann Sok',
                'Final submission for Full-Stack Vue 3 & Laravel projects. Submit repository link, SQL dump and slides.',
                '1517245386807-bb43f82c33c4', null, 88, true, []],
            ['EVT-103', 'Semester 1 Final Examinations', 'សម័យប្រឡងបញ្ចប់ឆមាសទី ១', 'Exam', 18, '08:00', '17:00',
                'Examination Hall A & B', 'Academic Affairs Committee',
                'Official exam period for all Computer Science and IT modules. Bring your student ID card. Phones must be switched off.',
                '1434030216411-0b793f4b4173', 400, 320, false,
                [['07:30', 'Doors open & ID check'], ['08:00', 'Morning paper'], ['12:00', 'Lunch break'], ['13:30', 'Afternoon paper']]],
            ['EVT-104', 'Cloud DevOps & Docker Bootcamp', 'វគ្គបណ្តុះបណ្តាល Cloud DevOps និង Docker', 'Workshop', 9, '13:30', '16:30',
                'Auditorium Hall 2', 'Dara Chrun (DevOps Lead)',
                'Production deployment with Docker, GitHub Actions CI/CD pipelines and container orchestration.',
                '1504384308090-c894fdcc538d', 120, 95, false,
                [['13:30', 'Containers 101'], ['14:30', 'Build a CI pipeline'], ['15:30', 'Deploy to the cloud']]],
            ['EVT-105', 'SPI Tech Career Fair 2026', 'ពិព័រណ៍ការងារ និងកម្មសិក្សា SPI 2026', 'Campus', 25, '09:00', '16:00',
                'Grand Convention Center', 'Industry Partners',
                'Meet tech companies, banks and software agencies hiring graduates and interns. Bring printed CVs.',
                '1540575467063-178a50c2df87', 600, 450, true,
                [['09:00', 'Opening ceremony'], ['09:30', 'Company booths open'], ['13:00', 'CV clinic'], ['15:00', 'Panel: careers in tech']]],
            ['EVT-106', 'AI Hackathon: 48-Hour Coding Sprint', 'ការប្រកួត AI Hackathon រយៈពេល ៤៨ ម៉ោង', 'Workshop', 33, '08:00', '18:00',
                'Innovation Lab 1 & 2', 'SPI AI Lab',
                'Build and pitch AI-powered apps in teams of 3–5. Prizes for the top three teams.',
                '1515187029135-18ee286d815b', 150, 120, true,
                [['08:00', 'Team formation'], ['09:00', 'Hacking starts'], ['Day 2 16:00', 'Final pitches'], ['Day 2 17:30', 'Awards']]],
            ['EVT-107', 'Inter-Faculty Football Tournament', 'ការប្រកួតបាល់ទាត់អន្តរមហាវិទ្យាល័យ', 'Sports', 12, '15:00', '18:00',
                'SPI Sports Field', 'Student Council',
                'Cheer for your faculty! Group matches in the afternoon, final at 17:00. Free drinks for supporters.',
                '1461896836934-ffe607ba8211', null, 210, false, []],
            ['EVT-108', 'Khmer New Year Cultural Festival', 'មហោស្រពវប្បធម៌ចូលឆ្នាំខ្មែរ', 'Culture', 40, '08:00', '17:00',
                'Main Courtyard', 'Student Affairs Office',
                'Traditional games, Apsara dance performances, food stalls and a costume contest for students and families.',
                '1528605248644-14dd04022da1', null, 300, false,
                [['08:00', 'Blessing ceremony'], ['09:30', 'Traditional games'], ['12:00', 'Food fair'], ['14:00', 'Apsara dance']]],
            ['EVT-109', 'Library Research Skills Clinic', 'វគ្គជំនាញស្រាវជ្រាវក្នុងបណ្ណាល័យ', 'Workshop', 6, '10:00', '11:30',
                'Central Library, Room 2', 'Library Services',
                'Find academic papers, cite correctly and avoid plagiarism in your thesis.',
                '1509062522246-3755977927d7', 40, 12, false, []],
            // ---- past events (with photo galleries)
            ['EVT-090', 'Student Orientation Day 2026', 'ទិវាណែនាំនិស្សិតថ្មី ២០២៦', 'Campus', -45, '08:00', '12:00',
                'Main Auditorium', 'Student Affairs Office',
                'Welcome day for new students: campus tour, club fair and meeting faculty advisors.',
                '1522202176988-66273c2fd55f', null, 380, false, []],
            ['EVT-091', 'Robotics Club Arduino Workshop', 'សិក្ខាសាលា Arduino ក្លឹបរ៉ូបូត', 'Workshop', -20, '13:00', '16:00',
                'Engineering Lab', 'SPI Robotics Club',
                'Students built line-following robots with sensors and motor drivers.',
                '1581092160562-40aa08e78837', 40, 36, false, []],
            ['EVT-092', 'Graduation Ceremony — Class of 2026', 'ពិធីប្រគល់សញ្ញាបត្រ ជំនាន់ ២០២៦', 'Campus', -60, '08:00', '12:00',
                'Grand Convention Center', 'Rector\'s Office',
                'Honors convocation for the Class of 2026 with families and guests.',
                '1627556704302-624286467c65', null, 900, true, []],
        ];

        foreach ($events as [$code, $title, $kh, $cat, $days, $start, $end, $loc, $speaker, $desc, $cover, $cap, $base, $featured, $agenda]) {
            Event::updateOrCreate(['event_code' => $code], [
                'title' => $title, 'title_kh' => $kh, 'category' => $cat,
                'starts_at' => $at($days, $start), 'ends_at' => $at($days + ($code === 'EVT-106' ? 1 : 0), $end),
                'location' => $loc, 'speaker' => $speaker, 'description' => $desc,
                'cover_url' => $this->img($cover), 'capacity' => $cap, 'base_attendees' => $base,
                'is_featured' => $featured, 'created_by' => $admin?->id,
                'agenda' => array_map(fn ($a) => ['time' => $a[0], 'title' => $a[1]], $agenda),
            ]);
        }

        // Galleries for past events: link existing media + add extra photos.
        $gallery = [
            'EVT-090' => ['Student Orientation Day 2026', [
                ['Club fair at the courtyard', '1523240795612-9a054b0db644'],
                ['Meeting faculty advisors', '1524178232363-1fb2b075b655'],
                ['Campus tour group photo', '1427504494785-3a9ca7044f45'],
            ]],
            'EVT-091' => ['Robotics Club Arduino Workshop', [
                ['Soldering the motor drivers', '1559223607-a43c990c692c'],
                ['Testing line sensors', '1546519638-68e109498ffc'],
            ]],
            'EVT-092' => ['Class of 2026 Graduation Portraits', [
                ['Annual Graduation Ceremony & Honors Convocation', null],
                ['Families celebrating outside the hall', '1591115765373-5207764f72e7'],
                ['Caps in the air!', '1511578314322-379afb476865'],
            ]],
        ];

        foreach ($gallery as $code => [$existingTitle, $photos]) {
            $event = Event::where('event_code', $code)->first();
            MediaAsset::where('title', $existingTitle)->update(['event_id' => $event->id]);
            foreach ($photos as [$title, $img]) {
                if ($img === null) {
                    MediaAsset::where('title', $title)->update(['event_id' => $event->id]);
                    continue;
                }
                MediaAsset::updateOrCreate(['title' => $title], [
                    'type' => 'photo', 'event_id' => $event->id, 'category' => $code === 'EVT-091' ? 'workshop' : ($code === 'EVT-092' ? 'graduation' : 'campus_life'),
                    'file_url' => $this->img($img, 1600), 'thumbnail_url' => $this->img($img, 600),
                    'description' => $event->title.' — '.$event->starts_at->format('j M Y'),
                    'author_name' => 'Media & PR Department', 'views_count' => rand(200, 1500), 'likes_count' => rand(40, 400),
                ]);
            }
        }
        // The hackathon photo belongs to the upcoming hackathon's previous edition: keep it in the general gallery.

        // A few RSVPs from the demo student and classmates.
        $students = User::whereHas('roles', fn ($q) => $q->where('slug', 'student'))->limit(6)->get();
        foreach (['EVT-101', 'EVT-105', 'EVT-107'] as $i => $code) {
            $event = Event::where('event_code', $code)->first();
            foreach ($students->take(3 + $i) as $s) {
                if ($s->email === 'student@example.com' && $code === 'EVT-107') {
                    continue; // leave one event for the demo student to RSVP to
                }
                EventRsvp::firstOrCreate(['event_id' => $event->id, 'user_id' => $s->id]);
            }
        }
    }
}
