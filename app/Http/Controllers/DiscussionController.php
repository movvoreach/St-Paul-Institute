<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AdminCoursePicker;
use App\Models\DiscussionComment;
use App\Models\DiscussionPost;
use Illuminate\Http\Request;

/** Web admin: course discussion forum — read, reply, pin, hide/show, delete. */
class DiscussionController extends Controller
{
    use AdminCoursePicker;

    public function index(Request $request)
    {
        $request->validate(['course_id' => ['nullable', 'integer'], 'q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:published,hidden']]);
        $courses = $this->pickerCourses($request);
        $courseId = $request->integer('course_id') ?: null;
        abort_if($courseId && ! $courses->contains('course_id', $courseId), 403);

        $posts = DiscussionPost::with(['course:course_id,course_code,course_name', 'lesson:content_lesson_id,title', 'author'])
            ->withCount('comments')
            ->whereIn('course_id', $courseId ? [$courseId] : $courses->pluck('course_id'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', '%'.$request->input('q').'%')->orWhere('body', 'like', '%'.$request->input('q').'%')))
            ->orderByDesc('is_pinned')->latest()
            ->paginate(15)->withQueryString();

        $base = DiscussionPost::whereIn('course_id', $courses->pluck('course_id'));

        return view('discussions.index', [
            'courses' => $courses, 'courseId' => $courseId, 'posts' => $posts,
            'filters' => $request->only('q', 'status'),
            'personName' => fn ($u) => $this->personName($u),
            'stats' => [
                'posts' => (clone $base)->count(),
                'comments' => DiscussionComment::whereIn('discussion_post_id', (clone $base)->select('discussion_post_id'))->count(),
                'unanswered' => (clone $base)->doesntHave('comments')->count(),
                'pinned' => (clone $base)->where('is_pinned', true)->count(),
            ],
        ]);
    }

    public function show(Request $request, DiscussionPost $discussion)
    {
        $this->authorizeCourse($request, $discussion);
        $discussion->load(['course', 'lesson', 'author', 'comments' => fn ($q) => $q->with('author')->oldest()]);

        return view('discussions.show', ['post' => $discussion, 'personName' => fn ($u) => $this->personName($u)]);
    }

    public function reply(Request $request, DiscussionPost $discussion)
    {
        $this->authorizeCourse($request, $discussion);
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:5000']]);
        $discussion->comments()->create($data + ['user_id' => $request->user()->id, 'status' => 'published']);

        return redirect()->route('discussions.show', $discussion)->with('success', 'បានឆ្លើយតប ✓');
    }

    public function update(Request $request, DiscussionPost $discussion)
    {
        $this->authorizeCourse($request, $discussion);
        $data = $request->validate(['action' => ['required', 'in:pin,unpin,hide,publish']]);
        match ($data['action']) {
            'pin' => $discussion->update(['is_pinned' => true]),
            'unpin' => $discussion->update(['is_pinned' => false]),
            'hide' => $discussion->update(['status' => 'hidden']),
            'publish' => $discussion->update(['status' => 'published']),
        };
        $msg = ['pin' => 'បានខ្ទាស់ប្រកាស 📌', 'unpin' => 'បានដកការខ្ទាស់', 'hide' => 'បានលាក់ប្រកាសពីនិស្សិត', 'publish' => 'បានបង្ហាញប្រកាសវិញ'][$data['action']];

        return back()->with('success', $msg);
    }

    public function destroy(Request $request, DiscussionPost $discussion)
    {
        $this->authorizeCourse($request, $discussion);
        $discussion->comments()->delete();
        $discussion->delete();

        return redirect()->route('discussions.index')->with('success', 'បានលុបប្រកាស។');
    }

    public function destroyComment(Request $request, DiscussionComment $comment)
    {
        $this->authorizeCourse($request, $comment->post);
        $comment->delete();

        return back()->with('success', 'បានលុបមតិ។');
    }

    private function authorizeCourse(Request $request, DiscussionPost $post): void
    {
        abort_unless($this->pickerCourses($request)->contains('course_id', $post->course_id), 403, 'This is not one of your classes.');
    }
}
