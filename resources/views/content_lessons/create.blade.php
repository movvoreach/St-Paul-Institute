@extends('layouts.master')

@section('title', 'បង្កើតមាតិកាសិក្សាថ្មី | LMS')

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/plugins/summernote/summernote-bs4.min.css') }}">
<style>
    /* ===================================================
       SENIOR UI DESIGN SYSTEM - LMS CONTENT STUDIO
       =================================================== */
    :root {
        --studio-primary: #0568a0;
        --studio-primary-hover: #045280;
        --studio-primary-soft: #eef7fc;
        --studio-success: #10b981;
        --studio-success-soft: #ecfdf5;
        --studio-warning: #f59e0b;
        --studio-warning-soft: #fffbeb;
        --studio-purple: #1584c4;
        --studio-purple-soft: #eef7fc;
        --studio-rose: #f43f5e;
        --studio-rose-soft: #fff1f2;
        --studio-cyan: #06b6d4;
        --studio-cyan-soft: #ecfeff;
        --studio-card-border: #e2e8f0;
        --studio-card-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05), 0 2px 6px -1px rgba(15, 23, 42, 0.03);
        --studio-radius-lg: 14px;
        --studio-radius-md: 10px;
    }

    .content-builder-page {
        color: #1e293b;
        padding-bottom: 90px;
    }

    /* Top Context & Hero Bar */
    .builder-hero-card {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border: 1px solid var(--studio-card-border);
        border-radius: var(--studio-radius-lg);
        box-shadow: var(--studio-card-shadow);
        padding: 22px 26px;
        margin-bottom: 22px;
        position: relative;
        overflow: hidden;
    }
    .builder-hero-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 6px;
        height: 100%;
        background: linear-gradient(180deg, var(--studio-primary) 0%, #1584c4 100%);
    }
    .builder-hero-title {
        font-size: 24px;
        font-weight: 800;
        margin: 0 0 6px;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .builder-hero-subtitle {
        color: #64748b;
        margin: 0;
        font-size: 14.5px;
    }
    .context-pill-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        padding: 6px 14px;
        border-radius: 9999px;
        font-size: 13.5px;
        color: #334155;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .context-pill-badge strong {
        color: var(--studio-primary);
    }

    /* Main Two-Column Layout */
    .builder-layout {
        display: grid;
        grid-template-columns: 280px minmax(0, 1fr);
        gap: 24px;
        align-items: start;
    }

    /* Left Stepper / Nav */
    .builder-nav-sidebar {
        position: sticky;
        top: 86px;
        background: #ffffff;
        border: 1px solid var(--studio-card-border);
        border-radius: var(--studio-radius-lg);
        padding: 12px;
        box-shadow: var(--studio-card-shadow);
    }
    .builder-nav-header {
        padding: 10px 14px 14px;
        border-bottom: 1px solid #f1f5f9;
        margin-bottom: 8px;
    }
    .builder-nav-header span {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: #94a3b8;
    }
    .nav-step-item {
        width: 100%;
        display: flex;
        align-items: center;
        gap: 14px;
        border: 0;
        background: transparent;
        color: #475569;
        text-align: left;
        padding: 11px 14px;
        border-radius: var(--studio-radius-md);
        font-weight: 600;
        font-size: 14px;
        transition: all 0.2s ease;
        position: relative;
        margin-bottom: 4px;
        cursor: pointer;
    }
    .nav-step-item:hover {
        background: #f8fafc;
        color: #0f172a;
    }
    .nav-step-item.active {
        background: var(--studio-primary-soft);
        color: var(--studio-primary);
        font-weight: 700;
    }
    .nav-step-item.active::before {
        content: '';
        position: absolute;
        left: 0;
        top: 20%;
        height: 60%;
        width: 3.5px;
        background: var(--studio-primary);
        border-radius: 0 4px 4px 0;
    }
    .nav-step-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f1f5f9;
        color: #64748b;
        font-size: 14px;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }
    .nav-step-item.active .nav-step-icon {
        background: var(--studio-primary);
        color: #ffffff;
        box-shadow: 0 4px 10px rgba(5, 104, 160, 0.3);
    }
    .nav-step-info {
        display: flex;
        flex-direction: column;
        line-height: 1.3;
        overflow: hidden;
    }
    .nav-step-title {
        white-space: nowrap;
        text-overflow: ellipsis;
        overflow: hidden;
    }
    .nav-step-sub {
        font-size: 11.5px;
        color: #94a3b8;
        font-weight: 500;
    }
    .nav-step-item.active .nav-step-sub {
        color: #1584c4;
    }
    .type-pill-indicator {
        margin-left: auto;
        font-size: 10.5px;
        padding: 2px 7px;
        border-radius: 999px;
        background: #e2e8f0;
        color: #475569;
        font-weight: 700;
    }
    .nav-step-item.active .type-pill-indicator {
        background: #d6ecf8;
        color: var(--studio-primary);
    }

    /* Cards & Panels */
    .studio-card {
        background: #ffffff;
        border: 1px solid var(--studio-card-border);
        border-radius: var(--studio-radius-lg);
        box-shadow: var(--studio-card-shadow);
        margin-bottom: 22px;
        overflow: hidden;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .studio-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 18px 24px;
        background: #ffffff;
        border-bottom: 1px solid #f1f5f9;
    }
    .studio-card-header h2 {
        font-size: 17.5px;
        font-weight: 800;
        margin: 0;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .studio-card-header p {
        color: #64748b;
        margin: 4px 0 0;
        font-size: 13px;
    }
    .studio-card-body {
        padding: 24px;
    }

    /* Visual Content Type Selector Grid */
    .content-type-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }
    .type-radio-card {
        position: relative;
        border: 2px solid #e2e8f0;
        background: #ffffff;
        border-radius: var(--studio-radius-md);
        padding: 16px 14px;
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex;
        align-items: center;
        gap: 14px;
        user-select: none;
    }
    .type-radio-card:hover {
        border-color: #cbd5e1;
        background: #f8fafc;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
    }
    .type-radio-card.active {
        border-color: var(--studio-primary);
        background: #eef7fc;
        box-shadow: 0 0 0 3px rgba(5, 104, 160, 0.12), 0 4px 12px rgba(5, 104, 160, 0.08);
    }
    .type-radio-card input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }
    .type-card-icon {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
        transition: all 0.2s ease;
    }
    .type-card-icon.video { background: #d6ecf8; color: #045280; }
    .type-card-icon.lesson { background: #d6ecf8; color: #045280; }
    .type-card-icon.file { background: #fef3c7; color: #b45309; }
    .type-card-icon.quiz { background: #f3e8ff; color: #7e22ce; }
    .type-card-icon.assignment { background: #ffe4e6; color: #be123c; }
    .type-card-icon.url { background: #cffafe; color: #0e7490; }

    .type-radio-card.active .type-card-icon {
        transform: scale(1.08);
    }
    .type-card-text {
        line-height: 1.25;
    }
    .type-card-text strong {
        display: block;
        font-size: 14.5px;
        color: #0f172a;
        margin-bottom: 2px;
    }
    .type-card-text span {
        font-size: 12px;
        color: #64748b;
    }
    .type-checked-badge {
        position: absolute;
        top: 10px;
        right: 10px;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        background: var(--studio-primary);
        color: #ffffff;
        font-size: 10px;
        display: none;
        align-items: center;
        justify-content: center;
    }
    .type-radio-card.active .type-checked-badge {
        display: flex;
    }

    /* Form Fields & Labels */
    .form-group label {
        font-weight: 700;
        font-size: 13.5px;
        color: #334155;
        margin-bottom: 6px;
    }
    .form-control {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 9px 13px;
        font-size: 14px;
        height: auto;
        color: #0f172a;
        transition: all 0.15s ease;
    }
    .form-control:focus {
        border-color: var(--studio-primary);
        box-shadow: 0 0 0 3px rgba(5, 104, 160, 0.15);
    }

    /* Live Slug Preview Widget */
    .slug-preview-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px 14px;
        font-size: 12.5px;
        color: #64748b;
        display: flex;
        align-items: center;
        gap: 8px;
        overflow-x: auto;
    }
    .slug-preview-link {
        color: #0f172a;
        font-family: monospace;
        font-weight: 600;
    }
    .slug-status-badge {
        margin-left: auto;
        font-size: 11px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
    }
    .slug-status-badge.valid {
        background: #d6ecf8;
        color: #0a3d63;
    }
    .slug-status-badge.duplicate {
        background: #fee2e2;
        color: #991b1b;
    }

    /* Toggle Switch Cards */
    .toggle-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
    .toggle-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 16px;
        border: 1px solid #e2e8f0;
        border-radius: var(--studio-radius-md);
        background: #ffffff;
        transition: all 0.15s ease;
    }
    .toggle-card:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }
    .toggle-card-label {
        font-weight: 700;
        font-size: 14px;
        color: #1e293b;
        margin-bottom: 2px;
        display: block;
    }
    .toggle-card-desc {
        font-size: 12px;
        color: #64748b;
        display: block;
    }
    .custom-switch .custom-control-input:checked ~ .custom-control-label::before {
        background-color: var(--studio-primary);
        border-color: var(--studio-primary);
    }

    /* Drop Zone / Upload Area */
    .modern-dropzone {
        border: 2px dashed #a9d6ef;
        background: #eef7fc;
        border-radius: var(--studio-radius-md);
        padding: 28px 20px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
        position: relative;
    }
    .modern-dropzone:hover, .modern-dropzone.dragover {
        border-color: var(--studio-primary);
        background: #eef7fc;
        transform: scale(1.005);
    }
    .dropzone-icon-circle {
        width: 54px;
        height: 54px;
        border-radius: 50%;
        background: #d6ecf8;
        color: var(--studio-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        margin-bottom: 12px;
    }

    /* Question Row in Quiz Builder */
    .quiz-question-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: var(--studio-radius-md);
        padding: 18px;
        margin-bottom: 14px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        transition: all 0.2s ease;
        cursor: grab;
    }
    .quiz-question-card:active {
        cursor: grabbing;
    }
    .quiz-question-card.dragging {
        opacity: 0.5;
        border-color: var(--studio-primary);
    }
    .question-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
        padding-bottom: 10px;
        border-bottom: 1px solid #f1f5f9;
    }

    /* Sticky Bottom Actions Bar */
    .studio-sticky-bar {
        position: fixed;
        bottom: 0;
        left: var(--lms-sidebar-width, 270px);
        right: 0;
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-top: 1px solid #e2e8f0;
        padding: 14px 28px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        z-index: 1030;
        box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.05);
        transition: left 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .sidebar-collapse .studio-sticky-bar {
        left: var(--lms-sidebar-collapsed-width, 74px);
    }
    .btn-publish-gradient {
        background: linear-gradient(135deg, #0568a0 0%, #045280 100%);
        border: none;
        color: #ffffff;
        font-weight: 700;
        padding: 10px 22px;
        border-radius: 8px;
        box-shadow: 0 4px 14px rgba(5, 104, 160, 0.35);
        transition: all 0.2s ease;
    }
    .btn-publish-gradient:hover {
        background: linear-gradient(135deg, #045280 0%, #0a3d63 100%);
        box-shadow: 0 6px 18px rgba(5, 104, 160, 0.45);
        color: #ffffff;
        transform: translateY(-1px);
    }
    .btn-draft-pill {
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #cbd5e1;
        font-weight: 700;
        padding: 10px 20px;
        border-radius: 8px;
        transition: all 0.2s ease;
    }
    .btn-draft-pill:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    .section-panel { display: none; }
    .section-panel.active { display: block; animation: fadeIn 0.25s ease; }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 991.98px) {
        .studio-sticky-bar { left: 0 !important; }
        .builder-layout { grid-template-columns: 1fr; }
        .builder-nav-sidebar { position: static; margin-bottom: 20px; }
        .content-type-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .toggle-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 575.98px) {
        .content-type-grid { grid-template-columns: 1fr; }
    }

    /* =========================================================
       Moodle-style form: one page, collapsible sections,
       "On this page" index, required markers, end-of-form actions.
       ========================================================= */
    .content-builder-page { padding-bottom: 110px; }
    .moodle-crumbs { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-bottom: 6px; font-size: 13px; color: #64748b; }
    .moodle-crumbs a { color: #045280; }
    .moodle-crumbs i { font-size: 10px; color: #cbd5e1; }
    .builder-hero-card { padding: 18px 22px; }
    .builder-hero-title { font-size: 22px; font-weight: 400; }
    .builder-hero-title .text-primary { color: #0568a0 !important; }
    .builder-hero-card .btn { white-space: nowrap; border-radius: 10px; }

    /* All sections visible; each card collapses on its own */
    .section-panel, .section-panel.active { display: block !important; animation: none; }
    .section-panel + .section-panel { margin-top: 0; }
    .studio-card { margin-bottom: 16px; scroll-margin-top: 90px; transition: box-shadow .2s ease, border-color .2s ease; }
    .studio-card:hover { border-color: #cfe9d8; }
    .studio-card-header { cursor: pointer; user-select: none; position: relative; padding-left: 52px !important; transition: background-color .15s ease; }
    .studio-card-header:hover { background: #f8fffb; }
    .studio-card-header h2 { font-family: var(--app-font) !important; font-size: 17px !important; font-weight: 700 !important; line-height: 1.5 !important; }
    .studio-card-header h2 i { display: none; }
    .card-toggle { position: absolute; left: 16px; top: 50%; width: 26px; height: 26px; margin-top: -13px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; background: #eef7fc; color: #045280; font-size: 12px; transition: transform .25s ease, background-color .15s ease; }
    .studio-card.is-collapsed .card-toggle { transform: rotate(-90deg); background: #f1f5f9; color: #64748b; }
    .studio-card.is-collapsed .studio-card-body { display: none; }
    .studio-card.is-collapsed .studio-card-header { border-bottom-color: transparent; }
    .studio-card.has-error { border-color: #fca5a5; box-shadow: 0 0 0 3px rgba(239, 68, 68, .12); }
    .studio-card .section-badge { margin-left: 10px; padding: 2px 9px; border-radius: 99px; font-size: 11px; font-weight: 700; vertical-align: middle; }
    .section-badge.req { background: #fef2f2; color: #b91c1c; }
    .section-badge.done { background: #dcfce7; color: #15803d; }

    .expand-all-link { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 10px; font-size: 13px; font-weight: 700; color: #045280; background: none; border: 0; padding: 0; cursor: pointer; }
    .expand-all-link:hover { text-decoration: underline; }

    /* "On this page" index */
    .builder-nav-sidebar { top: 80px; max-height: calc(100vh - 100px); overflow-y: auto; }
    .nav-step-item { position: relative; }
    .nav-step-item .step-state { margin-left: auto; width: 20px; height: 20px; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%; font-size: 10px; border: 2px solid #e2e8f0; color: transparent; transition: all .2s ease; }
    .nav-step-item .step-state.done { background: #16a34a; border-color: #16a34a; color: #fff; }
    .nav-step-item .step-state.error { background: #ef4444; border-color: #ef4444; color: #fff; }
    .nav-step-item.type-step-btn .type-pill-indicator { margin-left: 6px; }

    /* Labels / inputs: calmer, consistent */
    .content-builder-page label { font-weight: 700; font-size: 13.5px; color: #334155; }
    .content-builder-page .form-control:not(textarea):not([type=file]) { height: 42px; border-radius: 10px; }
    .content-builder-page textarea.form-control { border-radius: 10px; }
    .content-builder-page .text-danger { font-weight: 800; }
    .field-error { display: block; margin-top: 4px; font-size: 12.5px; color: #dc2626; font-weight: 600; }

    /* Content-type chooser like Moodle's activity chooser */
    .type-radio-card { transition: transform .15s ease, box-shadow .2s ease, border-color .15s ease; }
    .type-radio-card:hover { transform: translateY(-2px); box-shadow: 0 10px 22px -14px rgba(15, 23, 42, .35); }

    /* Bottom bar follows the real sidebar width */
    .studio-sticky-bar { left: var(--sb-width, 272px); padding: 12px 24px; }
    .sidebar-collapse .studio-sticky-bar { left: var(--sb-mini, 4.6rem); }
    @media (max-width: 991.98px) { .studio-sticky-bar { left: 0 !important; padding: 10px 14px; } .studio-sticky-bar .btn { padding: 8px 12px; font-size: 13px; } }

    /* =====================================================================
       Moodle-style form: one column, plain collapsible fieldsets, chooser
       ===================================================================== */
    .content-builder-page { max-width: none; margin: 0; padding-bottom: 90px; }
    .builder-layout { display: block !important; }

    .md-head { margin-bottom: 20px; }
    .md-crumbs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 10px; font-size: 13px; color: #94a3b8; }
    .md-crumbs a { color: #0568a0; }
    .md-crumbs .current { color: #64748b; }
    .md-head-row { display: flex; align-items: center; gap: 14px; }
    .md-head h1 { margin: 0; font-size: clamp(1.35rem, 1.1rem + .9vw, 1.75rem); font-weight: 700 !important; }
    .md-head h1 #heroTypeName { margin: 0 .3em; color: #0568a0; }
    .md-head p { margin: 2px 0 0; color: #64748b; font-size: 14px; }
    .md-head-icon, .md-tile-icon, .md-type-icon { display: inline-flex; flex: 0 0 auto; align-items: center; justify-content: center; width: 48px; height: 48px; border-radius: 12px; font-size: 22px; }
    .tone-blue { background: #eef7fc; color: #0568a0; }
    .tone-sky { background: #f0f9ff; color: #0284c7; }
    .tone-slate { background: #f1f5f9; color: #475569; }
    .tone-rose { background: #fff1f2; color: #e11d48; }
    .md-btn-link { color: #0568a0; background: transparent; border: 0; font-weight: 600; }
    .md-btn-link:hover { color: #045280; background: #eef7fc; }

    /* Fieldsets: no boxes, a rule between them, chevron + link-coloured legend */
    .studio-card { margin: 0 !important; background: transparent !important; border: 0 !important; border-bottom: 1px solid #e2e8f0 !important; border-radius: 0 !important; box-shadow: none !important; }
    .studio-card:hover { border-color: #e2e8f0 !important; }
    .studio-card-header { padding: 16px 0 16px 34px !important; background: transparent !important; border: 0 !important; }
    .studio-card-header:hover { background: transparent !important; }
    .studio-card-header:hover h2 { text-decoration: underline; }
    .studio-card-header p { display: none; }
    .studio-card-header h2 { margin: 0; font-family: var(--heading-font) !important; font-size: 18px !important; font-weight: 600 !important; color: #0568a0; }
    .card-toggle { left: 0; width: 24px; height: 24px; margin-top: -12px; border-radius: 50%; background: transparent !important; color: #0568a0 !important; }
    .studio-card.is-collapsed .card-toggle { color: #64748b !important; }
    .studio-card-body { padding: 4px 0 24px 34px !important; }
    .studio-card.has-error { box-shadow: none !important; }
    .studio-card.has-error .studio-card-header h2 { color: #dc2626; }
    .expand-all-link { margin: 0 0 4px; color: #0568a0; font-weight: 600; }

    .content-builder-page label { font-weight: 600; font-size: 14px; color: #1e293b; }
    .content-builder-page .form-control:not(textarea):not([type=file]) { border-radius: 8px; }
    .content-builder-page textarea.form-control { border-radius: 8px; }
    .content-builder-page .form-control-lg { font-size: 1rem; font-weight: 500 !important; }

    .md-type-banner .btn { padding: 4px 14px; }
    .md-type-banner { display: flex; align-items: center; gap: 14px; margin-bottom: 20px; padding: 12px 14px; border: 1px solid #d6ecf8; border-radius: 10px; background: #f7fbfe; }
    .md-type-banner strong { display: block; font-size: 15px; color: #0f172a; }
    .md-type-banner span:not(.md-type-icon) { display: block; font-size: 13px; color: #64748b; line-height: 1.7; }
    .md-type-icon { width: 44px; height: 44px; font-size: 20px; }

    /* Footer buttons */
    .md-actions { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .md-actions-buttons { display: flex; flex-wrap: wrap; gap: 8px; }
    .md-actions .btn { height: 42px; padding: 0 18px; border-radius: 8px; font-weight: 600; }
    .md-actions-status { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; min-width: 0; }
    .md-required-note { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: #b45309;
        background: #fffbeb; border: 1px solid #fde68a; border-radius: 999px; padding: 5px 12px; }
    .md-required-note i { color: #d97706; }
    .md-required-note.is-ready { color: #15803d; background: #f0fdf4; border-color: #bbf7d0; }
    .md-required-note.is-ready i { color: #16a34a; }
    .md-visibility-pill { font-size: 12px; font-weight: 600; border-radius: 999px; padding: 5px 12px; border: 1px solid #e2e8f0; color: #475569; background: #f8fafc; }
    .md-visibility-pill.is-published { color: #0568a0; background: #eff8ff; border-color: #bae0f7; }
    .md-visibility-pill.is-archived { color: #6b7280; background: #f3f4f6; }
    .md-actions .md-cancel { color: #64748b; font-weight: 600; text-decoration: none; }
    .md-actions .md-cancel:hover { color: #dc2626; background: #fef2f2; }
    .md-actions .md-save { box-shadow: 0 4px 12px rgba(5, 104, 160, .25); }

    /* Chooser */
    .md-chooser .modal-content { overflow: hidden; }
    .md-chooser .modal-body { min-height: 260px; }
    .md-chooser-tools { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 22px; border-bottom: 1px solid #e2e8f0; }
    .md-chooser-tools .form-control { width: 220px; max-width: 100%; height: 38px; border-radius: 8px; }
    .md-chooser-tabs { display: inline-flex; gap: 4px; padding: 4px; border-radius: 10px; background: #f1f5f9; }
    .md-chooser-tabs button { padding: 6px 14px; border: 0; border-radius: 8px; background: transparent; font-size: 14px; font-weight: 500; color: #475569; }
    .md-chooser-tabs button.active { background: #fff; color: #0568a0; font-weight: 600; box-shadow: 0 1px 3px rgba(15, 23, 42, .1); }
    .md-chooser-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 12px; }
    .md-tile { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 16px 8px 12px; border: 1px solid transparent; border-radius: 12px; background: #fff; text-align: center; cursor: pointer; transition: background-color .15s ease, border-color .15s ease; }
    .md-tile:hover { background: #f8fafc; border-color: #e2e8f0; }
    .md-tile.is-picked { background: #eef7fc; border-color: #0568a0; }
    .md-tile:focus-visible { outline: 2px solid #0568a0; outline-offset: 2px; }
    .md-tile .md-tile-icon { width: 56px; height: 56px; font-size: 26px; }
    .md-tile-name { font-size: 14px; font-weight: 600; color: #0f172a; line-height: 1.5; }
    .md-tile-en { font-size: 12px; color: #94a3b8; }
    .md-chooser-empty { padding: 30px 0; text-align: center; color: #64748b; }
    .md-chooser-info { display: flex; align-items: center; gap: 14px; padding: 14px 22px; border-top: 1px solid #e2e8f0; background: #f8fafc; }
    .md-chooser-info strong { display: block; font-size: 15px; color: #0f172a; }
    .md-chooser-info p { font-size: 13px; color: #64748b; line-height: 1.7; }
    .md-chooser-info .btn { height: 42px; padding: 0 22px; font-weight: 600; }
    /* Settings switches: one tidy list, switch before the label (like Moodle checkboxes) */
    .toggle-grid { display: block !important; margin-bottom: 1.25rem; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; overflow: hidden; }
    .toggle-card { flex-direction: row-reverse; justify-content: flex-end; gap: 14px; padding: 12px 16px; border: 1px solid #e2e8f0; border-radius: 10px; }
    .toggle-grid .toggle-card { border: 0; border-radius: 0; border-bottom: 1px solid #eef2f6; }
    .toggle-grid .toggle-card:last-child { border-bottom: 0; }
    .toggle-card:hover { background: #f8fafc; }
    .toggle-card .custom-switch { flex: 0 0 auto; padding-left: 2.25rem; }
    .toggle-card-label { font-weight: 500; font-size: 14px; margin: 0; }
    .toggle-card-desc { font-size: 12.5px; color: #94a3b8; }

    /* Upload areas: quieter */
    .modern-dropzone { padding: 20px; border: 1.5px dashed #cbd5e1; background: #fafcfe; }
    .modern-dropzone:hover, .modern-dropzone.dragover { border-color: #0568a0; background: #f4f9fd; transform: none; }
    .modern-dropzone strong { font-weight: 600 !important; }
    .dropzone-icon-circle { width: 44px; height: 44px; margin-bottom: 8px; font-size: 18px; background: #eef7fc; }
    .slug-preview-box { padding: 8px 12px; background: transparent; border-style: dashed; }

    /* Quiz builder */
    .md-subhead { margin: 0; font-size: 15px; font-weight: 600; color: #0f172a; }
    .quiz-question-card { padding: 16px; border-radius: 10px; box-shadow: none; cursor: default; }
    .quiz-question-card:active { cursor: default; }
    .md-add-row { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; height: 46px; border: 1.5px dashed #a9d6ef; border-radius: 10px; background: #fff; color: #0568a0; font-weight: 600; transition: background-color .15s ease, border-color .15s ease; }
    .md-add-row:hover { background: #eef7fc; border-color: #0568a0; }
    .input-group-text { background: #f8fafc; color: #64748b; border-color: #e2e8f0; }

    @media (max-width: 575.98px) {
        .md-head-row { flex-wrap: wrap; }
        .md-chooser-info { flex-wrap: wrap; }
        .md-chooser-info .btn, .md-actions-buttons, .md-actions-buttons .btn { width: 100%; }
        .studio-card-header, .studio-card-body { padding-left: 30px !important; }
    }
</style>
@endpush

@php
    $activityTypes = [
        'video' => ['kh' => 'វីដេអូ', 'en' => 'Video', 'group' => 'resource', 'icon' => 'fa-play-circle', 'tone' => 'blue',
            'desc' => 'បង្ហោះវីដេអូ ឬភ្ជាប់ពី YouTube / Vimeo។ អាចកំណត់ភាគរយដែលនិស្សិតត្រូវមើល ទើបរាប់ថាបានបញ្ចប់។'],
        'lesson' => ['kh' => 'ទំព័រអត្ថបទ', 'en' => 'Page', 'group' => 'resource', 'icon' => 'fa-file-alt', 'tone' => 'sky',
            'desc' => 'ទំព័រមេរៀនដែលមានអត្ថបទ រូបភាព តារាង ឬកូដ សរសេរដោយកម្មវិធីនិពន្ធផ្ទាល់។'],
        'file' => ['kh' => 'ឯកសារ', 'en' => 'File', 'group' => 'resource', 'icon' => 'fa-file-pdf', 'tone' => 'slate',
            'desc' => 'ចែករំលែកឯកសារ PDF, Word, PowerPoint, Excel ឬ ZIP ឲ្យនិស្សិតមើល ឬទាញយក។'],
        'url' => ['kh' => 'តំណភ្ជាប់', 'en' => 'URL / Live', 'group' => 'resource', 'icon' => 'fa-link', 'tone' => 'slate',
            'desc' => 'ភ្ជាប់ទៅគេហទំព័រខាងក្រៅ ឬវគ្គផ្សាយផ្ទាល់ (Zoom, Google Meet, Teams)។'],
        'quiz' => ['kh' => 'កម្រងសំណួរ', 'en' => 'Quiz', 'group' => 'activity', 'icon' => 'fa-question-circle', 'tone' => 'rose',
            'desc' => 'សំណួរពហុជ្រើសរើស ត្រូវ/ខុស ឬចម្លើយខ្លី។ កំណត់ពិន្ទុជាប់ ចំនួនដងសាកល្បង និងពេលវេលា។'],
        'assignment' => ['kh' => 'កិច្ចការ', 'en' => 'Assignment', 'group' => 'activity', 'icon' => 'fa-clipboard-check', 'tone' => 'rose',
            'desc' => 'និស្សិតដាក់ស្នាដៃ (ឯកសារ ឬអត្ថបទ) មុនថ្ងៃផុតកំណត់ ហើយគ្រូដាក់ពិន្ទុ និងផ្តល់មតិយោបល់។'],
    ];
    $initialType = old('content_type', request('type'));
    $initialType = array_key_exists((string) $initialType, $activityTypes) ? $initialType : null;
@endphp

@section('content')
<div class="content-builder-page">

    <!-- Page header (Moodle: "Adding a new Page to Topic 1") -->
    <header class="md-head">
        <nav class="md-crumbs" aria-label="breadcrumb">
            <a href="{{ route('dashboard') }}">ផ្ទាំងគ្រប់គ្រង</a> <span>/</span>
            <a href="{{ route('courses.index') }}">វគ្គសិក្សា</a> <span>/</span>
            @if($selectedCourse)
                <a href="{{ route('courses.modules.index', $selectedCourse) }}">{{ $selectedCourse->course_code }}</a> <span>/</span>
            @endif
            <span class="current">បន្ថែមមាតិកា</span>
        </nav>
        <div class="md-head-row">
            <span class="md-head-icon tone-blue" id="heroTypeIcon"><i class="fas fa-play-circle"></i></span>
            <div class="min-w-0">
                <h1>បន្ថែម<span id="heroTypeName">វីដេអូ</span>ថ្មី</h1>
                <p>
                    @if($selectedCourse && $selectedModule)
                        ទៅក្នុង <strong>ម៉ូឌុលទី {{ $selectedModule->module_number }}: {{ $selectedModule->title }}</strong> · {{ $selectedCourse->course_name }}
                    @else
                        ជ្រើសរើសវគ្គសិក្សា និងម៉ូឌុលនៅក្នុងផ្នែក «ទូទៅ» ខាងក្រោម។
                    @endif
                </p>
            </div>
            <button type="button" class="btn md-btn-link ml-auto" data-open-chooser><i class="fas fa-exchange-alt mr-1"></i> ប្តូរប្រភេទ</button>
        </div>
    </header>

    <!-- Alert Notifications -->
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        <div class="alert alert-danger shadow-sm alert-dismissible fade show" role="alert">
            <div class="font-weight-bold mb-1"><i class="fas fa-exclamation-triangle mr-2"></i>សូមពិនិត្យព័ត៌មានដែលមិនទាន់ត្រឹមត្រូវ៖</div>
            <ul class="mb-0 pl-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <form id="contentForm" action="{{ route('lessons.store') }}" method="POST" enctype="multipart/form-data" novalidate>
        @csrf
        <input type="hidden" name="status" id="statusField" value="{{ old('status', 'draft') }}">

        <div class="builder-layout">

            <!-- Right Workspace Sections -->
            <main class="builder-content-area">
                <div class="d-flex justify-content-end">
                    <button type="button" class="expand-all-link" id="expandAll"><i class="fas fa-expand-alt"></i> <span>បើកទាំងអស់ (Expand all)</span></button>
                </div>

                <!-- ==============================================
                     PANEL 1: BASIC INFORMATION
                     ============================================== -->
                <section class="section-panel active" data-panel="basic">
                    <div class="studio-card">
                        <div class="studio-card-header">
                            <div>
                                <h2>ទូទៅ (General)</h2>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="md-type-banner">
                                <span class="md-type-icon tone-blue" id="bannerTypeIcon"><i class="fas fa-play-circle"></i></span>
                                <div class="min-w-0">
                                    <strong id="bannerTypeName">វីដេអូ</strong>
                                    <span id="bannerTypeDesc">{{ $activityTypes['video']['desc'] }}</span>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary ml-auto" data-open-chooser>ប្តូរ</button>
                            </div>

                            <!-- Hidden select for form submission sync -->
                            <select name="content_type" id="contentType" class="d-none" required>
                                <option value="video" @selected(($initialType ?? 'video') === 'video')>video</option>
                                <option value="lesson" @selected($initialType === 'lesson')>lesson</option>
                                <option value="file" @selected($initialType === 'file')>file</option>
                                <option value="quiz" @selected($initialType === 'quiz')>quiz</option>
                                <option value="assignment" @selected($initialType === 'assignment')>assignment</option>
                                <option value="url" @selected($initialType === 'url')>url</option>
                            </select>

                            <!-- General Course, Module & Lesson Identity -->
                            <div class="row">
                                <div class="col-lg-6 form-group">
                                    <label>វគ្គសិក្សា (Course) <span class="text-danger">*</span></label>
                                    <select name="course_id" id="courseSelect" class="form-control select2bs4" required>
                                        <option value="">-- ជ្រើសរើសវគ្គសិក្សា --</option>
                                        @foreach($courses as $course)
                                            <option value="{{ $course->course_id }}" @selected(old('course_id', request('course_id')) == $course->course_id)>
                                                {{ $course->course_name }} ({{ $course->course_code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-lg-6 form-group">
                                    <label>ជំពូក ឬ ម៉ូឌុល (Chapter / Module) <span class="text-danger">*</span></label>
                                    <select name="course_module_id" id="moduleSelect" class="form-control select2bs4" required>
                                        <option value="">-- ជ្រើសរើសម៉ូឌុល --</option>
                                        @foreach($modules as $module)
                                            <option value="{{ $module->course_module_id }}" data-course="{{ $module->course_id }}" @selected(old('course_module_id', request('course_module_id')) == $module->course_module_id)>
                                                ម៉ូឌុល {{ $module->module_number }}: {{ $module->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-lg-8 form-group">
                                    <label>ចំណងជើងមាតិកា (Title) <span class="text-danger">*</span></label>
                                    <input type="text" name="title" id="titleInput" class="form-control form-control-lg font-weight-bold" placeholder="ឧ. ការអនុវត្តជាក់ស្តែងលើ Figma Auto Layout & Design System" minlength="3" maxlength="180" value="{{ old('title') }}" required>
                                </div>

                                <div class="col-lg-4 form-group">
                                    <label>លំដាប់បង្ហាញ (Display Order) <span class="text-danger">*</span></label>
                                    <input type="number" name="position" class="form-control form-control-lg" min="1" value="{{ old('position', 1) }}" required>
                                </div>

                                <div class="col-12 form-group">
                                    <label>ស្លាកតំណសម្គាល់ (URL Slug)</label>
                                    <input type="text" name="slug" id="slugInput" class="form-control" placeholder="auto-generated-slug" value="{{ old('slug') }}">
                                    <div class="slug-preview-box mt-2">
                                        <i class="fas fa-link text-primary"></i>
                                        <span class="text-muted">តំណភ្ជាប់មេរៀន:</span>
                                        <span class="slug-preview-link">https://lms.spi.edu.kh/lessons/<span id="slugDisplay">your-slug-here</span></span>
                                        <span class="slug-status-badge valid" id="slugStatus"><i class="fas fa-check-circle"></i> Unique</span>
                                    </div>
                                </div>

                                <div class="col-12 form-group mb-0">
                                    <label>សេចក្តីសង្ខេបខ្លី (Short Summary)</label>
                                    <textarea name="summary" class="form-control" rows="3" placeholder="ពិពណ៌នាខ្លីៗអំពីអ្វីដែលនិស្សិតនឹងទទួលបានពីមេរៀននេះ..." maxlength="1000">{{ old('summary') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ==============================================
                     PANEL 2: LESSON CONTENT (SUMMERNOTE & THUMBNAIL)
                     ============================================== -->
                <section class="section-panel" data-panel="content">
                    <div class="studio-card">
                        <div class="studio-card-header">
                            <div>
                                <h2>មាតិកា (Content)</h2>
                                <p>សរសេរខ្លឹមសារមេរៀន អត្ថបទ បញ្ចូលរូបភាព តារាង ឬកូដគំរូជាមួយកម្មវិធីនិពន្ធកម្រិតខ្ពស់។</p>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="form-group">
                                <label>ខ្លឹមសារអត្ថបទមេរៀន <span class="text-danger">*</span></label>
                                <textarea name="body" id="bodyEditor" class="rich-editor" required>{{ old('body', '<h3>គោលបំណងនៃមេរៀន (Lesson Objectives)</h3><p>បន្ទាប់ពីបញ្ចប់មេរៀននេះ និស្សិតនឹងអាច៖</p><ul><li>ស្វែងយល់ និងប្រើប្រាស់ឧបករណ៍ Figma យ៉ាងស្ទាត់ជំនាញ</li><li>អនុវត្តការរចនាប្រព័ន្ធ UI Design System</li></ul>') }}</textarea>
                            </div>

                            <div class="form-group mb-0 pt-2">
                                <label>រូបភាពតំណាងមាតិកា (Cover Thumbnail)</label>
                                <label class="modern-dropzone w-100 mb-0">
                                    <div class="dropzone-icon-circle">
                                        <i class="fas fa-image"></i>
                                    </div>
                                    <strong class="d-block text-dark font-weight-bold">អូសទម្លាក់រូបភាព ឬចុចដើម្បីជ្រើសរើស</strong>
                                    <span class="text-muted small">គាំទ្រប្រភេទ PNG, JPG, WEBP (ទំហំអតិបរមា 4 MB)</span>
                                    <input type="file" name="thumbnail" class="d-none" accept="image/*">
                                    <div class="mt-2 file-name-display text-primary font-weight-bold small"></div>
                                </label>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ==============================================
                     PANEL 3: TYPE-SPECIFIC CONFIGURATION
                     ============================================== -->
                <section class="section-panel" data-panel="type_specific">

                    <!-- TYPE 1: VIDEO SETTINGS -->
                    <div class="studio-card type-section" id="section-video">
                        <div class="studio-card-header">
                            <div>
                                <h2><i class="fas fa-video text-primary"></i> វីដេអូ (Video)</h2>
                                <p>ជ្រើសរើសប្រភពវីដេអូ YouTube, Vimeo, ឯកសារផ្ទាល់ខ្លួន ឬតំណភ្ជាប់ខាងក្រៅ។</p>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="row">
                                <div class="col-lg-4 form-group">
                                    <label>ប្រភពវីដេអូ (Video Source)</label>
                                    <select name="video_source" id="videoSource" class="form-control">
                                        <option value="youtube" selected>YouTube</option>
                                        <option value="vimeo">Vimeo</option>
                                        <option value="upload">Upload Video File</option>
                                        <option value="external">External Direct URL</option>
                                    </select>
                                </div>

                                <div class="col-lg-5 form-group video-url-field">
                                    <label>តំណភ្ជាប់វីដេអូ (Video URL)</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-link"></i></span>
                                        </div>
                                        <input type="url" name="video_url" class="form-control" placeholder="https://www.youtube.com/watch?v=...">
                                    </div>
                                </div>

                                <div class="col-lg-3 form-group">
                                    <label>រយៈពេលវីដេអូ (Duration - នាទី)</label>
                                    <div class="input-group">
                                        <input type="number" name="video_duration" class="form-control" min="0" placeholder="15" value="{{ old('video_duration', 15) }}">
                                        <div class="input-group-append"><span class="input-group-text">នាទី</span></div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group video-upload-field d-none">
                                <label>ផ្ទុកឡើងឯកសារវីដេអូ (Video File)</label>
                                <label class="modern-dropzone w-100 mb-0">
                                    <div class="dropzone-icon-circle">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                    </div>
                                    <strong class="d-block text-dark font-weight-bold">អូសទម្លាក់វីដេអូ ឬចុចដើម្បីជ្រើសរើស</strong>
                                    <span class="text-muted small">គាំទ្រ MP4, MOV, WEBM (ទំហំរហូតដល់ 500 MB)</span>
                                    <input type="file" name="video_upload" class="d-none" accept="video/mp4,video/quicktime,video/x-msvideo,video/webm">
                                    <div class="mt-2 file-name-display text-primary font-weight-bold small"></div>
                                </label>
                            </div>

                            <div class="form-group mt-3">
                                <label>រូបភាពតំណាងវីដេអូ (Video Custom Thumbnail)</label>
                                <input type="file" name="video_thumbnail" class="form-control" accept="image/*">
                            </div>

                            <div class="form-group mb-0">
                                <label>អត្ថបទចម្លងនៃវីដេអូ (Video Transcript / Subtitles)</label>
                                <textarea name="video_transcript" class="form-control" rows="4" placeholder="បញ្ចូលអត្ថបទសន្ទនា ឬខ្លឹមសារសង្ខេបនៃវីដេអូ...">{{ old('video_transcript') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <!-- TYPE 2: QUIZ BUILDER -->
                    <div class="studio-card type-section d-none" id="section-quiz">
                        <div class="studio-card-header">
                            <div>
                                <h2><i class="fas fa-question-circle text-purple"></i> កម្រងសំណួរ (Quiz)</h2>
                                <p>កំណត់លក្ខខណ្ឌដាក់ពិន្ទុ កំណត់ពេលវេលា និងបង្កើតសំណួរអន្តរកម្ម។</p>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="row mb-3">
                                <div class="col-lg-6 form-group">
                                    <label>ចំណងជើងតេស្ត (Quiz Title)</label>
                                    <input name="quiz[title]" class="form-control" placeholder="ឧ. តេស្តវាយតម្លៃការយល់ដឹងលើ Figma Components">
                                </div>
                                <div class="col-lg-2 form-group">
                                    <label>ពិន្ទុជាប់ (%)</label>
                                    <input type="number" name="quiz[passing_score]" class="form-control" min="0" max="100" value="70">
                                </div>
                                <div class="col-lg-2 form-group">
                                    <label>ចំនួនលើកប្រឡង</label>
                                    <input type="number" name="quiz[attempts_allowed]" class="form-control" min="1" value="2">
                                </div>
                                <div class="col-lg-2 form-group">
                                    <label>ពេលវេលា (នាទី)</label>
                                    <input type="number" name="quiz[time_limit]" class="form-control" min="0" placeholder="30" value="30">
                                </div>
                                <div class="col-12 form-group">
                                    <label>ការណែនាំអំពីការធ្វើតេស្ត</label>
                                    <textarea name="quiz[description]" class="form-control" rows="2" placeholder="សូមឆ្លើយសំណួរទាំងអស់ឱ្យបានត្រឹមត្រូវដើម្បីទទួលបានពិន្ទុ..."></textarea>
                                </div>
                            </div>

                            <div class="toggle-grid mb-4">
                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">ច្របល់លំដាប់សំណួរ</span>
                                        <span class="toggle-card-desc">Randomize Question Order</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="quiz_randomize_questions" name="quiz[randomize_questions]" value="1" checked>
                                        <label class="custom-control-label" for="quiz_randomize_questions"></label>
                                    </div>
                                </div>
                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">បង្ហាញលទ្ធផលភ្លាមៗ</span>
                                        <span class="toggle-card-desc">Show Immediate Results</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="quiz_show_result" name="quiz[show_result]" value="1" checked>
                                        <label class="custom-control-label" for="quiz_show_result"></label>
                                    </div>
                                </div>
                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">បង្ហាញចម្លើយត្រឹមត្រូវ</span>
                                        <span class="toggle-card-desc">Show Correct Answers</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="quiz_show_correct_answers" name="quiz[show_correct_answers]" value="1">
                                        <label class="custom-control-label" for="quiz_show_correct_answers"></label>
                                    </div>
                                </div>
                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">ទាមទារពិន្ទុជាប់</span>
                                        <span class="toggle-card-desc">Require Passing Score</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="quiz_require_passing_score" name="quiz[require_passing_score]" value="1" checked>
                                        <label class="custom-control-label" for="quiz_require_passing_score"></label>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h4 class="md-subhead">បញ្ជីសំណួរ (Questions)</h4>
                                <span class="badge badge-light border" id="questionCount">1 សំណួរ</span>
                            </div>

                            <div id="questionList"></div>
                            <button type="button" class="md-add-row" id="addQuestion"><i class="fas fa-plus"></i> បន្ថែមសំណួរ</button>
                        </div>
                    </div>

                    <!-- TYPE 3: ASSIGNMENT BUILDER -->
                    <div class="studio-card type-section d-none" id="section-assignment">
                        <div class="studio-card-header">
                            <div>
                                <h2><i class="fas fa-tasks text-rose"></i> កិច្ចការ (Assignment)</h2>
                                <p>កំណត់វិធីប្រគល់កិច្ចការ ពិន្ទុអតិបរមា និងកាលបរិច្ឆេទផុតកំណត់។</p>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="row">
                                <div class="col-lg-6 form-group">
                                    <label>ចំណងជើងកិច្ចការ (Assignment Title)</label>
                                    <input name="assignment[title]" class="form-control" placeholder="ឧ. រចនា Mobile Screen ចំនួន ៣ ដោយប្រើ Figma">
                                </div>
                                <div class="col-lg-3 form-group">
                                    <label>ទម្រង់ប្រគល់កិច្ចការ</label>
                                    <select name="assignment[submission_type]" class="form-control">
                                        <option value="file">ផ្ទុកឡើងឯកសារ (File Upload)</option>
                                        <option value="text">សរសេរអត្ថបទ (Text Entry)</option>
                                        <option value="file_text">ឯកសារ + អត្ថបទ (Both)</option>
                                    </select>
                                </div>
                                <div class="col-lg-3 form-group">
                                    <label>ពិន្ទុអតិបរមា (Max Score)</label>
                                    <input type="number" name="assignment[maximum_score]" class="form-control" min="0" value="100">
                                </div>
                                <div class="col-lg-4 form-group">
                                    <label>កាលបរិច្ឆេទផុតកំណត់ (Due Date)</label>
                                    <input type="date" name="assignment[due_date]" class="form-control">
                                </div>
                                <div class="col-12 form-group">
                                    <label>សេចក្តីណែនាំអំពីកិច្ចការ (Assignment Instructions)</label>
                                    <textarea name="assignment[instructions]" class="form-control" rows="4" placeholder="សូមពន្យល់លម្អិតអំពីលក្ខខណ្ឌ និងតម្រូវការដែលនិស្សិតត្រូវបំពេញ..."></textarea>
                                </div>
                            </div>
                            <div class="toggle-grid">
                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">អនុញ្ញាតឱ្យកែសម្រួលឡើងវិញ</span>
                                        <span class="toggle-card-desc">Allow Resubmission</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="assignment_allow_resubmission" name="assignment[allow_resubmission]" value="1" checked>
                                        <label class="custom-control-label" for="assignment_allow_resubmission"></label>
                                    </div>
                                </div>
                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">កិច្ចការជាកំហិត</span>
                                        <span class="toggle-card-desc">Mandatory Assignment</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="assignment_required" name="assignment[required]" value="1" checked>
                                        <label class="custom-control-label" for="assignment_required"></label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TYPE 4: DOCUMENT SETTINGS -->
                    <div class="studio-card type-section d-none" id="section-file">
                        <div class="studio-card-header">
                            <div>
                                <h2><i class="fas fa-file-pdf text-amber"></i> ឯកសារ (File)</h2>
                                <p>គាំទ្រឯកសារស្លាយ PDF, Word, Excel, PowerPoint ឬ ZIP។</p>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="row">
                                <div class="col-lg-6 form-group">
                                    <label>ជ្រើសរើសឯកសារ (Document File)</label>
                                    <input type="file" name="document[document_file]" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip">
                                </div>
                                <div class="col-lg-6 form-group">
                                    <label>ឈ្មោះបង្ហាញ (Display Name)</label>
                                    <input name="document[file_name]" class="form-control" placeholder="ឧ. Figma_CheatSheet_v2.pdf">
                                </div>
                                <div class="col-lg-4 form-group">
                                    <label>ប្រភេទឯកសារ</label>
                                    <input name="document[file_type]" class="form-control" placeholder="PDF, DOCX, PPTX">
                                </div>
                                <div class="col-lg-4 form-group">
                                    <label>ទំហំឯកសារ (Size)</label>
                                    <input name="document[file_size]" class="form-control" placeholder="Auto ឬបញ្ចូលផ្ទាល់">
                                </div>
                                <div class="col-lg-4 form-group">
                                    <label>អនុញ្ញាតឱ្យទាញយក (Download)</label>
                                    <select name="document[allow_download]" class="form-control">
                                        <option value="1">អនុញ្ញាត (Allowed)</option>
                                        <option value="0">មើលលើប្រព័ន្ធប៉ុណ្ណោះ (View Only)</option>
                                    </select>
                                </div>
                                <div class="col-12 form-group mb-0">
                                    <label>ការពិពណ៌នាអំពីឯកសារ</label>
                                    <textarea name="document[description]" class="form-control" rows="3" placeholder="ពិពណ៌នាអំពីខ្លឹមសារដែលមាននៅក្នុងឯកសារនេះ..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TYPE 5: URL / LIVE SESSION -->
                    <div class="studio-card type-section d-none" id="section-url">
                        <div class="studio-card-header">
                            <div>
                                <h2><i class="fas fa-link text-cyan"></i> តំណភ្ជាប់ (URL / Live)</h2>
                                <p>ភ្ជាប់ទៅកាន់ Zoom, Google Meet, Teams ឬគេហទំព័រឯកសារយោង។</p>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="form-group">
                                <label>តំណភ្ជាប់ (External / Live URL)</label>
                                <input type="url" name="external_url" class="form-control" placeholder="https://meet.google.com/xyz-abcd-efg">
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ==============================================
                     PANEL 4: LEARNING & PROGRESS RULES
                     ============================================== -->
                <section class="section-panel" data-panel="learning">
                    <div class="studio-card">
                        <div class="studio-card-header">
                            <div>
                                <h2>លក្ខខណ្ឌបញ្ចប់ (Completion conditions)</h2>
                                <p>កំណត់របៀបវាស់ស្ទង់វឌ្ឍនភាពរបស់និស្សិត និងការដោះសោរមេរៀនបន្ទាប់។</p>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="toggle-grid mb-4">
                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">មេរៀនជាកំហិត (Required)</span>
                                        <span class="toggle-card-desc">Student must complete this</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="is_required" name="is_required" value="1" checked>
                                        <label class="custom-control-label" for="is_required"></label>
                                    </div>
                                </div>

                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">តាមដានវឌ្ឍនភាព (Track Progress)</span>
                                        <span class="toggle-card-desc">Calculate course percentage</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="track_progress" name="track_progress" value="1" checked>
                                        <label class="custom-control-label" for="track_progress"></label>
                                    </div>
                                </div>

                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">បញ្ចប់ស្វ័យប្រវត្តិ (Auto Complete)</span>
                                        <span class="toggle-card-desc">Mark done upon conditions</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="auto_complete" name="auto_complete" value="1">
                                        <label class="custom-control-label" for="auto_complete"></label>
                                    </div>
                                </div>

                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">ដោះសោរមេរៀនបន្ទាប់</span>
                                        <span class="toggle-card-desc">Unlock Next Lesson when done</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="unlock_next" name="unlock_next" value="1" checked>
                                        <label class="custom-control-label" for="unlock_next"></label>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-lg-6 form-group">
                                    <label>វិធីសាស្ត្រផ្ទៀងផ្ទាត់ការបញ្ចប់ (Completion Method)</label>
                                    <select name="completion_type" class="form-control">
                                        <option value="manual">និស្សិតចុចបញ្ជាក់ដោយដៃ (Manual Click)</option>
                                        <option value="video_watched">បានទស្សនាវីដេអូគ្រប់ចំនួន (Video Watched)</option>
                                        <option value="quiz_passed">បានប្រឡងតេស្តជាប់ (Quiz Passed)</option>
                                        <option value="assignment_submitted">បានប្រគល់កិច្ចការ (Assignment Submitted)</option>
                                        <option value="all_requirements">បំពេញគ្រប់លក្ខខណ្ឌទាំងអស់ (All Requirements)</option>
                                    </select>
                                </div>

                                <div class="col-lg-6 form-group video-only-rule">
                                    <label>ភាគរយវីដេអូអប្បបរមាដែលត្រូវមើល (%)</label>
                                    <div class="input-group">
                                        <input type="number" name="minimum_watch_percentage" class="form-control" min="0" max="100" value="{{ old('minimum_watch_percentage', 80) }}">
                                        <div class="input-group-append"><span class="input-group-text">%</span></div>
                                    </div>
                                </div>
                            </div>

                            <div class="toggle-grid video-only-rule mt-2">
                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">ទាមទារមើលចប់ទើបចាត់ទុកថាបានបញ្ចប់</span>
                                        <span class="toggle-card-desc">Require watching before completion</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="require_watch_before_completion" name="require_watch_before_completion" value="1">
                                        <label class="custom-control-label" for="require_watch_before_completion"></label>
                                    </div>
                                </div>

                                <div class="toggle-card">
                                    <div>
                                        <span class="toggle-card-label">ហាមឃាត់ការចុចរំលងវីដេអូ</span>
                                        <span class="toggle-card-desc">Prevent Video Scrubbing / Skipping</span>
                                    </div>
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="prevent_skipping" name="prevent_skipping" value="1">
                                        <label class="custom-control-label" for="prevent_skipping"></label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ==============================================
                     PANEL 5: ATTACHMENTS
                     ============================================== -->
                <section class="section-panel" data-panel="attachments">
                    <div class="studio-card">
                        <div class="studio-card-header">
                            <div>
                                <h2>ឯកសារភ្ជាប់ (Attachments)</h2>
                                <p>ផ្តល់ឯកសារកូដគំរូ ឯកសារយោង ឬ Template សម្រាប់និស្សិតទាញយក។</p>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <label class="modern-dropzone w-100 mb-3">
                                <div class="dropzone-icon-circle">
                                    <i class="fas fa-file-export"></i>
                                </div>
                                <strong class="d-block text-dark font-weight-bold">អូសទម្លាក់ឯកសារជាច្រើននៅទីនេះ</strong>
                                <span class="text-muted small">គាំទ្រគ្រប់ប្រភេទឯកសារ ZIP, PDF, FIG, CODE (ទំហំរហូតដល់ 100 MB ក្នុងមួយឯកសារ)</span>
                                <input type="file" id="attachmentInput" name="attachments[]" class="d-none" multiple>
                            </label>

                            <div class="border rounded d-none" id="attachmentWrapper">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0" id="attachmentTable">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>ឈ្មោះឯកសារ</th>
                                                <th>ប្រភេទ</th>
                                                <th>ទំហំ</th>
                                                <th class="text-right" style="width: 80px;">សកម្មភាព</th>
                                            </tr>
                                        </thead>
                                        <tbody id="attachmentList">
                                            <tr id="emptyAttachmentRow">
                                                <td colspan="4" class="text-center text-muted py-4">
                                                    <i class="fas fa-folder-open mr-1"></i> មិនទាន់មានឯកសារភ្ជាប់នៅឡើយទេ។
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ==============================================
                     PANEL 6: ACCESS & PUBLISHING
                     ============================================== -->
                <section class="section-panel" data-panel="access_publishing">
                    <div class="studio-card mb-4">
                        <div class="studio-card-header">
                            <div>
                                <h2>កំណត់សិទ្ធិចូលរៀន (Restrict access)</h2>
                                <p>គ្រប់គ្រងការចូលមើល និងចាក់សោរមាតិកា។</p>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="row">
                                <div class="col-lg-6 form-group">
                                    <label>ក្រុមអ្នកអាចចូលរៀនបាន (Access Group)</label>
                                    <select name="access[type]" class="form-control">
                                        <option value="enrolled">និស្សិតដែលបានចុះឈ្មោះក្នុងវគ្គ (Enrolled Only)</option>
                                        <option value="everyone">សាធារណៈ (Everyone / Public Preview)</option>
                                        <option value="specific_group">ក្រុមជាក់លាក់ (Specific Group)</option>
                                    </select>
                                </div>
                                <div class="col-lg-6 form-group">
                                    <label>លក្ខខណ្ឌត្រូវរៀនមុន (Prerequisite)</label>
                                    <select name="access[prerequisite]" id="prerequisiteSelect" class="form-control">
                                        <option value="none">គ្មាន (None - Free Access)</option>
                                        <option value="previous_content">ត្រូវបញ្ចប់មេរៀនមុន (Previous Content)</option>
                                        <option value="quiz_passed">ត្រូវប្រឡងតេស្តមុនជាប់ (Pass Quiz First)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="toggle-card mt-2">
                                <div>
                                    <span class="toggle-card-label">អនុញ្ញាតឱ្យមើលសាកល្បងដោយឥតគិតថ្លៃ (Free Preview)</span>
                                    <span class="toggle-card-desc">Allow guest or unenrolled students to watch this lesson</span>
                                </div>
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="allowPreview" name="access[allow_preview]" value="1">
                                    <label class="custom-control-label" for="allowPreview"></label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="studio-card">
                        <div class="studio-card-header">
                            <div>
                                <h2>ភាពមើលឃើញ & ការបោះពុម្ព (Availability)</h2>
                                <p>ជ្រើសរើសបោះពុម្ពផ្សាយភ្លាមៗ ឬកំណត់ពេលវេលាស្វ័យប្រវត្តិ។</p>
                            </div>
                        </div>
                        <div class="studio-card-body">
                            <div class="row">
                                <div class="col-lg-4 form-group">
                                    <label for="statusSelect">ភាពមើលឃើញ (Visibility)</label>
                                    <select id="statusSelect" class="form-control">
                                        <option value="published" @selected(old('status', 'draft') === 'published')>បង្ហាញដល់និស្សិត (Show)</option>
                                        <option value="draft" @selected(old('status', 'draft') === 'draft')>លាក់ពីនិស្សិត — សេចក្តីព្រាង (Hide)</option>
                                        <option value="archived" @selected(old('status') === 'archived')>ប័ណ្ណសារ (Archived)</option>
                                    </select>
                                </div>
                                <div class="col-lg-4 form-group publish-when">
                                    <label>បង្ហាញចាប់ពីថ្ងៃ (Show from)</label>
                                    <input type="date" name="publish_date" class="form-control" value="{{ date('Y-m-d') }}">
                                </div>
                                <div class="col-lg-4 form-group publish-when">
                                    <label>ម៉ោង (Time)</label>
                                    <input type="time" name="publish_time" class="form-control" value="{{ date('H:i') }}">
                                </div>
                                <input type="hidden" name="published_by" value="{{ Auth::user()->name ?? 'Admin' }}">
                            </div>
                        </div>
                    </div>
                </section>

            </main>
        </div>

        <!-- Moodle-style form buttons -->
        <input type="hidden" name="return_to" id="returnTo" value="course">
        <div class="studio-sticky-bar md-actions">
            <div class="md-actions-status">
                <span class="md-required-note" id="requiredNote" aria-live="polite">
                    <i class="fas fa-exclamation-circle"></i> <span id="requiredText">ត្រូវតែបំពេញ (Required)</span>
                </span>
                <span class="md-visibility-pill is-draft" id="footerStatusText">សេចក្តីព្រាង (Draft)</span>
            </div>
            <div class="md-actions-buttons">
                <a href="{{ $selectedCourse ? route('courses.modules.index', $selectedCourse) : route('courses.index') }}" class="btn btn-link md-cancel">បោះបង់</a>
                <button type="submit" class="btn btn-outline-primary" data-return="another"><i class="fas fa-plus mr-1"></i> រក្សាទុក ហើយបន្ថែមមួយទៀត</button>
                <button type="submit" class="btn btn-primary md-save" data-return="course"><i class="fas fa-check mr-1"></i> រក្សាទុក ហើយត្រឡប់ទៅវគ្គសិក្សា</button>
            </div>
        </div>
    </form>

    <!-- Activity chooser (Moodle: "Add an activity or resource") -->
    <div class="modal fade md-chooser" id="activityChooser" tabindex="-1" role="dialog" aria-labelledby="chooserTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="chooserTitle">បន្ថែមសកម្មភាព ឬធនធាន</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="md-chooser-tools">
                    <div class="md-chooser-tabs" role="tablist">
                        <button type="button" class="active" data-filter="all" role="tab">ទាំងអស់</button>
                        <button type="button" data-filter="activity" role="tab">សកម្មភាព</button>
                        <button type="button" data-filter="resource" role="tab">ធនធាន</button>
                    </div>
                    <input type="search" class="form-control" id="chooserSearch" placeholder="ស្វែងរក..." aria-label="Search activity types">
                </div>
                <div class="modal-body">
                    <div class="md-chooser-grid">
                        @foreach ($activityTypes as $key => $type)
                            <button type="button" class="md-tile" data-type="{{ $key }}" data-group="{{ $type['group'] }}" data-search="{{ mb_strtolower($type['kh'].' '.$type['en']) }}">
                                <span class="md-tile-icon tone-{{ $type['tone'] }}"><i class="fas {{ $type['icon'] }}"></i></span>
                                <span class="md-tile-name">{{ $type['kh'] }}</span>
                                <span class="md-tile-en">{{ $type['en'] }}</span>
                            </button>
                        @endforeach
                    </div>
                    <p class="md-chooser-empty d-none" id="chooserEmpty">រកមិនឃើញប្រភេទមាតិកា។</p>
                </div>
                <div class="md-chooser-info" id="chooserInfo">
                    <span class="md-tile-icon tone-blue" id="chooserInfoIcon"><i class="fas fa-play-circle"></i></span>
                    <div class="min-w-0">
                        <strong id="chooserInfoName">វីដេអូ</strong>
                        <p id="chooserInfoDesc" class="mb-0">{{ $activityTypes['video']['desc'] }}</p>
                    </div>
                    <button type="button" class="btn btn-primary ml-auto" id="chooserAdd">បន្ថែម</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('backend/plugins/summernote/summernote-bs4.min.js') }}"></script>
<script>
$(function () {
    const modules = @json($modules->map(fn($module) => ['id' => $module->course_module_id, 'course_id' => $module->course_id]));
    const existingSlugs = new Set(@json($existingSlugs));
    let slugEdited = Boolean($('#slugInput').val());
    let questionIndex = 0;
    let isDirty = false;

    // Initialize Summernote with clean modern settings
    $('.rich-editor').summernote({
        height: 320,
        placeholder: 'សរសេរខ្លឹមសារមេរៀននៅទីនេះ...',
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline', 'clear']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['insert', ['link', 'picture', 'hr']],
            ['view', ['codeview', 'fullscreen']],
            ['help', ['help']]
        ]
    });

    // Content Type definitions & mapping
    const typeMeta = {
        'video': { title: '៣. ការកំណត់វីដេអូ', sub: 'Video Stream Settings', pill: 'Video', section: '#section-video' },
        'lesson': { title: '៣. ការកំណត់អត្ថបទ', sub: 'Text Lesson Settings', pill: 'Text', section: '' },
        'file': { title: '៣. ការកំណត់ឯកសារ', sub: 'Document File Settings', pill: 'Document', section: '#section-file' },
        'quiz': { title: '៣. បង្កើតកម្រងសំណួរ', sub: 'Quiz Assessment Builder', pill: 'Quiz', section: '#section-quiz' },
        'assignment': { title: '៣. ការកំណត់កិច្ចការ', sub: 'Assignment Settings', pill: 'Assignment', section: '#section-assignment' },
        'url': { title: '៣. តំណភ្ជាប់ / Live', sub: 'External Meeting / URL', pill: 'Live URL', section: '#section-url' }
    };

    function slugify(value) {
        return value.toString().toLowerCase().trim()
            .replace(/[^a-z0-9\u1780-\u17ff\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-')
            .replace(/^-|-$/g, '');
    }

    // One-page form: the index scrolls to a section (and opens it) instead of switching tabs.
    function setActiveTab(name) {
        const panel = $('.section-panel[data-panel="' + name + '"]');
        panel.find('.studio-card:visible').removeClass('is-collapsed');
        const first = panel.find('.studio-card:visible').get(0) || panel.get(0);
        if (first) first.scrollIntoView({ behavior: 'smooth', block: 'start' });
        markIndex(name);
    }
    function markIndex(name) {
        $('.nav-step-item').removeClass('active');
        $('.nav-step-item[data-tab="' + name + '"]').addClass('active');
    }

    // Collapsible cards (Moodle fieldsets). Basic, content and type settings start open.
    $('.studio-card').each(function () {
        const card = $(this), header = card.children('.studio-card-header');
        if (!header.length) return;
        header.attr({ role: 'button', tabindex: 0, 'aria-expanded': 'true' })
            .prepend('<span class="card-toggle" aria-hidden="true"><i class="fas fa-chevron-down"></i></span>');
        const panel = card.closest('.section-panel').data('panel');
        if (['learning', 'attachments', 'access_publishing'].includes(panel)) card.addClass('is-collapsed');
    });
    function syncAria() { $('.studio-card-header').each(function () { $(this).attr('aria-expanded', String(!$(this).parent().hasClass('is-collapsed'))) }) }
    $(document).on('click keydown', '.studio-card-header', function (e) {
        if (e.type === 'keydown' && !['Enter', ' '].includes(e.key)) return;
        if ($(e.target).closest('a, button, input, select, textarea, label').length) return;
        e.preventDefault();
        $(this).parent().toggleClass('is-collapsed');
        syncAria(); updateExpandAll();
    });
    function updateExpandAll() {
        const anyCollapsed = $('.studio-card.is-collapsed:visible').length > 0;
        $('#expandAll span').text(anyCollapsed ? 'បើកទាំងអស់ (Expand all)' : 'បិទទាំងអស់ (Collapse all)');
        $('#expandAll i').attr('class', anyCollapsed ? 'fas fa-expand-alt' : 'fas fa-compress-alt');
    }
    $('#expandAll').on('click', function () {
        const anyCollapsed = $('.studio-card.is-collapsed:visible').length > 0;
        $('.studio-card').toggleClass('is-collapsed', !anyCollapsed);
        syncAria(); updateExpandAll();
    });

    // Scroll-spy: highlight the section being read.
    if ('IntersectionObserver' in window) {
        const spy = new IntersectionObserver(entries => {
            entries.filter(e => e.isIntersecting).forEach(e => markIndex(e.target.dataset.panel));
        }, { rootMargin: '-90px 0px -60% 0px' });
        document.querySelectorAll('.section-panel').forEach(el => spy.observe(el));
    }

    // Required fields → ✓ / ! per section in the index, and a "required" badge on the card.
    function requiredFields(panel) {
        return panel.find('[required]').filter(function () { return $(this).closest('.type-section').length === 0 || $(this).closest('.type-section').is(':visible') || !$(this).closest('.d-none').length });
    }
    function isFilled(el) {
        const $el = $(el);
        if ($el.is(':checkbox, :radio')) return $('[name="' + el.name + '"]:checked').length > 0;
        if ($el.hasClass('rich-editor')) return $el.summernote('isEmpty') === false;
        return String($el.val() || '').trim() !== '';
    }
    function refreshProgress() {
        $('.section-panel').each(function () {
            const panel = $(this), name = panel.data('panel');
            const req = requiredFields(panel).filter(function () { return !$(this).closest('.d-none').length });
            const missing = req.filter(function () { return !isFilled(this) }).length;
            const state = $('.nav-step-item[data-tab="' + name + '"] .step-state');
            const hasError = panel.find('.is-invalid').length > 0;
            state.toggleClass('done', req.length > 0 && missing === 0 && !hasError).toggleClass('error', hasError)
                .html(hasError ? '!' : '<i class="fas fa-check"></i>');
        });
        refreshRequiredNote();
    }

    // Footer: how many required fields are still empty.
    function refreshRequiredNote() {
        const left = $('#contentForm').find('[required]').filter(function () {
            return !$(this).closest('.d-none').length && !$(this).is('[type=hidden]') && !isFilled(this);
        }).length;
        $('#requiredNote').toggleClass('is-ready', left === 0)
            .find('i').attr('class', left === 0 ? 'fas fa-check-circle' : 'fas fa-exclamation-circle');
        $('#requiredText').text(left === 0
            ? 'រួចរាល់សម្រាប់រក្សាទុក (Ready to save)'
            : 'នៅខ្វះ ' + left + ' ចំណុចត្រូវបំពេញ (' + left + ' required left)');
    }
    $('.nav-step-item').each(function () { $(this).append('<span class="step-state" aria-hidden="true"></span>') });
    $('#contentForm').on('input change', refreshProgress);
    $('.rich-editor').on('summernote.change', refreshProgress);

    // Server-side errors: open and highlight the sections that contain them.
    function revealErrors() {
        const invalid = $('.is-invalid, .invalid-feedback:visible').closest('.studio-card');
        invalid.removeClass('is-collapsed').addClass('has-error');
        if (invalid.length) setTimeout(() => invalid.get(0).scrollIntoView({ behavior: 'smooth', block: 'start' }), 150);
        syncAria(); updateExpandAll();
    }

    // ---------- Activity chooser ----------
    const activityTypes = @json($activityTypes);
    let chooserPick = $('#contentType').val() || 'video';

    function showTypeIn(prefix, type) {
        const t = activityTypes[type], el = $('#' + prefix + 'Icon');
        el.attr('class', el.attr('class').replace(/tone-\w+/, 'tone-' + t.tone)).html('<i class="fas ' + t.icon + '"></i>');
    }
    function pickInChooser(type) {
        chooserPick = type;
        $('.md-tile').removeClass('is-picked').attr('aria-pressed', 'false');
        $('.md-tile[data-type="' + type + '"]').addClass('is-picked').attr('aria-pressed', 'true');
        showTypeIn('chooserInfo', type);
        $('#chooserInfoName').text(activityTypes[type].kh + ' (' + activityTypes[type].en + ')');
        $('#chooserInfoDesc').text(activityTypes[type].desc);
    }
    function openChooser() { pickInChooser($('#contentType').val() || 'video'); $('#activityChooser').modal('show'); }
    function addFromChooser() {
        applyContentType(chooserPick);
        $('#activityChooser').modal('hide');
        setTimeout(() => $('#titleInput').trigger('focus'), 300);
    }
    $(document).on('click', '[data-open-chooser]', openChooser);
    $('.md-tile').on('click', function () { pickInChooser($(this).data('type')) })
                 .on('dblclick', function () { pickInChooser($(this).data('type')); addFromChooser(); });
    $('#chooserAdd').on('click', addFromChooser);
    function filterChooser() {
        const group = $('.md-chooser-tabs .active').data('filter');
        const q = $('#chooserSearch').val().trim().toLowerCase();
        let shown = 0;
        $('.md-tile').each(function () {
            const ok = (group === 'all' || $(this).data('group') === group) && (!q || String($(this).data('search')).includes(q));
            $(this).toggleClass('d-none', !ok); if (ok) shown++;
        });
        $('#chooserEmpty').toggleClass('d-none', shown > 0);
    }
    $('.md-chooser-tabs button').on('click', function () { $('.md-chooser-tabs button').removeClass('active'); $(this).addClass('active'); filterChooser(); });
    $('#chooserSearch').on('input', filterChooser);

    function applyContentType(type) {
        const t = activityTypes[type] || activityTypes.video;
        $('#heroTypeName, #bannerTypeName').text(t.kh);
        $('#bannerTypeDesc').text(t.desc);
        showTypeIn('heroType', type); showTypeIn('bannerType', type);
        $('#contentType').val(type);
        $('.type-radio-card').removeClass('active');
        $('.type-radio-card[data-type="' + type + '"]').addClass('active');

        const meta = typeMeta[type] || typeMeta['video'];
        $('#typeStepTitle').text(meta.title);
        $('#typeStepSub').text(meta.sub);
        $('#typePillBadge').text(meta.pill);

        $('.type-section').addClass('d-none');
        if (meta.section) {
            $(meta.section).removeClass('d-none');
            $('.type-step-btn').show();
        } else {
            // If text lesson, type specific settings merged into content panel
            $('.type-step-btn').hide();
        }

        // Show/hide video-only rules
        $('.video-only-rule').toggle(type === 'video');
    }

    function updateSlugDisplay() {
        const val = $('#slugInput').val() || 'your-slug-here';
        $('#slugDisplay').text(val);
        const isDuplicate = $('#slugInput').val() && existingSlugs.has($('#slugInput').val());
        if (isDuplicate) {
            $('#slugStatus').removeClass('valid').addClass('duplicate').html('<i class="fas fa-times-circle"></i> Duplicate');
        } else {
            $('#slugStatus').removeClass('duplicate').addClass('valid').html('<i class="fas fa-check-circle"></i> Unique');
        }
    }

    function refreshVideoSource() {
        const source = $('#videoSource').val();
        $('.video-url-field').toggle(source !== 'upload');
        $('.video-upload-field').toggleClass('d-none', source !== 'upload');
    }

    // Show only the chosen course's modules. Disabled options look the same as
    // enabled ones in select2, so other courses' modules are removed, not disabled.
    const $moduleSelect = $('#moduleSelect');
    const allModuleOptions = $moduleSelect.find('option[data-course]').clone();
    function filterModules() {
        const courseId = String($('#courseSelect').val() || '');
        const current = String($moduleSelect.val() || '');
        $moduleSelect.find('option[data-course]').remove();
        const matching = allModuleOptions.filter(function () {
            return String($(this).data('course')) === courseId;
        }).clone();
        $moduleSelect.append(matching);
        const keep = matching.filter(function () { return this.value === current; }).length;
        // A course with a single module: pick it for the user.
        const value = keep ? current : (matching.length === 1 ? matching.val() : '');
        $moduleSelect.val(value).trigger('change');
    }

    function addQuestion() {
        const index = questionIndex++;
        const cardHtml = `
            <div class="quiz-question-card" draggable="true">
                <div class="question-card-header">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-grip-vertical text-muted mr-2" style="cursor: grab;"></i>
                        <span class="badge badge-primary">សំណួរទី ${index + 1}</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger delete-question" title="លុបសំណួរ">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>
                <div class="row">
                    <div class="col-md-8 form-group">
                        <label>ខ្លឹមសារសំណួរ <span class="text-danger">*</span></label>
                        <input name="quiz[questions][${index}][question]" class="form-control" placeholder="ឧ. តើ Auto Layout ក្នុង Figma ប្រើសម្រាប់គោលបំណងអ្វី?" required>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>ប្រភេទសំណួរ</label>
                        <select name="quiz[questions][${index}][type]" class="form-control">
                            <option>Multiple Choice</option>
                            <option>Single Choice</option>
                            <option>True / False</option>
                            <option>Short Answer</option>
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>ពិន្ទុ (Points)</label>
                        <input type="number" name="quiz[questions][${index}][points]" class="form-control" min="1" value="1">
                    </div>
                    <div class="col-12 form-group">
                        <label>ជម្រើសចម្លើយ (ខណ្ឌគ្នាដោយសញ្ញា |)</label>
                        <input name="quiz[questions][${index}][answers]" class="form-control" placeholder="ជម្រើស A | ជម្រើស B | ជម្រើស C | ជម្រើស D">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>ចម្លើយត្រឹមត្រូវ (Correct Answer)</label>
                        <input name="quiz[questions][${index}][correct_answer]" class="form-control" placeholder="បញ្ចូលចម្លើយត្រឹមត្រូវ">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>ការពន្យល់បន្ថែម (Explanation)</label>
                        <input name="quiz[questions][${index}][explanation]" class="form-control" placeholder="ពន្យល់ហេតុផលនៅពេលនិស្សិតឆ្លើយខុស">
                    </div>
                </div>
            </div>`;
        $('#questionList').append(cardHtml);
        $('#questionCount').text($('#questionList .quiz-question-card').length + ' សំណួរ');
    }

    // Event Handlers
    $('.nav-step-item').on('click', function () {
        setActiveTab($(this).data('tab'));
    });

    $('.type-radio-card').on('click', function () {
        const type = $(this).data('type');
        applyContentType(type);
    });

    $('#titleInput').on('input', function () {
        if (!slugEdited) {
            $('#slugInput').val(slugify(this.value));
            updateSlugDisplay();
        }
    });

    $('#slugInput').on('input', function () {
        slugEdited = true;
        updateSlugDisplay();
    });

    $('#videoSource').on('change', refreshVideoSource);
    $('#courseSelect').on('change', filterModules);

    function refreshPublishFields() { $('.publish-when').toggle($('#statusSelect').val() === 'published'); }
    function refreshStatusPill() {
        const val = $('#statusSelect').val();
        $('#footerStatusText')
            .text(val === 'published' ? 'បង្ហាញដល់និស្សិត (Published)' : (val === 'archived' ? 'ប័ណ្ណសារ (Archived)' : 'សេចក្តីព្រាង (Draft)'))
            .removeClass('is-draft is-published is-archived').addClass('is-' + val);
    }
    refreshPublishFields();
    refreshStatusPill();
    $('#statusSelect').on('change', function () {
        refreshPublishFields();
        refreshStatusPill();
        $('#statusField').val($(this).val());
    });

    $('#addQuestion').on('click', addQuestion);
    $(document).on('click', '.delete-question', function () {
        if (confirm('តើអ្នកពិតជាចង់លុបសំណួរនេះមែនទេ?')) {
            $(this).closest('.quiz-question-card').remove();
            $('#questionCount').text($('#questionList .quiz-question-card').length + ' សំណួរ');
        }
    });

    $('#addAttachment').on('click', function () {
        $('#attachmentInput').trigger('click');
    });

    $('#attachmentInput').on('change', function () {
        if (this.files && this.files.length) {
            $('#emptyAttachmentRow').remove();
            $('#attachmentWrapper').removeClass('d-none');
            Array.from(this.files).forEach((file) => {
                const sizeKb = Math.round(file.size / 1024);
                const sizeStr = sizeKb > 1024 ? (sizeKb / 1024).toFixed(1) + ' MB' : sizeKb + ' KB';
                const row = `
                    <tr>
                        <td><strong>${file.name}</strong></td>
                        <td><span class="badge badge-light border">${file.type || 'ឯកសារ'}</span></td>
                        <td>${sizeStr}</td>
                        <td class="text-right">
                            <button type="button" class="btn btn-sm btn-outline-danger remove-attachment-row"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>`;
                $('#attachmentList').append(row);
            });
        }
    });

    $(document).on('click', '.remove-attachment-row', function () {
        $(this).closest('tr').remove();
        if ($('#attachmentList tr').length === 0) {
            $('#attachmentWrapper').addClass('d-none');
            $('#attachmentList').html('<tr id="emptyAttachmentRow"><td colspan="4" class="text-center text-muted py-4"><i class="fas fa-folder-open mr-1"></i> មិនទាន់មានឯកសារភ្ជាប់នៅឡើយទេ។</td></tr>');
        }
    });

    // Dropzone Visual Feedback
    $('input[type=file]').on('change', function () {
        if (this.files && this.files[0]) {
            const fileName = this.files[0].name;
            $(this).closest('.modern-dropzone').find('.file-name-display').html('<i class="fas fa-check-circle text-success mr-1"></i> ' + fileName);
        }
    });

    // Form buttons: where to go after saving. Visibility comes from the Availability section.
    $('#contentForm button[type=submit]').on('click', function () {
        $('#returnTo').val($(this).data('return') || 'course');
        $('#statusField').val($('#statusSelect').val());
    });

    // Check required fields before sending (the form is novalidate): open the section, focus the field.
    $('#contentForm').on('submit', function (e) {
        $('.field-error.client').remove();
        $('.studio-card').removeClass('has-error');
        $('.is-invalid.client-invalid').removeClass('is-invalid client-invalid');
        const missing = $(this).find('[required]').filter(function () {
            return !$(this).closest('.d-none').length && !$(this).is('[type=hidden]') && !isFilled(this);
        });
        if (missing.length) {
            e.preventDefault();
            missing.each(function () {
                const field = $(this);
                field.addClass('is-invalid client-invalid');
                const label = field.closest('.form-group').find('label').first().text().replace('*', '').trim();
                (field.next('.select2').length ? field.next('.select2') : field).after('<span class="field-error client"><i class="fas fa-exclamation-circle"></i> សូមបំពេញ ' + label + '</span>');
            });
            const cards = missing.closest('.studio-card');
            cards.removeClass('is-collapsed').addClass('has-error');
            syncAria(); updateExpandAll(); refreshProgress();
            cards.get(0).scrollIntoView({ behavior: 'smooth', block: 'start' });
            setTimeout(() => missing.first().trigger('focus'), 350);
            return false;
        }
        $(this).find('button[type=submit]').prop('disabled', true);
        $(document.activeElement).html('<i class="fas fa-spinner fa-spin mr-1"></i> កំពុងរក្សាទុក...');
    });

    // Initial setups
    applyContentType($('#contentType').val() || 'video');
    refreshVideoSource();
    updateSlugDisplay();
    filterModules();
    addQuestion(); // Initial question for convenience
    syncAria(); updateExpandAll(); refreshProgress(); revealErrors();

    // Moodle opens the chooser first; skip it when the type is already known (?type=, or a failed submit).
    @if (! $initialType)
        openChooser();
    @endif
});
</script>
@endpush
