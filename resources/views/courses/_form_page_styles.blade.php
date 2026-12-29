<style>
    .course-form-page {
        --cp-surface: #ffffff;
        --cp-soft: #f4f6f9;
        --cp-border: #e3e8ef;
        --cp-text: #1f2937;
        --cp-muted: #64748b;
        --cp-radius: .75rem;
        --cp-shadow: 0 1px 2px rgba(16, 24, 40, .05), 0 1px 3px rgba(16, 24, 40, .06);
    }

    .dark-mode .course-form-page {
        --cp-surface: #343a40;
        --cp-soft: #3d444b;
        --cp-border: #4b545c;
        --cp-text: #f1f3f5;
        --cp-muted: #adb5bd;
        --cp-shadow: none;
    }

    /* ---------- Page header ---------- */
    .course-form-page .content-header {
        padding-top: .25rem;
        padding-bottom: 1.25rem;
    }

    .course-form-page .course-page-header {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
    }

    .course-form-page .course-page-heading {
        flex: 1 1 20rem;
        min-width: 0;
    }

    .course-form-page .course-breadcrumb {
        margin: 0 0 .5rem;
        padding: 0;
        background: transparent;
        font-size: .8125rem;
    }

    .course-form-page .course-page-title {
        margin: 0 0 .25rem;
        font-size: 1.65rem;
        font-weight: 700;
        line-height: 1.45;
        color: var(--cp-text);
    }

    .course-form-page .course-page-subtitle {
        margin: 0;
        font-size: .9rem;
        line-height: 1.6;
        color: var(--cp-muted);
    }

    .course-form-page .course-page-header-actions {
        flex: 0 0 auto;
    }

    .course-form-page .course-page-header-actions .btn {
        height: 2.5rem;
        padding: 0 1.1rem;
        border-radius: .5rem;
        font-weight: 500;
    }

    /* ---------- Form card ---------- */
    .course-form-page .course-form-card {
        margin-bottom: 1.5rem;
        background: var(--cp-surface);
        border: 1px solid var(--cp-border);
        border-radius: var(--cp-radius);
        box-shadow: var(--cp-shadow);
    }

    .course-form-page .course-form-card .card-header {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: 1rem 1.25rem;
        background: transparent;
        border-bottom: 1px solid var(--cp-border);
    }

    .course-form-page .course-form-card-icon {
        display: inline-flex;
        flex: 0 0 auto;
        align-items: center;
        justify-content: center;
        width: 2.25rem;
        height: 2.25rem;
        border-radius: .6rem;
        background: rgba(5, 104, 160, .1);
        font-size: .95rem;
        color: var(--primary, #0568a0);
    }

    .course-form-page .course-form-card .card-title {
        float: none;
        margin: 0;
        font-size: 1.05rem;
        font-weight: 600;
        line-height: 1.6;
        color: var(--cp-text);
    }

    .course-form-page .course-form-card .card-body {
        padding: 1.5rem 1.25rem;
    }

    /* ---------- Fields rendered by courses._form ---------- */
    .course-form-page .course-form-card .form-group {
        margin-bottom: 1.1rem;
    }

    /* Field look (inputs, dropdowns, focus) lives in courses/_form.blade.php only. */

    .course-form-page .course-form-card .btn {
        height: 2.5rem;
        padding: 0 1.1rem;
        border-radius: .5rem;
        font-weight: 500;
    }

    /* ---------- Side panel ---------- */
    .course-form-page .course-side-card {
        margin-bottom: 1.5rem;
        padding: 1.25rem;
        background: var(--cp-surface);
        border: 1px solid var(--cp-border);
        border-radius: var(--cp-radius);
        box-shadow: var(--cp-shadow);
    }

    .course-form-page .course-side-card h3 {
        margin: 0 0 1rem;
        font-size: 1rem;
        font-weight: 600;
        color: var(--cp-text);
    }

    .course-form-page .course-steps {
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .course-form-page .course-steps li {
        position: relative;
        display: flex;
        gap: .85rem;
        padding-bottom: 1.1rem;
    }

    .course-form-page .course-steps li:last-child { padding-bottom: 0; }

    .course-form-page .course-steps li:not(:last-child)::before {
        content: "";
        position: absolute;
        left: 15px;
        top: 34px;
        bottom: 4px;
        width: 2px;
        background: var(--cp-border);
    }

    .course-form-page .course-step-num {
        display: inline-flex;
        flex: 0 0 32px;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #eef7fc;
        color: #0568a0;
        font-size: .85rem;
        font-weight: 700;
    }

    .course-form-page .course-steps li.is-current .course-step-num {
        background: #0568a0;
        color: #fff;
        box-shadow: 0 0 0 4px rgba(5, 104, 160, .15);
    }

    .course-form-page .course-steps b {
        display: block;
        font-size: .9rem;
        font-weight: 600;
        color: var(--cp-text);
    }

    .course-form-page .course-steps span.desc {
        display: block;
        margin-top: .15rem;
        font-size: .82rem;
        line-height: 1.75;
        color: var(--cp-muted);
    }

    .course-form-page .course-tip {
        display: flex;
        gap: .65rem;
        padding: .9rem 1rem;
        border-radius: .6rem;
        background: #fffbeb;
        border: 1px solid #fde68a;
        font-size: .85rem;
        line-height: 1.75;
        color: #92400e;
    }

    /* ---------- Responsive ---------- */
    @media (max-width: 575.98px) {
        .course-form-page .course-page-title { font-size: 1.4rem; }
        .course-form-page .course-page-header-actions { width: 100%; }
        .course-form-page .course-page-header-actions .btn { width: 100%; }
        .course-form-page .course-form-card .card-body { padding: 1.1rem 1rem; }
        .course-form-page .course-form-card .btn { height: 2.6rem; }
    }
</style>
