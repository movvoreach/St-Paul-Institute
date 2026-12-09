{{-- Shared styles for the forum pages (index, thread, reports). --}}
<style>
    .forum-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 16px; }
    .forum-toolbar .lms-tabs { flex-wrap: wrap; }
    .forum-count-badge { min-width: 20px; padding: 0 7px; border-radius: 99px; background: #dc2626; color: #fff; font-size: 11px; font-weight: 700; line-height: 18px; text-align: center; }

    .thread-row { display: flex; gap: 14px; padding: 16px 20px; border-bottom: 1px solid #f1f5f9; color: inherit; transition: background-color .15s ease; }
    .thread-row:hover, .thread-row:focus-visible { background: #f5fbff; text-decoration: none; color: inherit; }
    .thread-row:focus-visible { outline: 2px solid #0568a0; outline-offset: -2px; }
    .thread-row.is-hidden { opacity: .7; background: repeating-linear-gradient(135deg, #fff, #fff 10px, #fafafa 10px, #fafafa 20px); }
    .thread-row .body { flex: 1; min-width: 0; }
    .thread-row .t { font-weight: 700; color: #111827; font-size: 15px; }
    .thread-row .ex { margin-top: 2px; font-size: 13px; color: #6b7280; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .thread-row .meta { margin-top: 8px; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-size: 12px; color: #94a3b8; }
    .thread-row .count { width: 66px; flex-shrink: 0; align-self: center; text-align: center; border-radius: 12px; padding: 8px 0; background: #f1f5f9; }
    .thread-row .count b { display: block; font-size: 18px; color: #111827; }
    .thread-row .count.zero { background: #fff7ed; }
    .thread-row .count span { font-size: 11px; color: #6b7280; }

    .thread-type { width: 40px; height: 40px; flex-shrink: 0; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 16px; }
    .thread-type.question { background: #fef3c7; color: #b45309; }
    .thread-type.discussion { background: #e0f2fe; color: #0568a0; }

    .forum .tag { display: inline-flex; align-items: center; gap: 4px; padding: 1px 8px; border-radius: 99px; font-size: 11px; font-weight: 700; }
    .forum .tag.ok { background: #dcfce7; color: #15803d; }
    .forum .tag.warn { background: #fef3c7; color: #b45309; }
    .forum .tag.bad { background: #ffe4e6; color: #be123c; }
    .forum .tag.mute { background: #f1f5f9; color: #475569; }
    .forum .tag.info { background: #e0f2fe; color: #045280; }

    .forum-type-toggle { display: grid; gap: 6px; }
    .forum-type-toggle label { margin: 0; cursor: pointer; }
    .forum-type-toggle input { position: absolute; opacity: 0; }
    .forum-type-toggle span { display: flex; align-items: center; gap: 8px; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 6px; font-size: 13px; }
    .forum-type-toggle input:checked + span { border-color: #0568a0; background: #eef7fc; color: #045280; font-weight: 700; }
    .forum-type-toggle input:focus-visible + span { box-shadow: 0 0 0 .2rem rgba(5, 104, 160, .25); }
    .forum-modal .modal-content, .forum-modal { border-radius: 12px; }

    /* Thread page */
    .post-body { font-size: 15px; line-height: 1.85; color: #1f2937; white-space: pre-line; overflow-wrap: anywhere; }
    .reply { display: flex; gap: 12px; padding: 14px 0; scroll-margin-top: 80px; }
    .reply + .reply { border-top: 1px solid #f1f5f9; }
    .reply .bubble { flex: 1; min-width: 0; }
    .reply .who { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; font-size: 13px; }
    .reply .who b { color: #111827; }
    .reply .text { margin-top: 6px; padding: 12px 14px; border-radius: 4px 14px 14px 14px; background: #f8fafc; white-space: pre-line; color: #374151; overflow-wrap: anywhere; }
    .reply.staff > .bubble > .text { background: #eef7fc; border: 1px solid #d6ecf8; }
    .reply.accepted > .bubble > .text { background: #f0fdf4; border: 1px solid #86efac; }
    .reply.hidden-reply > .bubble > .text { background: #fff1f2; border: 1px dashed #fda4af; color: #9f1239; }
    .reply:target > .bubble > .text { box-shadow: 0 0 0 3px rgba(5, 104, 160, .25); }
    .reply .tools { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 6px; }
    .reply .tools .btn-link { padding: 2px 6px; font-size: 12px; color: #64748b; }
    .reply .tools .btn-link:hover { color: #0568a0; text-decoration: none; }
    .reply-children { margin-left: 48px; border-left: 2px solid #e2e8f0; padding-left: 14px; }
    .reply-children .reply { padding: 10px 0; }
    .role-tag { padding: 1px 8px; border-radius: 99px; background: #d6ecf8; color: #045280; font-size: 11px; font-weight: 700; }
    .role-tag.admin { background: #ede9fe; color: #5b21b6; }
    .reply-to { font-size: 12px; color: #64748b; }
    .inline-reply { display: none; margin-top: 8px; }
    .inline-reply.open { display: block; }
    .side-actions { display: grid; gap: 8px; }
    @media (max-width: 575.98px) {
        .thread-row { padding: 14px; gap: 10px; }
        .thread-row .count { width: 52px; }
        .reply-children { margin-left: 18px; padding-left: 10px; }
    }
</style>
