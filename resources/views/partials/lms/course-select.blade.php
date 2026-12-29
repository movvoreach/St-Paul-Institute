{{-- Course filter (auto-submits). Needs $courses and $courseId; set $allowAll = false to hide "all courses". --}}
<div class="field grow">
    <label for="course_id">{{ __('វគ្គសិក្សា') }}</label>
    <select name="course_id" id="course_id" class="form-control select2bs4" onchange="this.form.submit()">
        @if ($allowAll ?? true)
            <option value="">{{ __('វគ្គសិក្សាទាំងអស់') }}</option>
        @endif
        @foreach ($courses as $c)
            <option value="{{ $c->course_id }}" @selected((int) $courseId === $c->course_id)>{{ $c->course_code }} — {{ $c->course_name }}</option>
        @endforeach
    </select>
</div>
