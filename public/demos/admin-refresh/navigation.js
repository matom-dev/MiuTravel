'use strict';

// Match the existing admin workspace: full pages for lists/reports,
// a right-hand drawer for a record/form, and dropdown menus in the header.
let restoringDemoRoute=false;
let drawerTrigger=null;
function demoPageUrl(view, parameters={}) {
  const url=new URL('index.html',location.href);
  if(view!=='dashboard') url.searchParams.set('view',view);
  url.searchParams.set('month',selectedMonth);
  Object.entries(parameters).forEach(([key,value])=>{
    if(value!==undefined&&value!==null&&value!==''&&value!==false) url.searchParams.set(key,String(value));
  });
  return url.pathname+url.search;
}
function pageMonthSelect(id='workspace-month') {
  return `<label>Tháng thống kê<select id="${id}" name="month">${Object.entries(monthConfig).map(([key,c])=>`<option value="${key}" ${key===selectedMonth?'selected':''}>Tháng ${c.month}/2026</option>`).join('')}</select></label>`;
}
function pageRouteLink(label,view,parameters={},className='button secondary') {
  return `<a class="${className}" href="${demoPageUrl(view,parameters)}" data-demo-view="${view}">${label}</a>`;
}
function updateDemoRoute(view,parameters={}) {
  if(restoringDemoRoute)return;
  const next=demoPageUrl(view,parameters);
  if(location.pathname+location.search!==next) history.pushState({},'',next);
}
function markDemoNavigation(view,title) {
  document.title=`${title} · Miu Travel Demo`;
  $('#breadcrumb-current').textContent=view==='dashboard'?'Tổng quan':title;
  const navView=['booking','upcoming'].includes(view)?'bookings':view==='tour'||view==='tour-create'?'tours':view;
  $$('.nav-dashboard').forEach(link=>{link.classList.toggle('active',view==='dashboard');if(view==='dashboard')link.setAttribute('aria-current','page');else link.removeAttribute('aria-current');});
  $$('.nav-child').forEach(link=>{
    const active=link.dataset.demoView===navView;
    link.classList.toggle('active',active);
    if(active){link.setAttribute('aria-current','page');const group=link.closest('.nav-group');group.querySelector('.nav-group-toggle').setAttribute('aria-expanded','true');group.querySelector('.nav-children').hidden=false;}
    else link.removeAttribute('aria-current');
  });
}
function closeTopbarMenus() {
  ['notifications','profile'].forEach(id=>{$(`#${id}-menu`).hidden=true;$(`#${id}`).setAttribute('aria-expanded','false');});
}
function showDashboard(push=true) {
  if(push) updateDemoRoute('dashboard');
  closeTopbarMenus();closeMobileMenu();closeRecordDrawer();
  $('#page-view').hidden=true;$('#dashboard-view').hidden=false;
  markDemoNavigation('dashboard','Bảng điều khiển');
}
function openPage(title,html,route,subtitle='') {
  updateDemoRoute(route.view,route.parameters||{});
  closeRecordDrawer();closeTopbarMenus();closeMobileMenu();
  $('#dashboard-view').hidden=true;
  const page=$('#page-view');page.hidden=false;
  page.innerHTML=`<header class="page-heading workspace-page-heading"><div><div class="eyebrow">KHÔNG GIAN QUẢN TRỊ</div><h1 id="workspace-page-title">${escapeHtml(title)}</h1>${subtitle?`<p>${escapeHtml(subtitle)}</p>`:''}</div>${pageRouteLink('Về bảng điều khiển','dashboard')}</header><div class="workspace-page-content">${html}</div>`;
  hydrateIcons(page);markDemoNavigation(route.view,title);
  window.scrollTo({top:0,behavior:'instant'});
  $('#main').focus({preventScroll:true});
}
function openRecord(title,html,route) {
  const url=new URL(location.href);
  if(url.searchParams.get('display')==='page'&&url.searchParams.get('view')===route.view) {
    openPage(title,html,{view:route.view,parameters:{...route.parameters,display:'page'}});return;
  }
  closeTopbarMenus();drawerTrigger=document.activeElement;
  $('#drawer-title').textContent=title;$('#drawer-body').innerHTML=html;
  $('#drawer-open-page').href=demoPageUrl(route.view,{...route.parameters,display:'page'});
  $('#drawer-open-page').target='_blank';$('#drawer-open-page').rel='noopener';
  hydrateIcons($('#drawer-body'));
  if(!$('#record-drawer').open) $('#record-drawer').showModal();
  document.body.classList.add('record-drawer-open');
  $('#close-drawer').focus({preventScroll:true});
}
function closeRecordDrawer() {
  const drawer=$('#record-drawer');if(!drawer||!drawer.open)return;
  drawer.close();document.body.classList.remove('record-drawer-open');
}
function navigateDemoPage(view,parameters={}) {
  updateDemoRoute(view,parameters);restoreDemoPage();
}
function restoreDemoPage() {
  const params=new URLSearchParams(location.search),view=params.get('view')||'dashboard';
  if(monthConfig[params.get('month')]) selectedMonth=params.get('month');
  $('#month-select').value=selectedMonth;renderDashboard();
  restoringDemoRoute=true;
  try {
    const status=params.get('b_status');
    const options={query:params.get('query')||'',from:params.get('b_start_date_from')||'',to:params.get('b_start_date_to')||'',page:Math.max(1,Number(params.get('page'))||1)};
    switch(view) {
      case 'bookings':showBookingList('Quản lý Đặt Tour',status==='pending'?0:status!==null?Number(status)-1:null,params.has('b_tour_id')?Number(params.get('b_tour_id')):null,options);break;
      case 'upcoming':showUpcoming(options);break;
      case 'revenue':showChartData(params.get('scope')==='year'?'year':'month');break;
      case 'tours':showTours(params.get('query')||'');break;
      case 'booking':showDashboard(false);bookingDetails(Number(params.get('id')));break;
      case 'tour':showDashboard(false);showTourDetails(Number(params.get('id')));break;
      case 'tour-create':showDashboard(false);addTour();break;
      case 'notes':showDesignNotes();break;
      default:showDashboard(false);
    }
  } finally {restoringDemoRoute=false;}
}
function toggleTopbarMenu(kind) {
  const wasOpen=!$(`#${kind}-menu`).hidden;closeTopbarMenus();if(wasOpen)return;
  if(kind==='notifications') $('#notifications-menu').innerHTML=`<div class="popover-heading">Thông báo</div><div class="popover-notification">${icon('calendar')}<div><strong>Kiểm tra lịch khởi hành</strong><p>Các booking sắp khởi hành trong 3 ngày tới.</p>${pageRouteLink('Xem lịch khởi hành','upcoming',{},'text-button')}</div></div><div class="popover-footer">Dữ liệu minh họa · 03/12/2026</div>`;
  else $('#profile-menu').innerHTML=`<div class="popover-heading"><strong>Admin</strong><small>Quản trị viên</small></div><a class="popover-link" href="/admin/doi-mat-khau">Đổi mật khẩu</a><a class="popover-link" href="/admin/home">Mở admin hiện tại</a>`;
  $(`#${kind}-menu`).hidden=false;$(`#${kind}`).setAttribute('aria-expanded','true');
}
function initDemoNavigation() {
  document.addEventListener('click',event=>{
    const link=event.target.closest('a[data-demo-view]');
    if(link&&!event.defaultPrevented&&event.button===0&&!event.ctrlKey&&!event.metaKey&&!event.shiftKey&&!event.altKey) {
      event.preventDefault();history.pushState({},'',link.href);restoreDemoPage();
    }
    if(!event.target.closest('.topbar-menu-anchor'))closeTopbarMenus();
  });
  $('#close-drawer').addEventListener('click',closeRecordDrawer);
  $('#record-drawer').addEventListener('close',()=>{document.body.classList.remove('record-drawer-open');if(drawerTrigger?.isConnected)drawerTrigger.focus({preventScroll:true});});
  $('#record-drawer').addEventListener('click',event=>{if(event.target!==$('#record-drawer'))return;const r=event.target.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right)closeRecordDrawer();});
  document.addEventListener('keydown',event=>{if(event.key==='Escape')closeTopbarMenus();});
  window.addEventListener('popstate',restoreDemoPage);
  restoreDemoPage();
}
