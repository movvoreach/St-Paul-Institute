<style>
    .cal-toolbar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 16px; }
    .cal-now { display: flex; align-items: center; gap: 8px; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 9px 14px; font-size: 14px; }
    .cal-now-dot { width: 10px; height: 10px; border-radius: 50%; background: #16a34a; box-shadow: 0 0 0 4px #dcfce7; }
    .cal-now-dot.off { background: #9ca3af; box-shadow: 0 0 0 4px #f3f4f6; }
    .cal-layout { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 18px; align-items: start; }
    @media (max-width: 1199.98px) { .cal-layout { grid-template-columns: 1fr; } }
    .cal-legend { display: flex; flex-wrap: wrap; gap: 6px 16px; margin-bottom: 14px; font-size: 12.5px; color: #475569; }
    .cal-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .cal-legend i { width: 11px; height: 11px; border-radius: 3px; display: inline-block; }

    #calendar { --fc-border-color: #eef0f4; --fc-today-bg-color: #eef7fc; --fc-page-bg-color: #fff; font-size: 13px; }
    #calendar .fc-toolbar-title { font-size: 1.15rem; font-weight: 700; color: #1e2432; }
    #calendar .fc-button { background: #fff; color: #334155; border: 1px solid #e2e8f0; border-radius: 9px; font-size: 13px; padding: 6px 12px; box-shadow: none; text-transform: none; }
    #calendar .fc-button:hover { background: #f1f5f9; color: #0f172a; }
    #calendar .fc-button-primary:not(:disabled).fc-button-active, #calendar .fc-button-primary:not(:disabled):active { background: #0568a0; border-color: #0568a0; color: #fff; }
    #calendar .fc-button-group .fc-button { border-radius: 0; }
    #calendar .fc-button-group .fc-button:first-child { border-radius: 9px 0 0 9px; }
    #calendar .fc-button-group .fc-button:last-child { border-radius: 0 9px 9px 0; }
    #calendar .fc-col-header-cell { background: #f8fafc; padding: 6px 0; font-weight: 600; color: #475569; }
    #calendar .fc-daygrid-day-number { color: #334155; font-weight: 600; padding: 6px 8px; }
    #calendar .fc-daygrid-event { border-radius: 6px; padding: 1px 4px; font-weight: 600; cursor: pointer; }
    #calendar .fc-bg-event { opacity: .18; }
    #calendar .fc-daygrid-day.fc-day-today .fc-daygrid-day-number { background: #0568a0; color: #fff; border-radius: 50%; width: 26px; height: 26px; display: inline-flex; align-items: center; justify-content: center; padding: 0; margin: 4px; }
    #calendar .fc-list-event { cursor: pointer; }
    #calendar .fc-daygrid-day.fc-day:hover { background: #fafcff; }

    .cal-side { max-height: 860px; overflow: auto; }
    .cal-up { display: flex; gap: 12px; padding: 12px 16px; border-bottom: 1px solid #f1f5f9; color: inherit; text-decoration: none; transition: background .15s; }
    .cal-up:hover { background: #f8fafc; text-decoration: none; color: inherit; }
    .cal-up .d { flex: 0 0 46px; height: 50px; border-radius: 10px; background: color-mix(in srgb, var(--c) 12%, #fff); color: var(--c); display: flex; flex-direction: column; align-items: center; justify-content: center; line-height: 1.05; border: 1px solid color-mix(in srgb, var(--c) 25%, #fff); }
    .cal-up .d b { font-size: 18px; }
    .cal-up .d small { font-size: 11px; font-weight: 600; text-transform: uppercase; }
    .cal-up .b { display: flex; flex-direction: column; min-width: 0; }
    .cal-up .t { font-weight: 600; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .cal-up .m { font-size: 12px; color: #64748b; }
    .cal-up .when { color: #94a3b8; }

    .cal-modal { border: 0; border-radius: 16px; overflow: hidden; }
    .cal-modal-band { height: 6px; }
    .cal-type { font-size: 12.5px; font-weight: 700; }
    .cal-dl { display: grid; grid-template-columns: 120px 1fr; gap: 8px 12px; margin-bottom: 12px; font-size: 14px; }
    .cal-dl dt { color: #64748b; font-weight: 500; }
    .cal-dl dt i { width: 16px; text-align: center; margin-right: 4px; }
    .cal-dl dd { margin: 0; color: #1e293b; }

    .type-picker { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 8px; }
    .type-picker label { margin: 0; cursor: pointer; }
    .type-picker input { position: absolute; opacity: 0; }
    .type-picker span { display: flex; align-items: center; gap: 8px; padding: 10px 12px; border: 1.5px solid #e5e7eb; border-radius: 12px; font-size: 13.5px; font-weight: 600; color: #334155; transition: all .15s; }
    .type-picker span i { color: var(--c); width: 18px; text-align: center; }
    .type-picker input:checked + span { border-color: var(--c); background: color-mix(in srgb, var(--c) 8%, #fff); box-shadow: 0 0 0 3px color-mix(in srgb, var(--c) 15%, transparent); }
    .type-picker input:focus-visible + span { outline: 2px solid #0568a0; outline-offset: 2px; }

    .ev-hero { border-radius: 16px; padding: 22px 24px; color: #fff; background: linear-gradient(135deg, var(--c), color-mix(in srgb, var(--c) 70%, #0f172a)); margin-bottom: 18px; }
    .ev-hero h2 { font-size: 1.4rem; font-weight: 700; margin: 6px 0 2px; }
    .ev-hero .chip { display: inline-flex; align-items: center; gap: 6px; background: rgba(255,255,255,.18); border-radius: 99px; padding: 4px 12px; font-size: 12.5px; font-weight: 600; }
</style>
