'use strict';

// Standalone presentation data. This demo never calls application APIs.
const icons = {
  sparkles:'M12 3l2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5z M20 2v4 M18 4h4',
  info:'M12 11v6 M12 7h.01 M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0',
  compass:'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0 M16 8l-2.5 5.5L8 16l2.5-5.5z',
  dashboard:'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
  route:'M6 6a2 2 0 1 1-4 0 2 2 0 0 1 4 0 M22 18a2 2 0 1 1-4 0 2 2 0 0 1 4 0 M6 6h9a4 4 0 0 1 0 8H9a4 4 0 0 0 0 8h9',
  service:'M4 14a8 8 0 0 1 16 0 M2 17h20 M12 6V3 M10 3h4 M5 21h14',
  content:'M12 3l10 5-10 5L2 8z M2 12l10 5 10-5 M2 16l10 5 10-5',
  users:'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0 M19 8a3 3 0 0 1 0 6 M22 21v-2a4 4 0 0 0-3-3.87',
  partners:'M3 7l4-3 5 2 5-2 4 3-4 10-5 4-5-4z M7 4l5 5 3-2 M7 13l5 5 M10 10l7 6',
  chart:'M4 3v17h17 M8 14l4-5 4 3 5-7',
  settings:'M12 8a4 4 0 1 1 0 8 4 4 0 0 1 0-8 M9 3l-1 3-3 1-2 3 2 2-1 3 3 3 3-1 2 3 3-1 1-3 3-1 2-3-2-2 1-3-3-3-3 1z',
  leaf:'M20 3C8 2 3 8 5 15s14 8 15-12 M5 20L16 9',
  panel:'M3 4h18v16H3z M9 4v16 M16 9l-3 3 3 3',
  chevron:'M9 5l7 7-7 7',
  'chevron-left':'M15 5l-7 7 7 7',
  'chevron-down':'M6 9l6 6 6-6',
  menu:'M3 6h18 M3 12h18 M3 18h18',
  bell:'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9 M10 21h4',
  calendar:'M3 5h18v16H3z M7 3v4 M17 3v4 M3 10h18 M7 14h3 M14 14h3 M7 17h3',
  plus:'M12 5v14 M5 12h14',
  wallet:'M20 7V4H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h16V7H4 M20 11h-5v6h5 M17 14h.01',
  receipt:'M5 3l2 1 2-1 3 1 3-1 2 1 2-1v18l-2-1-2 1-3-1-3 1-2-1-2 1z M9 8h6 M9 12h6 M9 16h4',
  clock:'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0 M12 7v5l3 2',
  flag:'M5 21V4 M5 4c5-4 9 4 15 0v10c-6 4-10-4-15 0',
  check:'M5 12l4 4L19 6',
  donut:'M12 3v9h9 M9 3.5a9 9 0 1 0 11.5 11.5 M15 3.5a9 9 0 0 1 5.5 5.5H15z',
  sliders:'M4 6h16 M4 12h16 M4 18h16 M8 3v6 M16 9v6 M10 15v6',
  search:'M20 20l-5-5 M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0',
  mountain:'M2 20L9 5l5 10 3-6 5 11z M6 11l3 2 3-2',
  flame:'M13 3c1 5 6 6 6 11a7 7 0 0 1-14 0c0-3 2-5 4-7 0 4 2 5 3 5 2-2 2-5 1-9z M12 15c-3 3-1 6 1 5 2-1 1-3-1-5z',
  waves:'M2 10q3-5 6 0t6 0 6 0 M2 16q3-5 6 0t6 0 6 0 M7 5l2-3 2 3',
  city:'M3 21V9h7v12 M10 21V3h10v18 M6 12v1 M6 16v1 M14 7h2 M14 11h2 M14 15h2 M2 21h20',
  x:'M6 6l12 12 M18 6L6 18',
};
const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const icon = (name, cls = '') => `<svg class="icon ${cls}" viewBox="0 0 24 24" aria-hidden="true"><path d="${icons[name] || icons.compass}"/></svg>`;
function hydrateIcons(root = document) { $$('[data-icon]', root).forEach(el => el.outerHTML = icon(el.dataset.icon, el.className)); }
const money = n => new Intl.NumberFormat('vi-VN').format(n) + ' ₫';
const number = n => new Intl.NumberFormat('vi-VN', {maximumFractionDigits: 1}).format(n);
const escapeHtml = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const statuses = [
  {name:'Chờ xác nhận', color:'#f59e0b', bg:'#fff3d6', ink:'#965200'},
  {name:'Đã xác nhận', color:'#3b82f6', bg:'#e9f1ff', ink:'#1d4ed8'},
  {name:'Đã thanh toán', color:'#8b5cf6', bg:'#f0e7ff', ink:'#6d28d9'},
  {name:'Hoàn tất', color:'#10b981', bg:'#e0f8ec', ink:'#047857'},
  {name:'Đã hủy', color:'#f43f5e', bg:'#ffe8ef', ink:'#be123c'},
];
const tours = [
  {name:'Đà Lạt · Thành phố ngàn hoa', short:'Đà Lạt', meta:'Lâm Đồng · 3 ngày 2 đêm', icon:'mountain', bg:'#d7f5e9', ink:'#16855b', count:11, share:.41},
  {name:'Đà Nẵng · Hội An', short:'Đà Nẵng – Hội An', meta:'Miền Trung · 4 ngày 3 đêm', icon:'waves', bg:'#dfecff', ink:'#3466d4', count:9, share:.35},
  {name:'Phú Quốc · Đảo ngọc', short:'Phú Quốc', meta:'Kiên Giang · 3 ngày 2 đêm', icon:'waves', bg:'#ffead9', ink:'#c4681c', count:6, share:.19},
  {name:'Ninh Bình · Tràng An', short:'Ninh Bình', meta:'Miền Bắc · 2 ngày 1 đêm', icon:'mountain', bg:'#eee0ff', ink:'#8653c8', count:4, share:.05},
];
const monthConfig = {
  '2026-11': {month:11, days:30, revenue:51360000, guests:22, counts:[0,8,6,15,1], total:30, upcoming:2},
  '2026-10': {month:10, days:31, revenue:38720000, guests:18, counts:[3,6,5,9,1], total:24, upcoming:0},
  '2026-12': {month:12, days:31, revenue:14800000, guests:6, counts:[2,2,3,1,0], total:8, upcoming:2},
};
const annualRevenue = [12400000,18600000,22400000,19200000,28600000,35900000,42600000,37800000,44400000,38720000,51360000,14800000];
const annualGuests = [9,12,13,11,16,20,24,22,25,18,22,6];
const names = ['Nguyễn Minh Anh','Trần Hoàng Nam','Lê Thu Hà','Phạm Đức Huy','Võ Ngọc Linh','Nguyễn Bảo An','Đặng Thanh Tâm','Bùi Gia Hân','Hoàng Anh Tú','Phan Hải Yến'];
let selectedMonth = '2026-11', chartMode = 'daily', showRevenue = true, showGuests = true, rankMode = 'bookings';
let bookingFilter = 'all', statusFilter = null, page = 1, allRecords = [], addedTours = [];
const pageSize = 5;
function allocate(total, weights) {
  const sum = weights.reduce((a,b) => a+b, 0);
  const result = weights.map(w => Math.floor(total*w/sum));
  result[result.length-1] += total-result.reduce((a,b) => a+b,0);
  return result;
}
function createMonthData(config) {
  const states = [];
  config.counts.forEach((n,status) => { for(let i=0;i<n;i++) states.push(status); });
  // Interleave the status groups so the recent list demonstrates several states.
  const mixed = states.map((status,i) => ({status, key:(i*17)%config.total})).sort((a,b) => a.key-b.key);
  const recognized = mixed.filter(x => [2,3].includes(x.status));
  const revenueAmounts = allocate(config.revenue, recognized.map((_,i) => 8 + i%5));
  const guestCounts = Array(recognized.length).fill(1);
  for(let i=recognized.length;i<config.guests;i++) guestCounts[(i-recognized.length)%recognized.length]++;
  let paidIndex = 0, futureIndex = 0;
  const records = mixed.map((entry,i) => {
    const paid = [2,3].includes(entry.status), paidAmount = paid ? revenueAmounts[paidIndex] : (1800000+i%4*450000);
    const guests = paid ? guestCounts[paidIndex++] : 1+i%3;
    const day = config.month === 12 ? (entry.status===3?1:1+i%3) : Math.min(config.days,1+Math.floor(i*config.days/config.total));
    const eligible = selectedMonth !== '2026-10' && [1,2].includes(entry.status) && futureIndex < config.upcoming;
    const startDay = eligible ? 4 + futureIndex++ : entry.status===3 ? (config.month===12?1:Math.min(config.days,day+1)) : 10+i%14;
    return {id: 1260+config.month*30+i, name:names[i%names.length], tour:i%4, status:entry.status, amount:paidAmount, guests, day, created:`${String(day).padStart(2,'0')}/${config.month}/2026`, start:`${String(startDay).padStart(2,'0')}/${entry.status===3?config.month:12}/2026`, upcoming:eligible};
  }).reverse();
  const values = Array(config.days).fill(0), guests = Array(config.days).fill(0);
  records.filter(r => [2,3].includes(r.status)).forEach(r => {values[r.day-1]+=r.amount;guests[r.day-1]+=r.guests;});
  return {records, values, guests};
}
let monthData;
function statusBadge(status) { const s=statuses[status];return `<span class="status-badge" style="--badge-ink:${s.ink};--badge-bg:${s.bg}">${s.name}</span>`; }

const navigation = [
  ['Vận hành tour','route',[['Quản lý tour','/admin/tour'],['Lịch khởi hành','/admin/tour/calendar'],['Đặt tour','/admin/book-tour']]],
  ['Dịch vụ','service',[['Khách sạn','/admin/hotel'],['Thuê xe','/admin/car-rental']]],
  ['Nội dung','content',[['Danh mục','/admin/category'],['Bài viết','/admin/article'],['Địa điểm','/admin/location'],['Bình luận','/admin/comments']]],
  ['Nhân sự & khách hàng','users',[['Nhân sự công ty','/admin/user'],['Nhân sự tour','/admin/tour-guide'],['Khách hàng','/admin/user/customers']]],
  ['Đối tác đại lý','partners',[['Quản lý đại lý','/admin/user/agencies'],['Phí từ đại lý','/admin/platform-fee/report'],['Phí nền tảng','/admin/platform-fee']]],
  ['Báo cáo','chart',[['Doanh thu','/admin/revenue-month']]],
  ['Hệ thống & tài khoản','settings',[['Vai trò & quyền','/admin/role'],['Đổi mật khẩu','/admin/doi-mat-khau']]],
];
const demoNavigationViews={'Quản lý tour':'tours','Đặt tour':'bookings','Doanh thu':'revenue'};
$('#nav-groups').innerHTML = navigation.map(([label, glyph, children],i) => `<div class="nav-group"><button class="nav-group-toggle" aria-expanded="${i===0}" aria-controls="nav-${i}" title="${label}">${icon(glyph)}<span>${label}</span>${icon('chevron-down','chevron')}</button><div class="nav-children" id="nav-${i}" ${i===0?'':'hidden'}>${children.map(([name,path]) => {const view=demoNavigationViews[name];return `<a class="nav-child" href="${view?demoPageUrl(view):path}" ${view?`data-demo-view="${view}"`:''}>${name}</a>`;}).join('')}</div></div>`).join('');
$$('.nav-group-toggle').forEach(button => button.addEventListener('click', () => {
  const open = button.getAttribute('aria-expanded') === 'true';
  if(document.body.classList.contains('sidebar-small')) document.body.classList.remove('sidebar-small');
  button.setAttribute('aria-expanded', !open); $(`#${button.getAttribute('aria-controls')}`).hidden = open;
}));
$$('.nav-child').forEach(link=>link.addEventListener('click',closeMobileMenu));
$$('.brand,.nav-dashboard').forEach(link=>{link.href=demoPageUrl('dashboard');link.dataset.demoView='dashboard';});
function toast(message) { $('#toast').textContent=message;$('#toast').hidden=false;clearTimeout(toast.timer);toast.timer=setTimeout(() => $('#toast').hidden=true,4200); }
const mobileQuery=window.matchMedia('(max-width:720px)');
function closeMobileMenu() {document.body.classList.remove('menu-open');$('#mobile-menu').setAttribute('aria-expanded','false');$('#sidebar-scrim').hidden=true;$('#sidebar').inert=mobileQuery.matches;}
$('#mobile-menu').addEventListener('click', () => { const open=document.body.classList.toggle('menu-open');$('#mobile-menu').setAttribute('aria-expanded',open);$('#sidebar-scrim').hidden=!open;$('#sidebar').inert=!open; });
mobileQuery.addEventListener('change',closeMobileMenu);closeMobileMenu();
$('#sidebar-scrim').addEventListener('click',closeMobileMenu);
document.addEventListener('keydown', e => {if(e.key==='Escape') closeMobileMenu();});
$('.nav-dashboard').addEventListener('click',closeMobileMenu);
$('#collapse-sidebar').addEventListener('click', () => {const collapsed=document.body.classList.toggle('sidebar-small');$('#collapse-sidebar span').textContent=collapsed?'Mở rộng menu':'Thu gọn menu';$('#collapse-sidebar').title=collapsed?'Mở rộng menu':'Thu gọn menu';});

function renderDashboard() {
  $$('.nav-child[data-demo-view],.brand,.nav-dashboard,.breadcrumb a[data-demo-view]').forEach(link=>{link.href=demoPageUrl(link.dataset.demoView||'dashboard');});
  const c = monthConfig[selectedMonth];monthData=createMonthData(c);allRecords=monthData.records;
  $('#revenue-value').textContent=money(c.revenue);$('#guests-value').textContent=`${c.guests} lượt khách`;
  $('#bookings-value').innerHTML=`${c.total} <small>đơn</small>`;
  $('#completion-value').textContent=`${number(c.counts[3]/c.total*100)}%`;
  $('#pending-value').innerHTML=`${c.counts[0]} <small>đơn</small>`;
  $('#pending-meta').innerHTML=c.counts[0]?`<span>Đang chờ xác nhận</span>`:`<span class="complete-hint">${icon('check')}Đã xử lý tất cả</span>`;
  $('#upcoming-value').innerHTML=`${c.upcoming} <small>đơn</small>`;
  $('#booking-count').textContent=c.total;$('#pending-tab-count').textContent=c.counts[0];
  $('#donut-total').textContent=c.total;$('#cancel-rate').textContent=number(c.counts[4]/c.total*100)+'%';
  $('#chart-period').textContent=chartMode==='daily'?`Theo ngày · 01–${c.month===12?'03':c.days}/${c.month}/2026`:'Theo tháng · Năm 2026';
  const active=allRecords.filter(r => r.status!==4), expected=active.reduce((a,r) => a+r.amount,0);
  const extra=[['Giá trị TB/booking',money(Math.round(expected/active.length))],['Tỷ lệ xác nhận',number((c.total-c.counts[0]-c.counts[4])/c.total*100)+'%'],['Chưa phân công',`${c.counts[0]} đơn`],['Khách quay lại',selectedMonth==='2026-11'?'20%':selectedMonth==='2026-10'?'16,7%':'12,5%'],['Dự thu hiệu lực',money(expected)]];
  $('#extra-grid').innerHTML=extra.map(([label,value])=>`<div><span>${label}</span><strong>${value}</strong></div>`).join('');
  renderChart();renderDonut();renderBookings();renderTours();renderPopularTours();
}
// Monotone cubic interpolation passes through each value and stays within its
// neighboring values, so smoothing does not invent negative revenue or peaks.
function smoothChartPath(points) {
  if(!points.length) return '';
  const pointString=point=>`${point.x.toFixed(2)},${point.y.toFixed(2)}`;
  let path=`M${pointString(points[0])}`;
  if(points.length===1) return path;
  const slopes=points.slice(1).map((point,i)=>(point.y-points[i].y)/(point.x-points[i].x));
  const tangents=points.map((_,i)=>{
    if(i===0) return slopes[0];
    if(i===points.length-1) return slopes[i-1];
    const before=slopes[i-1],after=slopes[i];
    return before*after>0?2*before*after/(before+after):0;
  });
  for(let i=1;i<points.length;i++) {
    const previous=points[i-1],current=points[i],step=(current.x-previous.x)/3;
    path+=` C${pointString({x:previous.x+step,y:previous.y+tangents[i-1]*step})} ${pointString({x:current.x-step,y:current.y-tangents[i]*step})} ${pointString(current)}`;
  }
  return path;
}
function renderChart() {
  const c=monthConfig[selectedMonth], dailyLimit=c.month===12?3:c.days, values=chartMode==='daily'?monthData.values.slice(0,dailyLimit):annualRevenue, guests=chartMode==='daily'?monthData.guests.slice(0,dailyLimit):annualGuests;
  $('#chart-total').textContent=money(values.reduce((a,b)=>a+b,0));$('#chart-total-label').textContent=chartMode==='daily'?'Tổng doanh thu tháng':'Tổng doanh thu năm';
  $('#chart-period').textContent=chartMode==='daily'?`Theo ngày · 01–${String(dailyLimit).padStart(2,'0')}/${c.month}/2026`:'Theo tháng · Năm 2026 (đến 03/12)';
  const W=720,H=255,left=51,right=36,top=18,bottom=34,plotW=W-left-right,plotH=H-top-bottom;
  const max=Math.ceil(Math.max(...values)/2000000)*2000000||2000000, maxGuests=Math.max(4,Math.ceil(Math.max(...guests)/4)*4);
  const x=i=>left+i/(values.length-1)*plotW,y=v=>top+plotH-v/max*plotH,yg=v=>top+plotH-v/maxGuests*plotH;
  const revenueColor='#1295c9',guestColor='#e8b52e';
  const path=smoothChartPath(values.map((v,i)=>({x:x(i),y:y(v)})));
  const guestPath=smoothChartPath(guests.map((v,i)=>({x:x(i),y:yg(v)})));
  let markup=`<svg class="revenue-svg" viewBox="0 0 ${W} ${H}" role="img" aria-labelledby="revenue-chart-title revenue-chart-desc"><title id="revenue-chart-title">Doanh thu và lượt khách ${chartMode==='daily'?'tháng '+c.month:'năm'} 2026</title><desc id="revenue-chart-desc">Đường xanh: doanh thu (triệu đồng), trục trái. Đường vàng: lượt khách, trục phải. Chọn Xem số liệu để đọc bảng dữ liệu đầy đủ.</desc>`;
  for(let i=0;i<=4;i++){const yy=top+plotH/4*i;markup+=`<line x1="${left}" x2="${W-right}" y1="${yy}" y2="${yy}" stroke="#edf0f4"/><text x="${left-10}" y="${yy+4}" text-anchor="end">${number(max*(1-i/4)/1e6)}tr</text><text x="${W-right+10}" y="${yy+4}">${number(maxGuests*(1-i/4))}</text>`;}
  const labelIndices=chartMode==='daily'?(values.length<7?values.map((_,i)=>i):[0,4,9,14,19,24,values.length-1]):[0,1,2,3,4,5,6,7,8,9,10,11];
  labelIndices.forEach(i=>{markup+=`<text x="${x(i)}" y="${H-10}" text-anchor="middle">${chartMode==='daily'?String(i+1).padStart(2,'0'):'T'+(i+1)}</text>`;});
  if(showRevenue) markup+=`<path class="revenue-series" d="${path}" fill="none" stroke="${revenueColor}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>`;
  if(showGuests) markup+=`<path class="guest-series" d="${guestPath}" fill="none" stroke="${guestColor}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>`;
  values.forEach((v,i)=>{const date=chartMode==='daily'?`${String(i+1).padStart(2,'0')}/${c.month}/2026`:`Tháng ${i+1}/2026`;markup+=`<g class="chart-point" data-point="${i}" tabindex="0" role="button" aria-label="${date}, doanh thu ${money(v)}, ${guests[i]} khách"><rect x="${x(i)-plotW/values.length/2}" y="${top}" width="${plotW/values.length}" height="${plotH}" fill="transparent"/>${showRevenue?`<circle cx="${x(i)}" cy="${y(v)}" r="3.2" fill="${revenueColor}" style="--series-color:${revenueColor}"/>`:''}${showGuests?`<circle cx="${x(i)}" cy="${yg(guests[i])}" r="3.2" fill="${guestColor}" style="--series-color:${guestColor}"/>`:''}</g>`;});
  markup+='</svg><div class="chart-tooltip" id="chart-tooltip" hidden></div>';
  $('#revenue-chart').innerHTML=markup;
  $$('.chart-point').forEach(point=>{
    function show(){const i=Number(point.dataset.point),date=chartMode==='daily'?`Ngày ${i+1}/${c.month}/2026`:`Tháng ${i+1}/2026`;const tip=$('#chart-tooltip');tip.innerHTML=`${date}<strong>${money(values[i])}</strong>${guests[i]} lượt khách`;tip.hidden=false;tip.style.left=`${Math.max(17,Math.min(83,x(i)/W*100))}%`;tip.style.top=`${Math.max(90, (showRevenue?y(values[i]):yg(guests[i]))/H*$('#revenue-chart').clientHeight)}px`;}
    point.addEventListener('pointerenter',show);point.addEventListener('focus',show);point.addEventListener('click',show);
    point.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();show();}});
    point.addEventListener('pointerleave',()=>$('#chart-tooltip').hidden=true);point.addEventListener('blur',()=>$('#chart-tooltip').hidden=true);
  });
}
function renderDonut() {
  const c=monthConfig[selectedMonth],radius=83,circ=2*Math.PI*radius;let offset=0;
  $('#status-chart').innerHTML=`<title>Trạng thái ${c.total} booking tháng ${c.month}/2026</title><circle cx="110" cy="110" r="${radius}" fill="none" stroke="#f3eff8" stroke-width="19"/>`+c.counts.map((n,i)=>{const length=n/c.total*circ;const segment=n?`<circle class="donut-segment" cx="110" cy="110" r="${radius}" fill="none" stroke="${statuses[i].color}" stroke-width="19" stroke-dasharray="${Math.max(0,length-5)} ${circ-Math.max(0,length-5)}" stroke-dashoffset="${-offset}" tabindex="0" role="button" aria-label="${statuses[i].name}: ${n} đơn. Xem danh sách" data-status="${i}"/>`:'';offset+=length;return segment;}).join('');
  $('#status-legend').innerHTML=c.counts.map((n,i)=>`<button class="status-row" data-status="${i}" aria-label="Xem ${n} booking ${statuses[i].name.toLowerCase()}"><span class="dot" style="background:${statuses[i].color}"></span><span>${statuses[i].name}</span><strong>${n}</strong><span class="percent">${number(n/c.total*100)}%</span></button>`).join('');
  $$('[data-status]').forEach(el=>{el.addEventListener('click',()=>showBookingList(statuses[Number(el.dataset.status)].name,Number(el.dataset.status)));el.addEventListener('keydown',e=>{if(el.tagName.toLowerCase()==='circle'&&(e.key==='Enter'||e.key===' ')){e.preventDefault();el.dispatchEvent(new MouseEvent('click'));}});});
}
function filteredBookings() {
  const query=$('#booking-search').value.toLocaleLowerCase('vi-VN');
  return allRecords.filter(r=>(bookingFilter==='all'||bookingFilter==='pending'&&r.status===0||bookingFilter==='upcoming'&&r.upcoming)&&(statusFilter===null||r.status===statusFilter)&&(!query||`${r.name} MT${r.id} ${tours[r.tour].name}`.toLocaleLowerCase('vi-VN').includes(query)));
}
function renderBookings() {
  const rows=filteredBookings();page=Math.min(page,Math.max(1,Math.ceil(rows.length/pageSize)));
  const visible=rows.slice((page-1)*pageSize,page*pageSize);
  $('#bookings-body').innerHTML=visible.length?visible.map(r=>`<tr><td><div class="customer"><span class="avatar" style="--avatar-bg:${tours[r.tour].bg};--avatar-color:${tours[r.tour].ink}">${r.name.split(' ').slice(-2).map(x=>x[0]).join('')}</span><span><strong>${r.name}</strong><small>#MT${r.id} · ${r.created}</small></span></div></td><td class="tour-cell">${tours[r.tour].short}<small>${r.guests} khách · ${r.start}</small></td><td class="money-cell">${money(r.amount)}</td><td>${statusBadge(r.status)}</td><td><button class="icon-button" data-booking="${r.id}" aria-label="Chi tiết booking MT${r.id}">${icon('chevron')}</button></td></tr>`).join(''):`<tr><td colspan="5" class="empty-row">${icon('check')}<br>${bookingFilter==='pending'?'Tất cả booking đã được xử lý.':'Không có booking phù hợp.'}</td></tr>`;
  $('#booking-results').textContent=rows.length?`Hiển thị ${(page-1)*pageSize+1}–${Math.min(page*pageSize,rows.length)} trong ${rows.length} booking`:'0 booking';
  $('#prev-page').disabled=page===1;$('#next-page').disabled=page*pageSize>=rows.length;$('#page-number').textContent=page;
  $$('[data-booking]',$('#bookings-body')).forEach(button=>button.addEventListener('click',()=>bookingDetails(Number(button.dataset.booking))));
}
function bookingDetails(id) {
  const r=allRecords.find(x=>x.id===id);if(!r)return;
  openRecord(`Chi tiết đặt tour · #MT${r.id}`,`<div class="dialog-note">Dữ liệu minh họa · Tháng ${monthConfig[selectedMonth].month}/2026</div>${statusBadge(r.status)}<dl class="dialog-data"><div><dt>Khách hàng</dt><dd>${r.name}</dd></div><div><dt>Ngày đặt</dt><dd>${r.created}</dd></div><div><dt>Hành trình</dt><dd>${tours[r.tour].name}</dd></div><div><dt>Khởi hành</dt><dd>${r.start}</dd></div><div><dt>Số khách</dt><dd>${r.guests} khách</dd></div><div><dt>Tổng giá trị</dt><dd>${money(r.amount)}</dd></div></dl><p>Thông tin hành khách, phân công nhân viên, thanh toán, lịch sử trạng thái và xuất PDF được giữ trong màn hình nghiệp vụ hiện tại khi tích hợp.</p><div class="dialog-actions">${pageRouteLink('Xem danh sách đặt tour','bookings')}</div>`,{view:'booking',parameters:{id:r.id}});
}
function tourStatistics() {
  return [...tours,...addedTours].map((tour,i)=>({...tour,i,records:allRecords.filter(r=>r.tour===i&&r.status!==4)})).map(t=>({...t,bookings:t.records.length,guests:t.records.reduce((sum,r)=>sum+r.guests,0),bookingValue:t.records.reduce((sum,r)=>sum+r.amount,0),revenue:t.records.filter(r=>[2,3].includes(r.status)).reduce((sum,r)=>sum+r.amount,0)}));
}
function showTourDetails(tourIndex) {
  const t=tourStatistics().find(t=>t.i===tourIndex);if(!t)return;
  openRecord(t.name,`<div class="dialog-note">Số liệu minh họa · Tháng ${monthConfig[selectedMonth].month}/2026 · Không tính đơn đã hủy</div><dl class="dialog-data"><div><dt>Thời lượng / Địa điểm</dt><dd>${escapeHtml(t.meta)}</dd></div><div><dt>Booking hiệu lực</dt><dd>${t.bookings} đơn</dd></div><div><dt>Số khách</dt><dd>${t.guests} khách</dd></div><div><dt>Giá trị booking</dt><dd>${money(t.bookingValue)}</dd></div><div><dt>Doanh thu đã thanh toán / hoàn tất</dt><dd>${money(t.revenue)}</dd></div><div><dt>Chức năng được giữ</dt><dd>Lịch khởi hành, nhân sự, chỉnh sửa tour</dd></div></dl><div class="dialog-actions">${pageRouteLink('Xem booking của tour','bookings',{b_tour_id:t.i},'button primary')}</div>`,{view:'tour',parameters:{id:t.i}});
}
function renderTours() {
  const groups=tourStatistics();
  groups.sort((a,b)=>rankMode==='bookings'?b.bookings-a.bookings:b.revenue-a.revenue);
  $('#top-tours').innerHTML=groups.map(t=>`<button class="top-tour" data-tour="${t.i}"><span class="tour-art" style="--art-bg:${t.bg};--art-ink:${t.ink}">${icon(t.icon)}</span><span class="tour-info"><strong>${t.short}</strong><small>${t.meta}</small></span><span class="tour-ranking">${rankMode==='bookings'?t.bookings+' đơn':number(t.revenue/1e6)+'tr'}<small>${rankMode==='bookings'?number(t.revenue/1e6)+'tr doanh thu':t.bookings+' lượt đặt'}</small></span></button>`).join('');
  $$('[data-tour]',$('#top-tours')).forEach(b=>b.addEventListener('click',()=>showTourDetails(Number(b.dataset.tour))));
}
function renderPopularTours() {
  const ranked=tourStatistics().filter(t=>t.bookings>0).sort((a,b)=>b.bookings-a.bookings||b.bookingValue-a.bookingValue||a.i-b.i).slice(0,5);
  $('#popular-tours-period').textContent=`Tháng ${monthConfig[selectedMonth].month}/2026 · Xếp hạng theo số đơn đặt tour`;
  $('#popular-tours-body').innerHTML=ranked.length?ranked.map(t=>`<tr><th scope="row"><button class="popular-tour-link" data-popular-tour="${t.i}">${escapeHtml(t.name)}</button><span class="popular-tour-meta">${t.guests} khách <span aria-hidden="true">·</span> ${money(t.bookingValue)}</span></th><td class="popular-guests-column">${number(t.guests)} khách</td><td class="popular-value-column">${money(t.bookingValue)}</td><td><span class="popular-order-badge">${t.bookings} đơn</span></td></tr>`).join(''):'<tr><td colspan="4" class="empty-row">Chưa có tour được đặt trong tháng này.</td></tr>';
  $$('[data-popular-tour]').forEach(b=>b.addEventListener('click',()=>showTourDetails(Number(b.dataset.popularTour))));
}
$('#month-select').addEventListener('change',e=>{selectedMonth=e.target.value;page=1;bookingFilter='all';statusFilter=null;$('#booking-search').value='';setFilterButtons();renderDashboard();updateDemoRoute('dashboard');});
$$('[data-mode]').forEach(b=>b.addEventListener('click',()=>{chartMode=b.dataset.mode;$$('[data-mode]').forEach(x=>{x.classList.toggle('selected',x===b);x.setAttribute('aria-pressed',x===b);});renderChart();}));
for(const [id,key] of [['revenue-toggle','revenue'],['guests-toggle','guests']]) $('#'+id).addEventListener('click',()=>{if(key==='revenue'){if(showRevenue&&!showGuests)return toast('Giữ ít nhất một chỉ số trên biểu đồ.');showRevenue=!showRevenue;$('#'+id).setAttribute('aria-pressed',showRevenue);}else{if(showGuests&&!showRevenue)return toast('Giữ ít nhất một chỉ số trên biểu đồ.');showGuests=!showGuests;$('#'+id).setAttribute('aria-pressed',showGuests);}renderChart();});
function setFilterButtons(){$$('[data-filter]').forEach(x=>{x.classList.toggle('selected',x.dataset.filter===bookingFilter);x.setAttribute('aria-pressed',x.dataset.filter===bookingFilter);});}
$$('[data-filter]').forEach(b=>b.addEventListener('click',()=>{bookingFilter=b.dataset.filter;statusFilter=null;page=1;setFilterButtons();renderBookings();}));
$('#booking-search').addEventListener('input',()=>{page=1;renderBookings();});
$('#prev-page').addEventListener('click',()=>{page--;renderBookings();});$('#next-page').addEventListener('click',()=>{page++;renderBookings();});
$$('[data-rank]').forEach(b=>b.addEventListener('click',()=>{rankMode=b.dataset.rank;$$('[data-rank]').forEach(x=>{x.classList.toggle('selected',x===b);x.setAttribute('aria-pressed',x===b);});renderTours();}));
$('#all-bookings').addEventListener('click',()=>showBookingList('Tất cả booking'));$('#bookings-stat').addEventListener('click',()=>showBookingList('Tất cả booking'));$('#pending-stat').addEventListener('click',()=>showBookingList('Booking cần xử lý',0));
$('#upcoming-stat').addEventListener('click',showUpcoming);$('#revenue-stat').addEventListener('click',()=>showChartData('month'));$('#chart-data').addEventListener('click',()=>showChartData(chartMode==='monthly'?'year':'month'));
$('#add-tour').addEventListener('click',addTour);$('#manage-tours').addEventListener('click',()=>showTours());
$('#view-popular-tours').addEventListener('click',()=>showTours());
$('#notifications').addEventListener('click',()=>toggleTopbarMenu('notifications'));
$('#profile').addEventListener('click',()=>toggleTopbarMenu('profile'));
$('#design-notes').addEventListener('click',showDesignNotes);
hydrateIcons();initDemoNavigation();
