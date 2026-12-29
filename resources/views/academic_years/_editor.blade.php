@php
    $retryId = old('_year_editor');
    $retryYear = $retryId ? $academicYears->firstWhere('academic_year_id', $retryId) : null;
    $retry = $errors->any() && ($retryId === 'new' || $retryYear);
@endphp
@push('modals')
<div class="modal fade" id="yearEditor" tabindex="-1" aria-labelledby="yearEditorTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form class="modal-content" method="POST"
              data-store="{{ route('academic-years.store') }}"
              action="{{ $retryYear ? route('academic-years.update', $retryYear) : route('academic-years.store') }}">
            <input type="hidden" name="_year_editor" value="{{ $retryYear?->getKey() ?? 'new' }}">
            <input type="hidden" name="_method" value="PUT" @disabled(!$retryYear)>
            <div class="modal-header">
                <h2 class="modal-title" id="yearEditorTitle">
                    <span data-create>{{ __('បង្កើតឆ្នាំសិក្សា') }}</span>
                    <span data-edit hidden>{{ __('កែប្រែឆ្នាំសិក្សា') }}</span>
                </h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('បិទ') }}">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                @include('academic_years._form', ['academicYear' => $retryYear, 'inModal' => true])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-lms-soft" data-dismiss="modal">{{ __('បោះបង់') }}</button>
                <button type="submit" class="btn-lms"><span data-create><i class="fas fa-plus mr-1" aria-hidden="true"></i> {{ __('បង្កើត') }}</span><span data-edit hidden><i class="fas fa-save mr-1" aria-hidden="true"></i> {{ __('រក្សាទុក') }}</span></button>
            </div>
        </form>
    </div>
</div>
@endpush

@push('scripts')
<script>
$(function () {
    const modal = $('#yearEditor');
    const form = modal.find('form')[0];
    const fields = form.elements;
    let opener;

    modal.on('show.bs.modal', function () {
        const creating = fields._method.disabled;
        form.querySelectorAll('[data-create]').forEach(el => el.hidden = !creating);
        form.querySelectorAll('[data-edit]').forEach(el => el.hidden = creating);
    }).on('shown.bs.modal', function () {
        (form.querySelector('.is-invalid') || fields.year_name).focus();
    }).on('hidden.bs.modal', function () {
        if (opener) opener.focus();
    });

    $('.year-list').on('click', '[data-year-editor]', function (event) {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || !$.fn.modal) return;
        event.preventDefault();
        opener = this;
        const data = this.dataset;
        form.action = data.update || form.dataset.store;
        fields._method.disabled = !data.update;
        fields._year_editor.value = data.yearEditor || 'new';
        fields.year_name.value = data.name || '';
        fields.start_date.value = data.start || '';
        fields.end_date.value = data.end || '';
        form.querySelector('#is_active').checked = data.active === '1';
        modal.find('.is-invalid').removeClass('is-invalid');
        modal.find('.invalid-feedback').remove();
        modal.modal('show');
    });

    @if($retry)
        modal.modal('show');
    @endif
});
</script>
@endpush
