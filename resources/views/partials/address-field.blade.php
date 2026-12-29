{{--
    Address field with two modes:
      - ជ្រើសរើស (pick): Province → District → Commune → Village dropdowns (official NCDD
        gazetteer, public/data/cambodia) + optional house / street, joined into one Khmer line;
      - វាយបញ្ចូល (type): one free-text box.
    Both write the same <textarea name="{{ $name }}">, so nothing changes on the server.

    @include('partials.address-field', ['name' => 'address', 'value' => $value])
--}}
@php
    $name = $name ?? 'address';
    $value = (string) ($value ?? '');
    $fieldId = $id ?? $name;
@endphp

<div class="addr-field" data-address-field data-source="{{ asset('data/cambodia') }}">
    <div class="addr-head">
        <label for="{{ $fieldId }}" class="addr-label mb-0">{{ __('អាសយដ្ឋាន') }} <small class="sub-en">Address</small></label>
        <div class="addr-modes" role="tablist" aria-label="{{ __('របៀបបញ្ចូលអាសយដ្ឋាន') }}">
            <button type="button" class="addr-mode is-active" data-mode="pick" role="tab" aria-selected="true">
                <i class="fas fa-list-ul" aria-hidden="true"></i> {{ __('ជ្រើសរើស') }}
            </button>
            <button type="button" class="addr-mode" data-mode="type" role="tab" aria-selected="false">
                <i class="fas fa-keyboard" aria-hidden="true"></i> {{ __('វាយបញ្ចូល') }}
            </button>
        </div>
    </div>

    {{-- Pick mode --}}
    <div class="addr-pick" data-panel="pick">
        <div class="addr-loading" data-loading>
            <i class="fas fa-spinner fa-spin" aria-hidden="true"></i> {{ __('កំពុងផ្ទុកបញ្ជីខេត្ត ស្រុក ឃុំ ភូមិ...') }}
        </div>
        <div class="addr-error d-none" data-load-error role="alert">
            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
            {{ __('មិនអាចផ្ទុកបញ្ជីអាសយដ្ឋានបានទេ។ សូមប្រើ «វាយបញ្ចូល» ជំនួស។') }}
        </div>

        <div class="row d-none" data-grid>
            <div class="col-md-6 form-group">
                <label for="{{ $fieldId }}_province" class="addr-sub">
                    <span data-word="province">{{ __('ខេត្ត / រាជធានី') }}</span> <small class="sub-en">Province</small>
                </label>
                <select id="{{ $fieldId }}_province" class="form-control" data-level="province">
                    <option value="">-- {{ __('ជ្រើសរើសខេត្ត') }} --</option>
                </select>
            </div>

            <div class="col-md-6 form-group">
                <div class="addr-sub-row">
                    <label for="{{ $fieldId }}_district" class="addr-sub mb-0">
                        <span data-word="district">{{ __('ស្រុក / ក្រុង') }}</span> <small class="sub-en">District</small>
                    </label>
                    {{-- The gazetteer has no ស្រុក / ក្រុង flag, so the user picks it (Phnom Penh is always ខណ្ឌ). --}}
                    <div class="addr-kind" data-kind role="radiogroup" aria-label="{{ __('ប្រភេទ') }}">
                        <button type="button" class="is-active" data-kind-value="ស្រុក" role="radio" aria-checked="true">{{ __('ស្រុក') }}</button>
                        <button type="button" data-kind-value="ក្រុង" role="radio" aria-checked="false">{{ __('ក្រុង') }}</button>
                    </div>
                </div>
                <select id="{{ $fieldId }}_district" class="form-control" data-level="district" disabled>
                    <option value="">-- {{ __('ជ្រើសរើសខេត្តជាមុនសិន') }} --</option>
                </select>
            </div>

            <div class="col-md-6 form-group">
                <label for="{{ $fieldId }}_commune" class="addr-sub">
                    <span data-word="commune">{{ __('ឃុំ / សង្កាត់') }}</span> <small class="sub-en">Commune</small>
                </label>
                <select id="{{ $fieldId }}_commune" class="form-control" data-level="commune" disabled>
                    <option value="">-- {{ __('ជ្រើសរើសស្រុកជាមុនសិន') }} --</option>
                </select>
            </div>

            <div class="col-md-6 form-group">
                <label for="{{ $fieldId }}_village" class="addr-sub">{{ __('ភូមិ') }} <small class="sub-en">Village</small></label>
                <select id="{{ $fieldId }}_village" class="form-control" data-level="village" disabled>
                    <option value="">-- {{ __('ជ្រើសរើសឃុំជាមុនសិន') }} --</option>
                </select>
            </div>

            <div class="col-12 form-group mb-2">
                <label for="{{ $fieldId }}_house" class="addr-sub">{{ __('ផ្ទះលេខ / ផ្លូវ') }} <small class="sub-en">House / Street · optional</small></label>
                <input type="text" id="{{ $fieldId }}_house" class="form-control" data-level="house" maxlength="120" placeholder="{{ __('ឧ. ផ្ទះលេខ 12 ផ្លូវ 205') }}">
            </div>
        </div>

        <div class="addr-result d-none" data-result-box>
            <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
            <span data-result>{{ __('ជ្រើសរើសខេត្ត ស្រុក ឃុំ ភូមិ — អាសយដ្ឋានពេញនឹងបង្ហាញនៅទីនេះ។') }}</span>
        </div>
    </div>

    {{-- Type mode (this textarea is what gets submitted in both modes) --}}
    <div class="addr-type d-none" data-panel="type">
        <textarea id="{{ $fieldId }}" name="{{ $name }}" rows="2" maxlength="500" data-address-value
                  class="form-control @error($name) is-invalid @enderror"
                  placeholder="{{ __('ឧ. ភូមិត្រពាំងរំចេក ឃុំអង្គតាសោម ស្រុកត្រាំកក់ ខេត្តតាកែវ') }}">{{ $value }}</textarea>
    </div>

    @error($name)<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
</div>

@once
@push('styles')
<style>
    .addr-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .6rem; }
    .addr-field .addr-label { display: flex; align-items: center; gap: 5px; color: #1e293b; font-size: .88rem; font-weight: 600; }
    .addr-field .addr-label small, .addr-field .addr-sub small { color: #94a3b8; font-weight: 500; }
    .addr-field .addr-sub { display: flex; align-items: center; gap: 5px; margin-bottom: .35rem; color: #475569; font-size: .82rem; font-weight: 600; }
    .addr-sub-row { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .35rem; }

    .addr-modes, .addr-kind { display: inline-flex; padding: 3px; background: #f1f4f9; border-radius: 999px; }

    .addr-mode, .addr-kind button {
        padding: .3rem .85rem;
        color: #64748b;
        background: transparent;
        border: 0;
        border-radius: 999px;
        font-size: .8rem;
        font-weight: 600;
        line-height: 1.5;
        cursor: pointer;
        transition: background .15s ease, color .15s ease, box-shadow .15s ease;
    }

    .addr-kind button { padding: .1rem .65rem; font-size: .76rem; }
    .addr-mode:hover, .addr-kind button:hover { color: #0568a0; }
    .addr-mode.is-active, .addr-kind button.is-active { color: #0568a0; background: #fff; box-shadow: 0 1px 3px rgba(16, 24, 40, .12); }
    .addr-mode:focus-visible, .addr-kind button:focus-visible { outline: 0; box-shadow: 0 0 0 .2rem rgba(5, 104, 160, .25); }

    .addr-pick { padding: 1rem 1rem .75rem; background: #fbfcfe; border: 1px solid #eef1f6; border-radius: .6rem; }
    .addr-pick .form-group { margin-bottom: .85rem; }
    .addr-pick select.form-control:disabled { color: #94a3b8; background-color: #f5f7fb; cursor: not-allowed; }
    .addr-loading, .addr-error { padding: .5rem 0 .75rem; color: #64748b; font-size: .85rem; }
    .addr-error { color: #b3261e; }

    .addr-result {
        display: flex;
        gap: .55rem;
        padding: .65rem .8rem;
        color: #64748b;
        background: #fff;
        border: 1px dashed #a9d6ef;
        border-radius: 4px;
        font-size: .85rem;
        line-height: 1.7;
    }

    .addr-result i { margin-top: .3rem; color: #0568a0; }
    .addr-result.is-filled { color: #1e293b; font-weight: 600; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    /* The gazetteer is shared by every address field on the page and loaded once. */
    var cache = { admin: null, villages: {} };

    function getJson(url) {
        return fetch(url, { credentials: 'same-origin' }).then(function (r) {
            if (!r.ok) { throw new Error(r.status); }
            return r.json();
        });
    }

    function loadAdmin(base) {
        if (!cache.admin) { cache.admin = getJson(base + '/admin.json'); }
        return cache.admin;
    }

    function loadVillages(base, provinceCode) {
        var key = String(provinceCode).padStart(2, '0');
        if (!cache.villages[key]) { cache.villages[key] = getJson(base + '/villages/' + key + '.json'); }
        return cache.villages[key];
    }

    function fill(select, rows, placeholder) {
        select.innerHTML = '';
        select.appendChild(new Option(placeholder, ''));
        (rows || []).forEach(function (r) {
            // r = [code, Khmer, English]; Option() sets text safely (no HTML).
            var opt = new Option(r[1] + ' (' + r[2] + ')', String(r[0]));
            opt.dataset.kh = r[1];
            select.appendChild(opt);
        });
        select.disabled = !rows || rows.length === 0;
    }

    function khOf(select) {
        var opt = select.selectedOptions[0];
        return opt && opt.value ? opt.dataset.kh : '';
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-address-field]').forEach(function (root) {
            var base = root.dataset.source;
            var value = root.querySelector('[data-address-value]');
            var el = {};
            root.querySelectorAll('[data-level]').forEach(function (n) { el[n.dataset.level] = n; });
            var resultBox = root.querySelector('[data-result-box]');
            var result = root.querySelector('[data-result]');
            var emptyText = result.textContent;
            var kindBox = root.querySelector('[data-kind]');
            var admin = null;
            var districtKind = 'ស្រុក';
            // The saved address always stays in Khmer; only the labels on screen follow the language.
            var labels = @js(collect(['រាជធានី', 'ខេត្ត', 'ខណ្ឌ', 'ស្រុក', 'ក្រុង', 'សង្កាត់', 'ឃុំ'])->mapWithKeys(fn ($word) => [$word => __($word)]));
            var label = function (word) { return labels[word] || word; };

            var isCapital = function () { return el.province.value === '12'; }; // Phnom Penh

            function words() {
                if (isCapital()) { return { province: 'រាជធានី', district: 'ខណ្ឌ', commune: 'សង្កាត់' }; }
                return { province: 'ខេត្ត', district: districtKind, commune: districtKind === 'ក្រុង' ? 'សង្កាត់' : 'ឃុំ' };
            }

            function setKind(kind) {
                districtKind = kind;
                kindBox.querySelectorAll('button').forEach(function (b) {
                    var on = b.dataset.kindValue === kind;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-checked', on ? 'true' : 'false');
                });
            }

            function compose() {
                var w = words();
                return [
                    el.house.value.trim(),
                    khOf(el.village) ? 'ភូមិ' + khOf(el.village) : '',
                    khOf(el.commune) ? w.commune + khOf(el.commune) : '',
                    khOf(el.district) ? w.district + khOf(el.district) : '',
                    khOf(el.province) ? w.province + khOf(el.province) : ''
                ].filter(Boolean).join(' ');
            }

            function refresh() {
                var w = words();
                kindBox.classList.toggle('d-none', isCapital());
                root.querySelector('[data-word="district"]').textContent = label(w.district);
                root.querySelector('[data-word="commune"]').textContent = label(w.commune);
                var line = compose();
                if (root.dataset.mode === 'pick') { value.value = line; }
                result.textContent = line || emptyText;
                resultBox.classList.toggle('is-filled', !!line);
            }

            /* ---- cascade ---- */
            function onProvince() {
                fill(el.district, admin.d[el.province.value], el.province.value ? '-- ' + @js(__('ជ្រើសរើស')) + ' ' + label(isCapital() ? 'ខណ្ឌ' : 'ស្រុក') + ' --' : @js(__('-- ជ្រើសរើសខេត្តជាមុនសិន --')));
                if (!el.province.value) { el.district.disabled = true; }
                fill(el.commune, null, @js(__('-- ជ្រើសរើសស្រុកជាមុនសិន --')));
                fill(el.village, null, @js(__('-- ជ្រើសរើសឃុំជាមុនសិន --')));
                if (el.province.value) { loadVillages(base, el.province.value).catch(function () {}); } // warm up
                refresh();
            }

            function onDistrict() {
                fill(el.commune, admin.c[el.district.value], '-- ' + @js(__('ជ្រើសរើស')) + ' ' + label(words().commune) + ' --');
                if (!el.district.value) { fill(el.commune, null, @js(__('-- ជ្រើសរើសស្រុកជាមុនសិន --'))); }
                fill(el.village, null, @js(__('-- ជ្រើសរើសឃុំជាមុនសិន --')));
                refresh();
            }

            function onCommune() {
                var code = el.commune.value;
                if (!code) { fill(el.village, null, @js(__('-- ជ្រើសរើសឃុំជាមុនសិន --'))); refresh(); return Promise.resolve(); }
                fill(el.village, null, @js(__('កំពុងផ្ទុក...')));
                return loadVillages(base, el.province.value).then(function (byCommune) {
                    if (el.commune.value !== code) { return; } // user moved on
                    fill(el.village, byCommune[code], @js(__('-- ជ្រើសរើសភូមិ --')));
                    refresh();
                }).catch(function () {
                    fill(el.village, null, @js(__('មិនអាចផ្ទុកភូមិបានទេ')));
                });
            }

            el.province.addEventListener('change', onProvince);
            el.district.addEventListener('change', onDistrict);
            el.commune.addEventListener('change', onCommune);
            el.village.addEventListener('change', refresh);
            el.house.addEventListener('input', refresh);
            kindBox.querySelectorAll('button').forEach(function (b) {
                b.addEventListener('click', function () { setKind(b.dataset.kindValue); onDistrict(); });
            });

            /* ---- read a saved address back into the dropdowns (our own format only) ---- */
            function cut(text, prefixes, rows) {
                // Longest name first so "ទួលសាំង ក" wins over "ក".
                var best = null;
                (rows || []).forEach(function (r) {
                    prefixes.forEach(function (p) {
                        var tail = p + r[1];
                        if (text.endsWith(tail) && (!best || tail.length > best.tail.length)) {
                            best = { row: r, prefix: p, tail: tail };
                        }
                    });
                });
                if (!best) { return null; }
                best.rest = text.slice(0, text.length - best.tail.length).trim();
                return best;
            }

            function select(selectEl, code) { selectEl.value = String(code); }

            function parse(text) {
                text = text.trim();
                if (!text) { return Promise.resolve(true); }
                var p = cut(text, ['ខេត្ត', 'រាជធានី'], admin.p);
                if (!p) { return Promise.resolve(false); }
                select(el.province, p.row[0]); onProvince();
                var rest = p.rest;
                var d = cut(rest, isCapital() ? ['ខណ្ឌ'] : ['ស្រុក', 'ក្រុង'], admin.d[p.row[0]]);
                if (!d) { el.house.value = rest; refresh(); return Promise.resolve(compose() === text); }
                if (!isCapital()) { setKind(d.prefix); }
                select(el.district, d.row[0]); onDistrict();
                rest = d.rest;
                var c = cut(rest, [words().commune], admin.c[d.row[0]]);
                if (!c) { el.house.value = rest; refresh(); return Promise.resolve(compose() === text); }
                select(el.commune, c.row[0]);
                rest = c.rest;
                return onCommune().then(function () {
                    var villages = Array.prototype.map.call(el.village.options, function (o) { return o.value ? [o.value, o.dataset.kh] : null; }).filter(Boolean);
                    var v = cut(rest, ['ភូមិ'], villages);
                    if (v) { select(el.village, v.row[0]); rest = v.rest; }
                    el.house.value = rest;
                    refresh();
                    return compose() === text;
                });
            }

            function reset() {
                el.province.value = '';
                el.house.value = '';
                setKind('ស្រុក');
                onProvince();
            }

            /* ---- modes ---- */
            function setMode(mode) {
                root.dataset.mode = mode;
                root.querySelectorAll('.addr-mode').forEach(function (b) {
                    var on = b.dataset.mode === mode;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                root.querySelector('[data-panel="pick"]').classList.toggle('d-none', mode !== 'pick');
                root.querySelector('[data-panel="type"]').classList.toggle('d-none', mode !== 'type');
            }

            root.querySelectorAll('.addr-mode').forEach(function (button) {
                button.addEventListener('click', function () {
                    var mode = button.dataset.mode;
                    if (mode === root.dataset.mode) { return; }
                    if (mode === 'type') { setMode('type'); value.focus(); return; }
                    if (!admin) { return; }
                    var typed = value.value;
                    parse(typed).then(function (fits) {
                        if (!fits && typed.trim() && !confirm(@js(__('អាសយដ្ឋានដែលបានវាយ មិនត្រូវនឹងបញ្ជីទេ ហើយនឹងត្រូវជំនួស។ បន្តទេ?')))) { return; }
                        if (!fits) { reset(); }
                        setMode('pick');
                        refresh();
                    });
                });
            });

            /* ---- start ---- */
            setMode('pick');
            loadAdmin(base).then(function (data) {
                admin = data;
                fill(el.province, admin.p, @js(__('-- ជ្រើសរើសខេត្ត / រាជធានី --')));
                root.querySelector('[data-loading]').classList.add('d-none');
                root.querySelector('[data-grid]').classList.remove('d-none');
                resultBox.classList.remove('d-none');

                var saved = value.value;
                return parse(saved).then(function (fits) {
                    if (fits && !value.classList.contains('is-invalid')) {
                        setMode('pick');
                        refresh();
                    } else {
                        reset();
                        value.value = saved; // keep the typed address exactly as it was
                        setMode('type');
                    }
                });
            }).catch(function () {
                root.querySelector('[data-loading]').classList.add('d-none');
                root.querySelector('[data-load-error]').classList.remove('d-none');
                setMode('type');
            });
        });
    });
})();
</script>
@endpush
@endonce
