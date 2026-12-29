<div class="video-row border rounded p-3 mb-3">
    <div class="d-flex align-items-center mb-2">
        <b class="mr-auto">{{ __('វីដេអូទី') }} <span class="video-no"></span></b>
        <button type="button" class="btn btn-sm btn-light border video-up" aria-label="{{ __('រំកិលឡើង') }}" title="{{ __('រំកិលឡើង') }}"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>
        <button type="button" class="btn btn-sm btn-light border ml-1 video-down" aria-label="{{ __('រំកិលចុះ') }}" title="{{ __('រំកិលចុះ') }}"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>
        <button type="button" class="btn btn-sm btn-outline-danger ml-1 video-remove" aria-label="{{ __('ដកវីដេអូចេញ') }}" title="{{ __('ដកវីដេអូចេញ') }}"><i class="fas fa-trash" aria-hidden="true"></i></button>
    </div>
    <div class="row">
        <div class="col-lg-4 form-group mb-lg-0">
            <label for="video-title-{{ $i }}">{{ __('ចំណងជើងវីដេអូ') }}</label>
            <input type="text" id="video-title-{{ $i }}" name="videos[{{ $i }}][title]" class="form-control" maxlength="180" value="{{ $row['title'] ?? '' }}">
        </div>
        <div class="col-lg-6 form-group mb-lg-0">
            <label for="video-url-{{ $i }}">{{ __('តំណភ្ជាប់វីដេអូ') }}</label>
            <input type="url" id="video-url-{{ $i }}" name="videos[{{ $i }}][url]" class="form-control @error("videos.$i.url") is-invalid @enderror" maxlength="255" value="{{ $row['url'] ?? '' }}" placeholder="https://www.youtube.com/watch?v=...">
            @error("videos.$i.url")<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-lg-2 form-group mb-0">
            <label for="video-minutes-{{ $i }}">{{ __('នាទី') }}</label>
            <input type="number" id="video-minutes-{{ $i }}" name="videos[{{ $i }}][minutes]" class="form-control" min="1" max="600" value="{{ $row['minutes'] ?? '' }}">
        </div>
    </div>
</div>
