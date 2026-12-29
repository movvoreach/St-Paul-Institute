<?php

namespace App\Http\Controllers;

use App\Models\{Course, Enrollment, LessonProgress, Student, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CollaborationController extends Controller
{
    private function teaching(User $user)
    {
        abort_unless($user->hasRole(['instructor', 'teacher']), 403);
        return Course::whereHas('teachers', fn ($q) => $q->where('teachers.email', $user->email));
    }

    private function students(Course $course)
    {
        return Student::whereIn('student_id', Enrollment::where('course_id', $course->getKey())
            ->where('status', '!=', 'dropped')->select('student_id'));
    }

    private function contacts(Request $request, Course $course)
    {
        $me = $request->user();
        if ($me->isStaff()) {
            abort_unless($this->teaching($me)->whereKey($course->getKey())->exists(), 403);
            $emails = $this->students($course)->select('email');
        } else {
            abort_unless($this->students($course)->where('email', $me->email)->exists(), 403);
            $emails = $course->teachers()->pluck('teachers.email');
        }
        $users = User::whereIn('email', $emails)->where('id', '!=', $me->id);
        if (!$me->isStaff()) {
            $users->whereHas('roles', fn ($q) => $q->whereIn('slug', ['teacher','instructor']));
        }
        return $users->get()->filter(fn ($u) => $u->isActiveAccount() && !$u->archived_at)
            ->mapWithKeys(fn ($u) => [$u->id => $u->name]);
    }

    private function data(Request $request, Course $course)
    {
        $contacts = $this->contacts($request, $course);
        $peer = $request->integer('peer') ?: $contacts->keys()->first();
        abort_if($peer && !$contacts->has($peer), 403);
        $id = $course->getKey();
        $me = $request->user()->id;
        $messages = $peer ? DB::table('course_messages')->where('course_id', $id)
            ->where(fn ($q) => $q->where(['sender_id'=>$me,'recipient_id'=>$peer])
                ->orWhere(fn ($q) => $q->where(['sender_id'=>$peer,'recipient_id'=>$me])))
            ->latest('id')->limit(100)->get()->reverse()->values()->map(fn ($m) => [
                'id'=>$m->id,'mine'=>$m->sender_id == $me,'body'=>$m->body,
                'time'=>\Illuminate\Support\Carbon::parse($m->created_at)->toIso8601String(),
            ]) : collect();
        $meetings = DB::table('course_meetings')->where('course_id', $id)->where('ends_at','>',now())
            ->orderBy('starts_at')->get()->map(function ($m) {
                foreach (['starts_at','ends_at'] as $key) {
                    $m->$key = \Illuminate\Support\Carbon::parse($m->$key)->toIso8601String();
                }
                return $m;
            });
        return compact('contacts','peer','messages','meetings');
    }

    public function student(Request $request, Course $course)
    {
        abort_if($request->user()->isStaff(), 403);
        return response()->json($this->data($request, $course));
    }

    private function learner(Request $request, Course $course): array
    {
        $user = $request->user();
        abort_if($user->isStaff() || !$this->students($course)->where('email',$user->email)->exists(),403);
        return ['course_id'=>$course->getKey(),'user_id'=>$user->id];
    }

    public function review(Request $request, Course $course)
    {
        $key = $this->learner($request,$course);
        $values = $request->validate(['rating'=>'required|integer|between:1,5','body'=>'nullable|string|max:1000']);
        DB::table('course_reviews')->upsert([$key + ['body'=>$values['body'] ?? null,'rating'=>$values['rating'],
            'created_at'=>now(),'updated_at'=>now()]], ['course_id','user_id'], ['rating','body','updated_at']);
        return response()->json(['saved'=>true]);
    }

    public function announce(Request $request, Course $course)
    {
        $this->teaching($request->user())->whereKey($course->getKey())->firstOrFail();
        $values = $request->validate(['body'=>'required|string|max:2000']);
        DB::table('course_announcements')->insert($values + ['course_id'=>$course->getKey(),
            'user_id'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);
        return back();
    }

    public function study(Request $request, Course $course)
    {
        $key = $this->learner($request,$course);
        $visits = DB::table('lesson_visits')->where($key);
        return response()->json([
            'announcements'=>DB::table('course_announcements')->where('course_id',$course->getKey())->latest('id')->limit(10)->get(['id','body','created_at']),
            'review'=>DB::table('course_reviews')->where($key)->first(['rating','body']),
            'bookmarks'=>LessonProgress::where($key)->where('bookmarked',true)->pluck('content_lesson_id'),
            'days'=>(clone $visits)->distinct()->count('study_day'),
            'seconds'=>(clone $visits)->sum('seconds'),
            'history'=>$visits->latest('id')->paginate(15,['id','content_lesson_id','study_day','started_at','seconds'])
                ->through(function ($visit) {
                    $visit->time = \Illuminate\Support\Carbon::parse($visit->started_at)->tz('Asia/Phnom_Penh')->format('H:i');
                    return $visit;
                }),
        ]);
    }

    public function teacher(Request $request)
    {
        $courses = $this->teaching($request->user())->get();
        $course = $request->filled('course') ? $courses->find($request->integer('course')) : $courses->first();
        abort_if(!$course && $request->filled('course'), 403);
        if (!$course) return view('collaboration', compact('courses','course'));
        $data = $this->data($request, $course);
        $activity = LessonProgress::join('content_lessons as l','l.content_lesson_id','=','lesson_progress.content_lesson_id')
            ->where('lesson_progress.course_id',$course->getKey())->where('l.course_id',$course->getKey())
            ->whereIn('lesson_progress.user_id',$data['contacts']->keys())->whereNotNull('last_activity_at')
            ->orderByDesc('last_activity_at')->paginate(25,['user_id','l.title','study_seconds','last_activity_at','lesson_progress.status'])->withQueryString();
        $id = $course->getKey();
        $data['announcements'] = DB::table('course_announcements')->where('course_id',$id)->latest('id')->limit(10)->get();
        $data['reviews'] = DB::table('course_reviews')->where('course_id',$id)->latest('updated_at')->paginate(10,['*'],'reviews')->withQueryString();
        $data['daily'] = DB::table('lesson_visits')->where('course_id',$id)->whereIn('user_id',$data['contacts']->keys())
            ->selectRaw('study_day, user_id, count(*) as visits, count(distinct content_lesson_id) as lessons, sum(seconds) as seconds')
            ->groupBy('study_day','user_id')->orderByDesc('study_day')->orderBy('user_id')->paginate(20,['*'],'daily')->withQueryString();
        return view('collaboration', $data + compact('course','courses','activity'));
    }

    public function send(Request $request, Course $course)
    {
        $v = $request->validate(['peer'=>'required|integer|min:1','body'=>'required|string|max:2000']);
        abort_unless($this->contacts($request,$course)->has($v['peer']),403);
        DB::table('course_messages')->insert(['course_id'=>$course->getKey(),'sender_id'=>$request->user()->id,
            'recipient_id'=>$v['peer'],'body'=>$v['body'],'created_at'=>now()]);
        return $request->expectsJson() ? response()->json(['sent'=>true],201) : back();
    }

    public function schedule(Request $request, Course $course)
    {
        $this->teaching($request->user())->whereKey($course->getKey())->firstOrFail();
        $v = $request->validate(['title'=>'required|string|max:120','url'=>'required|url:https|max:2000',
            'start'=>'required|date_format:Y-m-d\TH:i','minutes'=>'required|integer|between:5,480']);
        $host = strtolower(parse_url($v['url'], PHP_URL_HOST) ?: '');
        if (!in_array($host, ['meet.google.com','teams.microsoft.com','teams.live.com','zoom.us'],true)
            && !str_ends_with($host,'.zoom.us')) {
            throw ValidationException::withMessages(['url'=>'Use an HTTPS meeting link from Meet, Zoom or Teams.']);
        }
        $start = \Illuminate\Support\Carbon::parse($v['start'],'Asia/Phnom_Penh')->setTimezone(config('app.timezone'));
        if ($start->isPast()) throw ValidationException::withMessages(['start'=>'Choose a future date and time.']);
        DB::table('course_meetings')->insert(['course_id'=>$course->getKey(),'host_id'=>$request->user()->id,
            'title'=>$v['title'],'url'=>$v['url'],'starts_at'=>$start,'ends_at'=>$start->copy()->addMinutes($v['minutes'])]);
        return back();
    }

    public function cancel(Request $request, Course $course, int $meeting)
    {
        $this->teaching($request->user())->whereKey($course->getKey())->firstOrFail();
        abort_unless(DB::table('course_meetings')->where(['course_id'=>$course->getKey(),'host_id'=>$request->user()->id,'id'=>$meeting])->delete(),404);
        return back();
    }
}
