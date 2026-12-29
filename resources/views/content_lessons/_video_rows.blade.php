{{-- Repeatable video rows: videos[i][title|url|minutes]. Needs $rows (list of arrays). --}}
<div id="videoRows">
    @foreach ($rows as $row)
        @include('content_lessons._video_row', ['i' => $loop->index, 'row' => $row])
    @endforeach
</div>
<template id="videoRowTemplate">@include('content_lessons._video_row', ['i' => '__i__', 'row' => []])</template>
<button type="button" class="btn-lms-soft btn btn-light border" id="addVideoRow"><i class="fas fa-plus" aria-hidden="true"></i> {{ __('បន្ថែមវីដេអូ') }}</button>
<small class="form-text text-muted">{{ __('ប្រើតំណ YouTube ឬតំណឯកសារ .mp4 ដោយផ្ទាល់។') }}</small>

@push('scripts')
<script>
$(function () {
    const rows = document.getElementById('videoRows');
    let next = rows.children.length;
    const renumber = () => [...rows.children].forEach((row, i, all) => {
        row.querySelector('.video-no').textContent = i + 1;
        row.querySelector('.video-up').disabled = i === 0;
        row.querySelector('.video-down').disabled = i === all.length - 1;
        // The order on screen is the order that gets saved.
        row.querySelectorAll('[name]').forEach(el => { el.name = el.name.replace(/^videos\[\w+\]/, `videos[${i}]`); });
    });
    document.getElementById('addVideoRow').addEventListener('click', () => {
        rows.insertAdjacentHTML('beforeend', document.getElementById('videoRowTemplate').innerHTML.replaceAll('__i__', next++));
        renumber();
        rows.lastElementChild.querySelector('input').focus();
    });
    rows.addEventListener('click', event => {
        const button = event.target.closest('button'), row = event.target.closest('.video-row');
        if (!button || !row) return;
        if (button.classList.contains('video-remove')) row.remove();
        else if (button.classList.contains('video-up')) row.previousElementSibling?.before(row);
        else if (button.classList.contains('video-down')) row.nextElementSibling?.after(row);
        renumber();
    });
    renumber();
});
</script>
@endpush
