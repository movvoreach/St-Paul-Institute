{{--
    Shared look + behaviour for the teacher and student forms (one card, numbered
    sections, gender buttons, switches, login-account box, unsaved-changes guard).
    The <form> needs data-person-form, its submit button data-person-submit.
--}}
@once
@push('styles')
<style>
    /* Same field look as every other form in the admin (layouts/master.blade.php). */
    .person-form {
        --field-h: 44px;
        --field-radius: 4px;
        --field-border: #ced4da;
        --field-focus: #a9d6ef;
        --field-ring: 0 0 0 .2rem rgba(5, 104, 160, .25);
        --field-ring-error: 0 0 0 .2rem rgba(220, 53, 69, .25);
    }

    /* One card: the four sections are stacked inside it, split by thin dividers. */
    .person-form {
        margin-bottom: 1.5rem;
        overflow: hidden;
        background: #fff;
        border: 1px solid #e3e8ef;
        border-radius: .75rem;
        box-shadow: 0 1px 2px rgba(16, 24, 40, .05), 0 1px 3px rgba(16, 24, 40, .06);
    }

    .tf-card + .tf-card { border-top: 1px solid #e3e8ef; }

    .tf-card-head { display: flex; align-items: flex-start; gap: .85rem; padding: 1.25rem 1.25rem 0; }
    .tf-card-head h3 { margin: 0; color: #1f2937; font-size: 1.02rem; font-weight: 600; }
    .tf-card-head h3 small { color: #94a3b8; font-size: .8rem; font-weight: 500; }
    .tf-card-head p { margin: .1rem 0 0; color: #64748b; font-size: .82rem; }

    .tf-step {
        display: inline-flex;
        flex: 0 0 30px;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        color: #0568a0;
        background: #eef7fc;
        border-radius: 50%;
        font-size: .85rem;
        font-weight: 700;
    }

    .tf-card-body { padding: 1.25rem; }

    .person-form label,
    .person-form .tf-label {
        display: flex;
        align-items: center;
        gap: 5px;
        margin-bottom: .45rem;
        color: #1e293b;
        font-size: .88rem;
        font-weight: 600;
    }

    .person-form label small,
    .person-form .tf-label small { color: #94a3b8; font-weight: 500; }
    .tf-req { color: #dc3545; }

    .person-form .form-control {
        min-height: var(--field-h);
        padding: .55rem .85rem;
        border: 1px solid var(--field-border);
        border-radius: var(--field-radius);
        color: #1e293b;
        font-size: .9rem;
        box-shadow: none;
        transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
    }

    .person-form textarea.form-control { min-height: 70px; resize: vertical; line-height: 1.6; }
    .person-form .form-control::placeholder { color: #94a3b8; }
    .person-form .form-control:not([readonly]):not(:focus):hover { border-color: var(--field-focus); }

    .person-form .form-control:not([readonly]):focus {
        border-color: var(--field-focus);
        box-shadow: var(--field-ring);
        outline: 0;
    }

    .person-form .form-control.is-invalid { border-color: #dc3545; background-image: none; }
    .person-form .form-control.is-invalid:focus { border-color: #dc3545; box-shadow: var(--field-ring-error); }
    .person-form .invalid-feedback { margin-top: .35rem; font-size: .8rem; font-weight: 600; }
    .person-form .form-text { margin-top: .35rem; color: #64748b; font-size: .78rem; }

    .person-form .input-group .form-control { border-radius: var(--field-radius) 0 0 var(--field-radius); }
    .person-form .input-group .btn { min-height: var(--field-h); color: #64748b; border-radius: 0; }
    .person-form .input-group-append .btn:last-child { border-radius: 0 var(--field-radius) var(--field-radius) 0; }

    /* Locked code */
    .tf-locked { position: relative; }
    .tf-locked .form-control, .tf-locked .form-control:focus {
        padding-right: 40px;
        color: #475569;
        background: #f5f7fb;
        border-color: var(--field-border);
        box-shadow: none;
        font-weight: 600;
        cursor: not-allowed;
    }
    .tf-locked i { position: absolute; top: 50%; right: 14px; color: #94a3b8; transform: translateY(-50%); }

    /* Input with leading icon */
    .tf-icon-input { position: relative; }
    .tf-icon-input > i { position: absolute; top: 50%; left: 13px; color: #94a3b8; transform: translateY(-50%); pointer-events: none; }
    .tf-icon-input .form-control { padding-left: 2.3rem; }
    .tf-icon-input:focus-within > i { color: #0568a0; }

    /* Gender: three option buttons (same height as the other fields) */
    .tf-gender {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .5rem;
    }

    .person-form .tf-gender-option {
        position: relative;
        display: block;
        margin: 0;
        font-weight: 400;
        cursor: pointer;
    }

    .tf-gender-input {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
        pointer-events: none;
    }

    .tf-gender-box {
        display: flex;
        align-items: center;
        gap: .55rem;
        width: 100%;
        height: var(--field-h);
        padding: 0 .7rem;
        color: #475569;
        background: #fff;
        border: 1px solid var(--field-border);
        border-radius: var(--field-radius);
        transition: border-color .15s ease, background .15s ease, box-shadow .15s ease;
    }

    .tf-gender-option:hover .tf-gender-box { border-color: var(--field-focus); background: #f8fbfd; }

    .tf-gender-icon {
        display: inline-flex;
        flex: 0 0 26px;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        border-radius: 50%;
        font-size: .8rem;
    }

    .tf-gender-male .tf-gender-icon   { color: #0568a0; background: #e6f1f8; }
    .tf-gender-female .tf-gender-icon { color: #c2417a; background: #fdebf3; }
    .tf-gender-none .tf-gender-icon   { color: #64748b; background: #eef1f6; }

    .tf-gender-text {
        min-width: 0;
        overflow: hidden;
        color: #1e293b;
        font-size: .9rem;
        font-weight: 600;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .tf-gender-text small { color: #94a3b8; font-size: .74rem; font-weight: 500; }

    .tf-gender-check {
        margin-left: auto;
        color: #0568a0;
        opacity: 0;
        transform: scale(.6);
        transition: opacity .15s ease, transform .15s ease;
    }

    /* Selected */
    .tf-gender-input:checked + .tf-gender-box {
        background: #f3f9fd;
        border-color: #0568a0;
        box-shadow: inset 0 0 0 1px #0568a0;
    }

    .tf-gender-input:checked + .tf-gender-box .tf-gender-check { opacity: 1; transform: scale(1); }

    /* Keyboard focus: same ring as the other fields */
    .tf-gender-input:focus-visible + .tf-gender-box { box-shadow: var(--field-ring); border-color: var(--field-focus); }
    .tf-gender-input:checked:focus-visible + .tf-gender-box { box-shadow: inset 0 0 0 1px #0568a0, var(--field-ring); }

    /* Switch rows */
    .tf-switch-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: .85rem 1rem;
        background: #fbfcfe;
        border: 1px solid #eef1f6;
        border-radius: .6rem;
    }

    .tf-switch-title { display: block; color: #1e293b; font-size: .9rem; font-weight: 600; }
    .tf-switch-title small { color: #94a3b8; font-weight: 500; }
    .tf-switch-help { display: block; color: #64748b; font-size: .8rem; line-height: 1.6; }
    .person-form .custom-switch { padding-left: 2.6rem; }
    .person-form .custom-switch .custom-control-label { margin: 0; cursor: pointer; }
    .person-form .custom-switch .custom-control-label::before { left: -2.6rem; width: 2.4rem; height: 1.35rem; border-radius: 1rem; }
    .person-form .custom-switch .custom-control-label::after { left: calc(-2.6rem + 3px); width: calc(1.35rem - 6px); height: calc(1.35rem - 6px); top: calc(.25rem + 3px); border-radius: 50%; }
    .person-form .custom-switch .custom-control-input:checked ~ .custom-control-label::after { transform: translateX(1.05rem); }
    .person-form .custom-control-input:checked ~ .custom-control-label::before { background: #0568a0; border-color: #0568a0; }
    .person-form .custom-control-input:focus ~ .custom-control-label::before { box-shadow: var(--field-ring); }

    .tf-login-fields { margin-top: 1rem; }

    .tf-study-facts {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        margin-top: .85rem;
        color: #475569;
        font-size: .86rem;
    }

    .tf-study-facts i { color: #94a3b8; }
    .tf-study-facts a { color: #0568a0; font-weight: 600; }

    .tf-login-ok {
        display: flex;
        gap: .75rem;
        padding: .85rem 1rem;
        color: #1e7e45;
        background: #e7f6ed;
        border-radius: .6rem;
    }

    .tf-login-ok i { margin-top: .25rem; }
    .tf-login-ok b { display: block; }
    .tf-login-ok span { color: #2f6b47; font-size: .84rem; }
    .tf-muted { color: #64748b; font-size: .85rem; }

    /* Actions */
    .tf-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: .65rem;
        padding: 1rem 1.25rem;
        background: #fbfcfe;
        border-top: 1px solid #e3e8ef;
    }

    .tf-actions .btn { min-height: 42px; padding: .55rem 1.15rem; border-radius: 8px; font-size: .88rem; font-weight: 600; }
    .tf-actions .btn-primary { background: #0568a0; border-color: #0568a0; box-shadow: 0 3px 8px rgba(5, 104, 160, .2); }
    .tf-actions .btn-primary:hover { background: #045280; border-color: #045280; }
    .tf-dirty { margin-right: auto; color: #a26a09; font-size: .8rem; font-weight: 600; }
    .tf-dirty i { font-size: .45rem; vertical-align: middle; }

    @media (max-width: 575.98px) {
        .person-form { --field-h: 42px; }
        .tf-card-body { padding: 1rem; }
        .tf-actions { flex-direction: column-reverse; align-items: stretch; }
        .tf-dirty { margin: 0; text-align: center; }
        .tf-gender { gap: .35rem; }
        .tf-gender-box { gap: .35rem; padding: 0 .45rem; }
        .tf-gender-text small, .tf-gender-check { display: none; }
        .tf-gender-text { font-size: .84rem; }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.querySelector('form[data-person-form]');
    if (!form) { return; }

    var $ = function (id) { return document.getElementById(id); };
    var submit = form.querySelector('[data-person-submit]');
    var dirty = false;

    /* ---------- Login account ---------- */
    var loginToggle = $('create_account');
    var password = $('password');

    function syncLogin() {
        if (!loginToggle) { return; }
        var on = loginToggle.checked;
        $('login-fields').classList.toggle('d-none', !on);
        document.querySelectorAll('.tf-email-req').forEach(function (el) { el.classList.toggle('d-none', !on); });
        $('email').required = on;
        password.required = on;
    }

    if (loginToggle) {
        loginToggle.addEventListener('change', function () { syncLogin(); if (loginToggle.checked) { $('email').focus(); } });

        $('pw-show').addEventListener('click', function () {
            var show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            this.setAttribute('aria-pressed', show ? 'true' : 'false');
            this.querySelector('i').className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
        });

        $('pw-generate').addEventListener('click', function () {
            var letters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
            var digits = '23456789';
            var all = letters + digits;
            var bytes = new Uint32Array(10);
            window.crypto.getRandomValues(bytes);
            var out = letters[bytes[0] % letters.length] + digits[bytes[1] % digits.length];
            for (var i = 2; i < 10; i++) { out += all[bytes[i] % all.length]; }
            password.value = out.split('').sort(function () { return 0.5 - Math.random(); }).join('');
            password.type = 'text';
            $('pw-show').querySelector('i').className = 'fas fa-eye-slash';
            password.classList.remove('is-invalid');
            markDirty();
        });

        $('pw-copy').addEventListener('click', function () {
            if (!password.value) { password.focus(); return; }
            var done = function () {
                $('pw-help').innerHTML = @js(__('<span class="text-success"><i class="fas fa-check-circle mr-1"></i>បានចម្លងលេខសម្ងាត់។</span>'));
            };
            if (navigator.clipboard) {
                navigator.clipboard.writeText(password.value).then(done);
            } else {
                password.type = 'text';
                password.select();
                document.execCommand('copy');
                done();
            }
        });
    }

    /* Changing the email of a teacher who already has a login */
    var note = $('email-change-note');
    if (note) {
        $('email').addEventListener('input', function () {
            var changed = this.value.trim().toLowerCase() !== (this.dataset.original || '').toLowerCase();
            note.classList.toggle('d-none', !changed);
        });
    }

    /* ---------- Age from date of birth (student form) ---------- */
    var dob = $('date_of_birth');
    var ageNote = $('dob-age');
    function showAge() {
        if (!dob || !ageNote) { return; }
        if (!dob.value) { ageNote.textContent = ''; return; }
        var born = new Date(dob.value + 'T00:00:00');
        var now = new Date();
        var age = now.getFullYear() - born.getFullYear();
        var m = now.getMonth() - born.getMonth();
        if (m < 0 || (m === 0 && now.getDate() < born.getDate())) { age--; }
        ageNote.textContent = age >= 0 ? @js(__('អាយុ ')) + age + @js(__(' ឆ្នាំ')) : '';
    }
    if (dob) { dob.addEventListener('change', showAge); showAge(); }

    /* ---------- Unsaved changes ---------- */
    function markDirty() {
        dirty = true;
        $('tf-dirty').classList.remove('d-none');
    }

    form.addEventListener('input', function (e) {
        if (e.target.classList.contains('is-invalid')) { e.target.classList.remove('is-invalid'); }
        markDirty();
    });
    form.addEventListener('change', function () { markDirty(); });

    window.addEventListener('beforeunload', function (e) {
        if (dirty && !window.__skipUnsavedGuard) { e.preventDefault(); e.returnValue = ''; }
    });

    /* ---------- Submit: quick browser check, then lock the button ---------- */
    form.addEventListener('submit', function (e) {
        var firstBad = null;
        form.querySelectorAll('[required]').forEach(function (field) {
            var empty = !field.value.trim();
            field.classList.toggle('is-invalid', empty);
            if (empty && !firstBad) { firstBad = field; }
        });
        if (firstBad) {
            e.preventDefault();
            firstBad.focus();
            firstBad.scrollIntoView({ block: 'center', behavior: 'smooth' });
            return;
        }
        dirty = false;
        submit.disabled = true;
        submit.innerHTML = @js(__('<i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i>កំពុងរក្សាទុក...'));
    });

    syncLogin();
});
</script>
@endpush
@endonce
