{{-- Asks before signing out. Any <form data-logout-form> (sidebar, header menu) opens this instead of submitting. --}}
@php($logoutUser = auth()->user())
<div class="modal fade logout-modal" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="logoutModalTitle" aria-describedby="logoutModalText" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-body text-center">
                <div class="logout-modal-icon" aria-hidden="true"><i class="fas fa-sign-out-alt"></i></div>
                <h5 class="logout-modal-title" id="logoutModalTitle">{{ __('ចាកចេញពីប្រព័ន្ធ?') }}</h5>
                <p class="logout-modal-text" id="logoutModalText">
                    @if ($logoutUser)
                        <strong>{{ $logoutUser->name }}</strong><br>
                    @endif
                    {{ __('តើអ្នកពិតជាចង់ចាកចេញមែនទេ? អ្នកនឹងត្រូវចូលម្តងទៀតដើម្បីប្រើប្រាស់ប្រព័ន្ធ។') }}
                </p>
                <div class="logout-modal-actions">
                    <button type="button" class="btn btn-light" data-dismiss="modal" id="logoutCancel">{{ __('បោះបង់') }}</button>
                    <button type="button" class="btn btn-danger" id="logoutConfirm">
                        <span class="logout-label"><i class="fas fa-power-off mr-1" aria-hidden="true"></i>{{ __('ចាកចេញ') }}</span>
                        <span class="logout-busy d-none"><span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>{{ __('កំពុងចាកចេញ...') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@once
<style>
    .logout-modal .modal-dialog { max-width: 400px; }
    .logout-modal .modal-content { border: 0; border-radius: 12px; box-shadow: 0 20px 50px rgba(15, 23, 42, .25); }
    .logout-modal .modal-body { padding: 28px 28px 24px; }
    .logout-modal-icon {
        width: 64px; height: 64px; margin: 0 auto 14px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        background: #fdecec; color: #c62828; font-size: 26px;
        box-shadow: 0 0 0 8px #fff5f5;
    }
    .logout-modal-title { font-weight: 700; color: #1f2937; margin-bottom: 8px; }
    .logout-modal-text { color: #6b7280; font-size: 14px; line-height: 1.7; margin-bottom: 22px; }
    .logout-modal-text strong { color: #374151; }
    .logout-modal-actions { display: flex; gap: 10px; }
    .logout-modal-actions .btn { flex: 1; height: 42px; border-radius: 8px; font-weight: 600; }
    .logout-modal-actions .btn-light { background: #f3f4f6; border-color: #e5e7eb; color: #374151; }
    .logout-modal-actions .btn-light:hover { background: #e5e7eb; }
</style>

<script>
    (function () {
        var pending = null;

        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form.matches || !form.matches('form[data-logout-form]') || form.dataset.confirmed === '1') return;
            e.preventDefault();
            pending = form;
            if (window.jQuery && jQuery.fn.modal) {
                jQuery('#logoutModal').modal('show');
            } else if (window.confirm(@js(__('តើអ្នកពិតជាចង់ចាកចេញមែនទេ?')))) {
                form.dataset.confirmed = '1';
                form.submit();
            }
        }, true);

        document.addEventListener('DOMContentLoaded', function () {
            var confirmBtn = document.getElementById('logoutConfirm');
            if (!confirmBtn || !window.jQuery) return;

            jQuery('#logoutModal')
                .on('shown.bs.modal', function () { document.getElementById('logoutCancel').focus(); })
                .on('hidden.bs.modal', function () { pending = null; });

            confirmBtn.addEventListener('click', function () {
                if (!pending) return;
                confirmBtn.disabled = true;
                document.getElementById('logoutCancel').disabled = true;
                confirmBtn.querySelector('.logout-label').classList.add('d-none');
                confirmBtn.querySelector('.logout-busy').classList.remove('d-none');
                pending.dataset.confirmed = '1';
                window.__skipUnsavedGuard = true; // the user already confirmed leaving
                pending.submit();
            });
        });
    })();
</script>
@endonce
