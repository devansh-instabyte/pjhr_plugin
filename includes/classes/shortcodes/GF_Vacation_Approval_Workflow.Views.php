<?php
if (!defined('ABSPATH')) exit;

/**
 * Views + assets separated to avoid huge single file.
 */

if (!trait_exists('GF_Vacation_Approval_Workflow_Views')) {

trait GF_Vacation_Approval_Workflow_Views {

    /** =========================
     * ASSETS (List + Basic Calendar)
     * ========================= */
    public function enqueue_assets() {
        $css = "
        .vrd-wrap{border:1px solid #e5e7eb;padding:16px;border-radius:12px;background:#fff}
        .vrd-title{margin:0 0 12px 0}
        .vrd-status-tabs{display:flex;gap:8px;align-items:center;margin:10px 0}
        .vrd-stab{padding:6px 10px;border:1px solid #e5e7eb;border-radius:999px;background:#fff;text-decoration:none}
        .vrd-stab.is-active{background:#eef2ff;border-color:#c7d2fe;font-weight:600}
        .vrd-tabs{display:flex;gap:8px;margin:12px 0}
        .vrd-tab{padding:6px 10px;border:1px solid #e5e7eb;background:#f8fafc;border-radius:8px;cursor:pointer}
        .vrd-tab--active{background:#eef2ff;border-color:#c7d2fe}
        .vrd-panel{display:none}
        .vrd-panel--active{display:block}
        .vrd-card{border:1px solid #e5e7eb;border-radius:10px;padding:12px;margin:12px 0;background:#fafafa}
        .vrd-meta > div{margin:2px 0}
        .vrd-comments{margin-top:8px;padding-top:8px;border-top:1px dashed #e5e7eb}
        .vrd-actions{margin-top:10px}
        .vrd-textarea{width:100%}
        .vrd-btn{border:0;border-radius:8px;padding:6px 10px;cursor:pointer}
        .vrd-btn--approve{background:#dcfce7}
        .vrd-btn--reject{background:#fee2e2;margin-left:6px}
        .vrd-pages{margin-top:12px}
        .vrd-page{margin:0 6px}
        .vrd-page--current{font-weight:700}
        .vrd-calendar-controls{display:flex;align-items:center;gap:8px;margin:10px 0}
        #vrd-month-label{flex:1;text-align:center;font-weight:600}
        .vrd-calendar{display:grid;grid-template-columns:repeat(7,1fr);gap:6px}
        .vrd-day{border:1px solid #e5e7eb;border-radius:8px;min-height:90px;padding:6px;background:#fff;position:relative}
        .vrd-day--muted{background:#f9fafb;color:#9ca3af}
        .vrd-day-num{position:absolute;top:6px;right:8px;font-size:12px;color:#6b7280}
        .vrd-badge{display:inline-block;padding:2px 6px;border-radius:999px;font-size:11px;border:1px solid #e5e7eb;margin-right:6px}
        .vrd-badge--approved{background:#e7f5ff}
        .vrd-event{display:block;font-size:11px;margin-top:18px;padding:2px 4px;border-radius:6px;border:1px solid #e5e7eb;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
        .vrd-event--Approved{background:#e7f5ff}
        ";

        wp_register_style('vrd-dashboard', false);
        wp_add_inline_style('vrd-dashboard', $css);
        wp_enqueue_style('vrd-dashboard');

        $js = "
        (function(){
          function qs(s, r){return (r||document).querySelector(s)}
          function qsa(s, r){return Array.from((r||document).querySelectorAll(s))}

          qsa('.vrd-tab').forEach(btn=>{
            btn.addEventListener('click', ()=>{
              qsa('.vrd-tab').forEach(b=>b.classList.remove('vrd-tab--active'));
              qsa('.vrd-panel').forEach(p=>p.classList.remove('vrd-panel--active'));
              btn.classList.add('vrd-tab--active');
              const t = btn.getAttribute('data-target');
              if (t) qs(t).classList.add('vrd-panel--active');
            });
          });

          if (!window.VRD_DATA) return;
          const events = (VRD_DATA.events||[]).map(e=>{
            return { id:e.id, title:e.title, start:e.start, end:e.end, status:'Approved' };
          });

          const grid   = qs('#vrd-calendar-grid');
          const label  = qs('#vrd-month-label');
          const prev   = qs('#vrd-prev-month');
          const next   = qs('#vrd-next-month');

          if (!grid || !label) return;

          let today = new Date();
          let viewY = today.getFullYear();
          let viewM = today.getMonth();

          function dateOnly(d){ const x=new Date(d.getTime()); x.setHours(0,0,0,0); return x; }
          function parseYmd(s){ const [y,m,dd]=s.split('-').map(Number); return new Date(y, m-1, dd); }

          function build(){
            grid.innerHTML='';
            label.textContent = new Date(viewY,viewM,1).toLocaleString(undefined,{month:'long',year:'numeric'});
            const first = new Date(viewY, viewM, 1);
            const startDay = first.getDay();
            const prevDays = startDay;
            const daysInMonth = new Date(viewY, viewM+1, 0).getDate();
            const totalCells = 42;
            let dayNum = 1;
            let nextMonthDay = 1;

            for (let i=0;i<totalCells;i++){
              const cell = document.createElement('div');
              cell.className = 'vrd-day';
              let cellDate;
              if (i < prevDays){
                cellDate = new Date(viewY, viewM, -(prevDays - i - 1));
                cell.classList.add('vrd-day--muted');
              } else if (dayNum <= daysInMonth){
                cellDate = new Date(viewY, viewM, dayNum++);
              } else {
                cellDate = new Date(viewY, viewM+1, nextMonthDay++);
                cell.classList.add('vrd-day--muted');
              }

              const dn = document.createElement('div');
              dn.className = 'vrd-day-num';
              dn.textContent = cellDate.getDate();
              cell.appendChild(dn);

              const todays = events.filter(ev=>{
                const s = parseYmd(ev.start);
                const e = parseYmd(ev.end);
                return dateOnly(s) <= dateOnly(cellDate) && dateOnly(cellDate) <= dateOnly(e);
              });
              todays.forEach(ev=>{
                const a = document.createElement('a');
                a.href = '#entry-' + ev.id;
                a.className = 'vrd-event vrd-event--Approved';
                a.title = (ev.title||'') + ' (Approved)';
                a.textContent = (ev.title||'') + ' · Approved';
                cell.appendChild(a);
              });

              grid.appendChild(cell);
            }
          }

          prev && prev.addEventListener('click', ()=>{ viewM--; if (viewM<0){viewM=11; viewY--;} build(); });
          next && next.addEventListener('click', ()=>{ viewM++; if (viewM>11){viewM=0; viewY++;} build(); });

          build();
        })();
        ";

        wp_register_script('vrd-dashboard', false, [], false, true);
        wp_add_inline_script('vrd-dashboard', $js);
        wp_enqueue_script('vrd-dashboard');
    }

    /** =========================
     * BASIC CALENDAR JS for shortcode engine=basic
     * ========================= */
    protected function basic_calendar_js() {
        return <<<JS
(function(){
  function qs(s,r){return (r||document).querySelector(s)}
  if (!window.VRD_CAL_BASIC) return;
  const events = (VRD_CAL_BASIC.events||[]);

  const grid=qs('#vrd-calendar-grid'), label=qs('#vrd-month-label');
  const prev=qs('#vrd-prev-month'), next=qs('#vrd-next-month');
  let today=new Date(), viewY=today.getFullYear(), viewM=today.getMonth();

  function dateOnly(d){const x=new Date(d.getTime());x.setHours(0,0,0,0);return x;}
  function parseYmd(s){const [y,m,dd]=s.split('-').map(Number); return new Date(y,m-1,dd);}

  function build(){
    if(!grid || !label) return;
    grid.innerHTML='';
    label.textContent=new Date(viewY,viewM,1).toLocaleString(undefined,{month:'long',year:'numeric'});
    const first=new Date(viewY,viewM,1), startDay=first.getDay(), prevDays=startDay, daysInMonth=new Date(viewY,viewM+1,0).getDate();
    const totalCells=42; let dayNum=1, nextMonthDay=1;

    for(let i=0;i<totalCells;i++){
      const cell=document.createElement('div'); cell.className='vrd-day';
      let cellDate;
      if(i<prevDays){ cellDate=new Date(viewY,viewM,-(prevDays-i-1)); cell.classList.add('vrd-day--muted'); }
      else if(dayNum<=daysInMonth){ cellDate=new Date(viewY,viewM,dayNum++); }
      else { cellDate=new Date(viewY,viewM+1,nextMonthDay++); cell.classList.add('vrd-day--muted'); }

      const dn=document.createElement('div'); dn.className='vrd-day-num'; dn.textContent=cellDate.getDate(); cell.appendChild(dn);

      const todays=events.filter(ev=>{
        const s=parseYmd(ev.start), e=parseYmd(ev.end);
        return dateOnly(s)<=dateOnly(cellDate) && dateOnly(cellDate)<=dateOnly(e);
      });

      todays.forEach(ev=>{
        const a=document.createElement('span');
        a.className='vrd-event vrd-event--Approved';
        a.title=(ev.title||'')+' (Approved)';
        a.textContent=(ev.title||'')+' · Approved';
        cell.appendChild(a);
      });

      grid.appendChild(cell);
    }
  }

  prev&&prev.addEventListener('click',()=>{viewM--; if(viewM<0){viewM=11;viewY--;} build();});
  next&&next.addEventListener('click',()=>{viewM++; if(viewM>11){viewM=0;viewY++;} build();});
  build();
})();
JS;
    }

    /** =========================
     * FULLCALENDAR ASSETS
     * ========================= */
    protected function enqueue_fullcalendar_assets() : void {
        if ( ! wp_style_is('fullcalendar-core', 'enqueued') ) {
            wp_enqueue_style('fullcalendar-core','https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css',[], '6.1.15');
        }
        if ( ! wp_script_is('fullcalendar-core', 'enqueued') ) {
            wp_enqueue_script('fullcalendar-core','https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js',[], '6.1.15', true);
        }
        if ( ! wp_script_is('fullcalendar-daygrid', 'enqueued') ) {
            wp_enqueue_script('fullcalendar-daygrid','https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/daygrid/index.global.min.js',['fullcalendar-core'], '6.1.15', true);
        }
        if ( ! wp_script_is('fullcalendar-timegrid', 'enqueued') ) {
            wp_enqueue_script('fullcalendar-timegrid','https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/timegrid/index.global.min.js',['fullcalendar-core'], '6.1.15', true);
        }
        if ( ! wp_script_is('fullcalendar-list', 'enqueued') ) {
            wp_enqueue_script('fullcalendar-list','https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/list/index.global.min.js',['fullcalendar-core'], '6.1.15', true);
        }
    }

    /** =========================
     * FULLCALENDAR INIT
     * ========================= */
    protected function fullcalendar_init_js() {
        return <<<JS
document.addEventListener('DOMContentLoaded', function() {
  var el = document.getElementById('vrd-fc');
  if (!el || !window.FullCalendar || !window.VRD_FC) return;

  function fetchEvents(url){
    return function(info, success, failure){
      var params = new URLSearchParams({ start: info.startStr, end: info.endStr });
      fetch(url + (url.indexOf('?')>-1 ? '&' : '?') + params.toString(), {
        credentials: 'same-origin',
        headers: { 'X-WP-Nonce': VRD_FC.nonce }
      })
      .then(function(r){ if(!r.ok) throw new Error('HTTP '+r.status); return r.json(); })
      .then(success)
      .catch(failure);
    };
  }

  function renderWith(url){
    var calendar = new FullCalendar.Calendar(el, {
      initialView: VRD_FC.default || 'dayGridMonth',
      height: VRD_FC.height || 'auto',
      headerToolbar: {
        left: 'prev,next today',
        center: 'title',
        right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
      },
      navLinks: true,
      events: fetchEvents(url),
      eventDidMount: function(info){
        info.el.title = (info.event.title||'') + ' (Approved)';
      }
    });
    calendar.render();
    return calendar;
  }

  var cal = renderWith(VRD_FC.endpoint);

  setTimeout(function(){
    if (cal.getEvents().length === 0 && VRD_FC.fallback) {
      cal.destroy();
      cal = renderWith(VRD_FC.fallback);
    }
  }, 900);
});
JS;
    }
}
}
