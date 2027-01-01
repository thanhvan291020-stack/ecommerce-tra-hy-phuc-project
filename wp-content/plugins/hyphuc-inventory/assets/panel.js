
const data=JSON.parse(document.getElementById('inventory').textContent)
const {today,items,recipes,lots,logs,daily}=data
const $=s=>document.querySelector(s),D=$('#modal'),root=$('#screen'),esc=s=>String(s).replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;'),fmt=n=>Number(n.toFixed(3)).toLocaleString('vi-VN'),day=n=>new Date(Date.parse(today)+86400000*n).toISOString().slice(0,10),date=s=>s?s.split('-').reverse().join('/'):'Chưa có hạn'
function applyBrand(brand){
 const root=document.documentElement
 const rgb=brand.primary.slice(1).replace(/^(.)(.)(.)$/, "$1$1$2$2$3$3").match(/../g).map(x=>parseInt(x,16))
 if(rgb[0]*.299+rgb[1]*.587+rgb[2]*.114>155)root.style.setProperty("--ink","color-mix(in srgb,var(--primary) 32%,#24130c)")
 root.style.setProperty('--primary',brand.primary)
 root.style.setProperty('--accent',brand.accent)
 const urls=[...brand.logos]
 const home=new URL(brand.home)
 const local=/^(localhost|127\.0\.0\.1|\[::1\])$/.test(home.hostname)
 let checked=false
 async function nextLogo(){
  while(urls.length){
   let url
   try{url=new URL(urls.shift(),home)}catch{continue}
   if(!/^https?:$/.test(url.protocol)||(local && url.origin!==home.origin))continue
   const img=new Image()
   img.alt='Trà Hỷ Phúc'
   img.onload=()=>document.querySelectorAll('.hp-logo').forEach(el=>el.replaceChildren(img.cloneNode()))
   img.onerror=nextLogo
   img.src=url.href
   return
  }
  if(checked||home.origin!==window.parent.location.origin)return
  checked=true
  try{
   const res=await fetch(home,{redirect:'error',credentials:'omit'})
   if(!res.ok)return
   const tpl=document.createElement('template')
   tpl.innerHTML=await res.text()
   const logo=tpl.content.querySelector('#logo img.header_logo,#logo img:not(.header-logo-dark),img.custom-logo')
   if(logo){urls.push(logo.getAttribute('data-src')||logo.getAttribute('src'));nextLogo()}
  }catch{}
 }
 nextLogo()
}
if(data.brand)applyBrand(data.brand)

$('#staff').textContent=data.user
const paths=['M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z','M3 7l9-5 9 5v10l-9 5-9-5z M3 7l9 5 9-5M12 12v10M8 5l9 5','M4 7h16l-2 15H6z M2 7h20M13 7l2-5h5M6 13q3-3 6 0t6 0','M4 21V4M4 21h17M9 16V9M14 16V4M19 16v-5','M12 3L2 21h20z M12 10v4m0 3v.2','M3 5h18v16H3z M3 10h18 M8 3v4M16 3v4M12 13v4h3']
const icon=i=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"><path d="'+paths[i]+'"/></svg>',btn=(t,f,c='')=>'<button type="button" class="'+c+'" onclick="'+f+'">'+t+'</button>',pill=(t,c='')=>'<span class="pill '+c+'">'+t+'</span>',table=(h,rs)=>'<div class=scroll><table><thead><tr>'+h.split('|').map(x=>'<th>'+x+'</th>').join('')+'</tr></thead><tbody>'+(rs.map(r=>'<tr>'+r.map(v=>'<td>'+v+'</td>').join('')+'</tr>').join('')||'<tr><td colspan=10>Không có dữ liệu phù hợp.</td></tr>')+'</tbody></table></div>'
let dishKey='',chosen='',trendId='',windowDays=14
try{windowDays=[7,14,30].includes(+localStorage.hpiExpiry)?+localStorage.hpiExpiry:14}catch{}
function setWindow(n){windowDays=n;try{localStorage.hpiExpiry=n}catch{}draw()}
function addMenu(){
 popup('Thêm và nhập kho','<div class=entries>'+btn('Nhập một lô · Nguyên liệu đã có','receive()','prime')+btn('Tạo nguyên liệu mới','edit()')+btn('Nhập nhiều lô','bulk()')+btn('Nhập từ Excel','excel()')+'</div>')
}
function inventoryTools(){
 const selector=(label,options,value,action)=>'<select aria-label="'+label+'" onchange="'+action+'">'+options.map(([key,text])=>'<option value="'+key+'" '+(String(key)===String(value)?'selected':'')+'>'+esc(text)+'</option>').join('')+'</select>'
 const pick=(id,action)=>selector('Nguyên liệu',[['','Tất cả nguyên liệu'],...items.filter(v=>!v.deleted).map(v=>[v.i,v.name+' · '+v.sku])],id,action)
 if(page===3&&tab===1)return pick(trendId,'trendId=this.value;results()')
 let html='<select aria-label="Nhóm" onchange="groupKey=this.value;results()"><option value="">Tất cả nhóm</option>'+opts(groups(),groupKey)+'</select>'
 if(tab===0)html+=selector('Sắp xếp',['Tên A → Z','Tên Z → A','Tạo mới nhất','Tạo cũ nhất','Nhập kho gần nhất'].map((v,i)=>[i,v]),order,'order=+this.value;results()')+btn('Quản lý danh mục','allIngredients()','tiny')
 return html+btn('Xóa lọc','go(1,tab)','tiny')
}
function lotInfo(v){
 const list=lots.filter(l=>l.i===v.i)
 return btn(list.length+' lô · '+unit(v,list.reduce((n,l)=>n+l.q,0)),'showLots('+v.i+')','tiny')
}
function showLots(i){
 const v=items[i],list=lots.filter(l=>l.i===i)
 popup(v.name+' · '+v.sku,'<p>Tồn dùng được <b>'+unit(v,qty(i))+'</b>. Kho loại trừ phần đã giữ chỗ, lô chưa đến ngày nhập và lô hết hạn hoặc thiếu hạn.</p>'+table('Lần nhập|Mã lô|Tồn lô|Ngày nhập|Hạn dùng|Trạng thái',list.map(l=>['#'+l.id,esc(l.code),unit(v,l.q),date(l.start),date(l.exp),!l.q?'Đã dùng hết':l.start>today?'Chưa đến ngày nhập':expiry(l)]))+'<footer>'+btn('Xem trong Lô hàng','go(1,1);chosen=String('+i+');draw()','prime')+'</footer>')
}
function usageBar(total,peak){
 const ratio=peak?Math.min(1,total/peak):0
 const label=ratio===1?'5':!ratio?'0':ratio<.02?'&lt;0,1':ratio>.98?'&gt;4,9':fmt(Math.round(ratio*50)/10)
 return '<div class="usageScale"><div class="usageTrack" aria-hidden="true"><i style="width:'+ratio*100+'%"></i></div><strong>'+label+'/5</strong></div>'
}
function historyFrame(){
 const f=$('#ledger')
 f.onload=()=>{
 const doc=f.contentDocument
 if(!doc?.head)return
 const css=doc.createElement('style')
 css.textContent='#wpadminbar,#adminmenumain,#wpfooter,#screen-meta-links,.hpr h1{display:none!important}html{padding-top:0!important}#wpcontent{margin-left:0!important;padding:0}.hpr-box{overflow:auto}'
 doc.head.append(css)
 }
 f.src=data.admin+'?page=hpi-history'
}
function exportLedger(){
 const t=$('#ledger').contentDocument.querySelector('.hpr-box table')
 if(t)downloadReport(t)
}
const qty=i=>items[i]?.deleted?0:items[i]?.available||0,low=v=>qty(v.i)<v.min||!qty(v.i),soon=l=>l.q&&l.exp>=today&&l.exp<=day(windowDays),risk=l=>l.q&&l.exp<=day(windowDays),status=v=>!qty(v.i)?pill('Hết hàng','red'):low(v)?pill('Sắp hết','gold'):pill('Đủ hàng'),title=v=>esc(v.name)+'<small>'+esc(v.sku)+'</small>',unit=(v,n)=>fmt(n)+' '+esc(v.unit),portion=([i,n,a],s)=>s===1?n:Math.round(1000*(a?.pieces?Math.ceil(a.amount*s)*a.grams/a.pieces:n*s))/1000,cap=(r,s=1)=>r.caps[[1,1.25,1.5].indexOf(s)],warn=n=>n? n<10?pill('Cần nhập thêm','gold'):pill('Đủ nguyên liệu'):pill('Hết nguyên liệu','red')
let page=data.page,tab=data.tab||0,days=7,query='',filter='',size=1
const names=['Bảng điều khiển' ,'Quản lý kho','Công thức pha chế','Báo cáo & lịch sử'],sub=['Tình hình kho ngày '+date(today),'Theo dõi nguyên liệu và từng lô hàng.','Chọn món để xem định lượng và nguyên liệu giới hạn.','Theo dõi biến động kho theo thời gian.'],range=()=>'<select aria-label="Khoảng thời gian" onchange="days=+this.value;draw()">'+[1,7,30].map(n=>'<option value="'+n+'" '+(days==n?'selected':'')+'>'+(n===1?'Hôm nay':n+' ngày qua')+'</option>').join('')+'</select>',tabs=arr=>'<div class=tabs>'+arr.map((x,i)=>btn(x,'go('+page+','+i+')',tab==i?'on':'')).join('')+'</div>'
function go(p,t=0){dishKey=chosen=trendId=groupKey='';order=0;page=p;tab=t;query=filter='';D.close();draw();scrollTo(0,0)}
function draw(){
$('nav').innerHTML=names.map((x,i)=>btn(icon(i)+['Bảng điều khiển','Quản lý kho','Công thức','Báo cáo'][i],'go('+i+')',page===i?'on':'')).join('')
$('.crumb').textContent=' / '+names[page]
root.innerHTML='<div class=head><div><h1>'+names[page]+'</h1><p>'+sub[page]+'</p></div><div class=actions>'+[btn('＋ Nhập kho','receive()','prime'),btn('＋ Thêm và nhập kho ▾','addMenu()','prime'),btn('＋ Tạo công thức','recipeEdit()','prime'),tab===2?btn('↓ CSV trang này','exportLedger()','prime'):range()+btn('↓ Xuất CSV','downloadReport()','prime')][page]+'</div></div>'+[home,stock,menu,report][page]()
if(page)results()
if(!page&&!items.length)root.querySelector('.head').insertAdjacentHTML('afterend','<section class="box line"><b>Kho chưa có nguyên liệu</b>'+btn('Thêm nguyên liệu','edit()','prime')+btn('Nhập Excel','excel()')+'</section>')
}

let period=0
const periods=['Ngày','Tháng','Năm','Quý']
function periodButtons(){
return '<div class=periods role=group aria-label="Kỳ thống kê">'+periods.map((name,i)=>'<button type=button aria-pressed="'+(i===period)+'" onclick="period='+i+';draw()">'+name+'</button>').join('')+'</div><small>'+['7 ngày gần nhất','6 tháng gần nhất','5 năm gần nhất','4 quý gần nhất'][period]+' · Lượt giao dịch đến '+date(today)+'</small>'
}
function periodRows(){
const now=new Date(today),year=now.getUTCFullYear(),month=now.getUTCMonth(),count=[7,6,5,4][period]
const start=i=>period===0?i:(Date.UTC(year+(period===2?i:0),period===2?0:period===3?3*(Math.floor(month/3)+i):month+i,1)-now.getTime())/86400000
return Array.from({length:count},(_,j)=>{
const i=j-count+1,a=start(i),b=Math.min(0,start(i+1)-1),d=new Date(day(a)),m=d.getUTCMonth()+1
const label=[date(day(a)).slice(0,5),'T'+m,d.getUTCFullYear(),'Q'+Math.ceil(m/3)][period]
let rows=daily.filter(l=>l.d>=day(a)&&l.d<=day(b))
return [label,rows.reduce((n,l)=>n+l.incoming,0),rows.reduce((n,l)=>n+l.outgoing,0),a,b]
})
}
function home(){

let active=items.filter(v=>!v.deleted),waiting=active.filter(low).sort((a,b)=>qty(a.i)-qty(b.i)),urgent=lots.filter(risk),empty=active.filter(v=>!qty(v.i)).length,c=[active.length-waiting.length,waiting.length-empty,empty],colors=['#21795b','#efb663','#cc6553'],activity=periodRows()
let max=Math.ceil(Math.max(...activity.flatMap(v=>v.slice(1,3)))/4)*4||4
return '<div class=stats>'+[['Nguyên liệu',active.length,'Loại đang quản lý',1,'','go(1)'],['Công thức',recipes.length,'Món đã thiết lập',2,'blue','go(2)'],['Cần nhập thêm',waiting.length,empty+' loại đã hết',4,'red','go(1,3)'],['Sắp hết hạn',lots.filter(soon).length,'Trong '+windowDays+' ngày tới',5,'gold','go(1,2)']].map(([t,n,d,i,k,f])=>btn('<div class=row><span class="ic '+k+'">'+icon(i)+'</span>'+t+'</div><b>'+n+'</b><small>'+d+'</small>',f,'stat')).join('')+'</div><div class=pair><section class=box><div class=line><h2>Hoạt động nhập xuất</h2><div class=row><span class=key><i class=dot></i>Nhập</span><span class=key><i class=dot style="background:var(--gold)"></i>Xuất</span></div></div>'+periodButtons()+'<div class=chart>'+[0,1,2,3,4].map(n=>'<div class=axis style="bottom:'+25*n+'%"><span>'+n*max/4+'</span></div>').join('')+activity.map(([d,x,y,a,b])=>btn('<i style="height:'+100*x/max+'%"></i><i style="height:'+100*y/max+'%"></i><small>'+d+'</small>',"popup('"+date(day(a))+(a===b?'':' – '+date(day(b)))+"','<p>"+x+" lượt nhập · "+y+" lượt xuất</p>')",'bar')).join('')+'</div></section><section class=box><h2>Tình trạng nguyên liệu</h2><div class=donut style="background:conic-gradient(#21795b 0 '+100*c[0]/Math.max(1,active.length)+'%,#efb663 0 '+100*(1-c[2]/Math.max(1,active.length))+'%,#cc6553 0)"><div><b>'+active.length+'</b><small>Nguyên liệu</small></div></div><div class=legend>'+c.map((n,i)=>btn('<b>'+n+'</b><div class=key><i class=dot style="background:'+colors[i]+'"></i>'+['Đủ hàng','Sắp hết','Hết hàng'][i]+'</div>','byStatus('+i+')')).join('')+'</div></section></div><div class=pair><section class=box><div class=line><h2>Cần xử lý</h2>'+btn('Xem kho →','go(1)','link')+'</div>'+table('Nguyên liệu|Tồn dùng được|Trạng thái|Thao tác',waiting.slice(0,4).map(v=>[title(v),unit(v,qty(v.i)),status(v),btn('Nhập thêm','receive('+v.i+')','link')]).concat(urgent.sort((a,b)=>a.exp.localeCompare(b.exp)).slice(0,2).map(l=>[title(items[l.i]),unit(items[l.i],qty(l.i)),expiry(l),btn('Xem lô','lotEdit('+lots.indexOf(l)+')','link')])))+'</section><section class=box><div class=line><h2>Món còn ít nhất</h2>'+sizeView()+'</section></div>' 
}
const expiry=l=>!l.exp?pill('Thiếu hạn','red'):l.exp<today?pill('Quá hạn','red'):soon(l)?pill(l.exp==today?'Hết hạn hôm nay':'Còn '+Math.round((Date.parse(l.exp)-Date.parse(today))/86400000)+' ngày','gold'):pill('Còn hạn'),norm=s=>s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replaceAll('đ','d'),match=s=>norm(s).includes(norm(query)),options=(arr,k)=>arr.map((x,i)=>'<option value="'+i+'" '+(i==k?'selected':'')+'>'+esc(x)+'</option>').join('')
function lotToolbar(status){
 const count=[filter,groupKey,chosen,dishKey].filter(x=>x!=='').length
 const field=(name,body)=>'<label>'+name+'<select>'+body+'</select></label>'
 const list=(arr,key,all)=>'<option value="">'+all+'</option>'+arr.map(([id,name])=>'<option value="'+id+'" '+(String(id)===key?'selected':'')+'>'+esc(name)+'</option>').join('')
 const glass='<svg viewBox="0 0 24 24"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>'
 const sliders='<svg viewBox="0 0 24 24"><path d="M3 7h4m5 0h9M3 17h9m5 0h4"/><circle cx="9.5" cy="7" r="2.5"/><circle cx="14.5" cy="17" r="2.5"/></svg>'
 return '<div class="lotbar"><label class="lotfind">'+glass+'<input aria-label="Tìm tên hoặc mã lô" type="search" placeholder="Tìm tên, mã nguyên liệu hoặc mã lô…" value="'+esc(query)+'" oninput="query=this.value;results();updateLotBar()"></label>'+
 '<select class="lotlimit" aria-label="Ngưỡng cảnh báo" onchange="setWindow(+this.value)">'+[7,14,30].map(n=>'<option value="'+n+'" '+(windowDays===n?'selected':'')+'>Cảnh báo '+n+' ngày</option>').join('')+'</select>'+
 '<button type="button" id="lotToggle" aria-expanded="false" aria-controls="lotFilters" onclick="toggleLots()">'+sliders+'Bộ lọc<b id="lotCount" '+(!count?'hidden':'')+'>'+count+'</b></button>'+
 '<button type="button" id="lotClear" '+(!query&&!count?'hidden':'')+' onclick="go(1,tab)">Xóa lọc</button></div>'+
 '<div id="lotFilters" hidden onchange="applyLots()">'+field('Trạng thái',list(status.map((s,i)=>[i,s]),filter,'Tất cả trạng thái'))+
 field('Nhóm nguyên liệu','<option value="">Tất cả nhóm</option>'+opts(groups(),groupKey))+
 field('Nguyên liệu',list(items.filter(v=>!v.deleted).map(v=>[v.i,v.name+' · '+v.sku]),chosen,'Tất cả nguyên liệu'))+
 (tab===2?field('Món sử dụng',list(recipes.map((r,i)=>[i,r.name]),dishKey,'Tất cả món')):'')+'</div><div id="results"></div>'
}
function toggleLots(){
 const box=$('#lotFilters')
 box.hidden=!box.hidden
 $('#lotToggle').setAttribute('aria-expanded',String(!box.hidden))
}
function updateLotBar(){
 const n=[filter,groupKey,chosen,dishKey].filter(x=>x!=='').length
 $('#lotCount').textContent=n
 $('#lotCount').hidden=!n
 $('#lotClear').hidden=!n&&!query
}
function applyLots(){
 const fields=Array.from(document.querySelectorAll('#lotFilters select'),s=>s.value)
 filter=fields[0];groupKey=fields[1];chosen=fields[2];dishKey=fields[3]||''
 updateLotBar();results()
}
function search(placeholder,arr=[]){if(page===1&&(tab===1||tab===2))return lotToolbar(arr);return '<div class=tools><input type=search value="'+esc(query)+'" placeholder="'+placeholder+'" oninput="query=this.value;results()">'+(arr.length?'<select aria-label="Lọc" onchange="filter=this.value;results()"><option value="">Tất cả</option>'+options(arr,filter===''?-1:filter)+'</select>':'')+extras()+'</div><div id=results></div>'}
function byStatus(i){go(1);filter=String(i);draw()}
function stock(){return tabs(['Nguyên liệu','Lô hàng','Hạn sử dụng','Cần nhập thêm'])+'<section class=box>'+search('Tìm tên, mã nguyên liệu hoặc lô…',tab===2?['Quá hạn','Trong '+windowDays+' ngày','Trên '+windowDays+' ngày']:tab===0?['Đủ hàng','Sắp hết','Hết hàng'] :tab===1?['Quá hạn','Trong '+windowDays+' ngày','Trên '+windowDays+' ngày','Đã dùng hết']:['Sắp hết','Hết hàng'])+'</section>'}
function menu(){return search('Tìm công thức…',['Đủ nguyên liệu','Cần nhập thêm','Hết nguyên liệu'])}
function report(){return tabs(['Tồn kho','Tiêu hao','Lịch sử','Đề xuất nhập'])+'<section class=box><p style="margin-bottom:15px">'+['Số lượng theo đơn vị sử dụng của từng nguyên liệu.','5/5 là mức xuất cao nhất trong kỳ giữa các nguyên liệu cùng đơn vị. Tổng xuất chưa trừ lượng hoàn kho.','','Dự trữ 3 ngày, riêng trà khô 14 ngày. Làm tròn lên theo bao bì.'][tab]+'</p>'+search('Tìm kiếm…',tab===2?['Nhập kho','Xuất kho','Điều chỉnh và hoàn kho']:[])+'</section>'}
const selectedItems=()=>items.filter(v=>!v.deleted&&(!groupKey||groupKey===v.category)&&match(v.name+' '+v.sku+' '+v.category+' '+lots.filter(l=>l.i===v.i).map(l=>l.code).join(' ')))
function results(){ 
if(page===3&&tab===2){
 root.querySelector('.tools')?.remove()
 $('#results').innerHTML='<iframe id="ledger" title="Lịch sử kho"></iframe>'
 historyFrame();return
}
let out='',vs=selectedItems(),ok=i=>filter===''||filter==i
if(page===1){
if(tab===0){
 const last=new Map()
 for(const l of lots)last.set(l.i,Math.max(last.get(l.i)||0,l.id))
 vs.sort((a,b)=>[alpha(a,b),alpha(b,a),b.id-a.id,a.id-b.id,(last.get(b.i)||0)-(last.get(a.i)||0)][order])
}
if(tab===0||tab===3)out=table('Nguyên liệu|Nhóm|Tồn theo lô|Tồn dùng được|Trạng thái|Thao tác',vs.filter(v=>tab===3?low(v)&&ok(qty(v.i)?0:1):ok(!qty(v.i)?2:low(v)?1:0)).map(v=>[title(v),esc(v.category),lotInfo(v),unit(v,qty(v.i)),status(v),btn('Nhập','receive('+v.i+')','tiny')+' '+btn('Sửa','edit('+v.i+')','tiny')+' '+btn('Xóa','removeItem('+v.i+')','tiny danger')]))
else out=table('Nguyên liệu|Mã lô|Tồn lô|Ngày nhập|Hạn dùng|Trạng thái|',lots.filter(l=>(dishKey===""||recipes[+dishKey].parts.some(p=>p[0]===l.i))&&(chosen===""||+chosen===l.i)&&vs.includes(items[l.i])&&(tab===1?match([items[l.i].name,items[l.i].sku,items[l.i].category,l.code].join(" "))&&ok(!l.q?3:l.exp<today?0:soon(l)?1:2):l.q&&ok(l.exp<today?0:soon(l)?1:2))).sort((a,b)=>tab===2?a.exp.localeCompare(b.exp):b.start.localeCompare(a.start)).map(l=>[title(items[l.i]),esc(l.code)+'<small>Lần nhập #'+l.id+'</small>',unit(items[l.i],l.q),date(l.start),date(l.exp),l.q?expiry(l):pill("Đã dùng hết","gold"),btn('Chỉnh sửa','lotEdit('+lots.indexOf(l)+')','tiny')+' '+btn('Xóa','eraseBatch('+lots.indexOf(l)+')','tiny danger')]))
}else if(page===2){
let cards=recipes.slice().sort((a,b)=>[0,alpha(a,b),alpha(b,a),recipes.indexOf(b)-recipes.indexOf(a),recipes.indexOf(a)-recipes.indexOf(b),cap(a)-cap(b)][order]).map((r)=>!match(r.name)||!ok(!cap(r)?2:cap(r)<10?1:0)?'':btn('<img src="'+esc(r.img)+'" alt=""><h2>'+esc(r.name)+'</h2><div class=sizes>'+[1,1.25,1.5].map((s,j)=>'<span><small>'+['S','M','L'][j]+'</small>'+cap(r,s)+' ly</span>').join('')+'</div>'+warn(cap(r)),'recipe('+recipes.indexOf(r)+')','dish')).join('')
out='<div class=cards>'+(cards||'Không tìm thấy món.')+'</div>'
}else if(page===3){
let ls=logs.filter(l=>l.d>=day(1-days)),sum=(v,sign)=>ls.reduce((t,l)=>l.i===v.i&&l.n*sign>0?t+Math.abs(l.n):t,0),use=v=>ls.reduce((t,l)=>l.i===v.i&&['hpi_out','hpi_used'].includes(l.type)?t+Math.abs(l.n):t,0),balance=v=>lots.reduce((a,l)=>a+(v.i===l.i?l.q:0),0)
if(tab===0)out=table('Nguyên liệu|Đầu kỳ|Tăng|Giảm|Cuối kỳ',vs.map(v=>[title(v),...[balance(v)-sum(v,1)+sum(v,-1),sum(v,1),sum(v,-1),balance(v)].map(x=>unit(v,x))]))
if(tab===1){
 const peak=new Map(), totals=items.map(v=>Math.round(use(v)*1000)/1000)
 for(const v of items)if(!v.deleted)peak.set(v.unit,Math.max(peak.get(v.unit)||0,totals[v.i]))
 const list=vs.filter(v=>trendId===''||v.i===+trendId).sort((a,b)=>a.unit.localeCompare(b.unit)||totals[b.i]-totals[a.i])
 out=table('Nguyên liệu|Tổng xuất|Trung bình mỗi ngày|Mức tiêu hao',list.map(v=>[title(v),unit(v,totals[v.i]),unit(v,totals[v.i]/days),usageBar(totals[v.i],peak.get(v.unit))]))

}

if(tab===3)out=proposals(vs,use)
}
$('#results').innerHTML=out
}
function popup(t,html){D.classList.remove("editor");D.innerHTML='<div class=line><h2>'+esc(t)+'</h2>'+btn('✕','D.close()','tiny')+'</div>'+html;if(!D.open)D.showModal();D.scrollTop=0}
function refresh(receipt=0){
 const url=new URL(data.admin)
 url.searchParams.set('page',page?'hpi-view-'+page:'hyphuc-inventory')
 url.searchParams.set('panel_tab',tab)
if(receipt)url.searchParams.set('receipt',receipt)
 window.parent.location.href=url.href
}
function editor(label,slug,params={},ready=null){
 const url=new URL(data.admin)
 url.search=new URLSearchParams({page:'hpi-'+slug,...params})
 popup(label,'<iframe title="Biểu mẫu kho"></iframe><footer>'+btn('Đóng và cập nhật kho','refresh()','prime')+'</footer>')
 D.classList.add('editor')
 const frame=D.querySelector('iframe')
 let initial=true
 frame.onload=()=>{
  const doc=frame.contentDocument
  if(!doc?.body || doc.URL==='about:blank')return
  const style=doc.createElement('style')
  style.textContent='#wpadminbar,#adminmenumain,#wpfooter,#screen-meta-links{display:none!important}html{padding-top:0!important}#wpcontent,#wpfooter{margin-left:0!important;padding:8px}.hpi-dashboard select{appearance:auto!important;background-image:none!important}'
  doc.head.append(style)
  if(slug==='stock-in'&&!params.edit_batch)doc.querySelectorAll('.hpi-panel').forEach(box=>{if(box.querySelector('h2')?.textContent.includes('30 lô'))box.hidden=true})
  const receipt=Number(new URL(doc.URL).searchParams.get('receipt'))
  if(receipt){page=1;tab=0;refresh(receipt);return}
  if(initial&&ready)ready(doc)
  initial=false
  if(['saved','done','success','changed'].some(k=>new URL(doc.URL).searchParams.has(k)))refresh()
 }
 frame.src=url.href
}
function receive(i,n=1){
 editor('Nhập kho','stock-in',{},doc=>{
  if(!items[i])return
  const pick=doc.querySelector('#hpi-ingredient'),amount=doc.querySelector('#hpi-quantity')
  if(!pick||!amount)return
  pick.value=items[i].id
  amount.value=n
  pick.dispatchEvent(new doc.defaultView.Event('change'))
 })
}
function edit(i){editor(items[i]?'Sửa nguyên liệu':'Thêm nguyên liệu','ingredients',items[i]?{edit:items[i].id}:{})}
function recipeEdit(i){editor(recipes[i]?'Chỉnh sửa công thức':'Tạo công thức','recipes',recipes[i]?{edit:recipes[i].id}:{})}
function lotEdit(k){editor('Sửa lô hàng','stock-in',{edit_batch:lots[k].id})}
function allIngredients(){editor('Danh sách nguyên liệu','ingredients')}
function bulk(){editor('Nhập nhiều lô','bulk')}
function excel(){editor('Nhập Excel','import')}

function removeItem(i){erase('ingredient',items[i])}
function eraseBatch(k){erase('batch',lots[k])}
function delR(i){erase('recipe',recipes[i])}
function erase(kind,v){
 if(!confirm('Xác nhận xóa '+(v.name||v.code+' (#'+v.id+')')+'?'))return
 const fields=kind==='recipe'?{action:'hpi_recipe',recipe_id:v.id,remove:1,hpi_delete_token:v.token}:{action:'hpi_delete_row',kind,id:v.id,_wpnonce:v.token}
 const f=document.createElement('form')
 f.method='post'; f.action=data.post; f.target='_parent';fields.hpi_panel='1';fields.panel_tab=tab
 for(const [name,value] of Object.entries(fields)){
  const field=document.createElement('input')
  field.type='hidden';field.name=name;field.value=value;f.append(field)
 }
 document.body.append(f);f.submit()
}

function recipe(i,s=1){let r=recipes[i],min=cap(r,s)
popup(r.name,'<div class=row><img style="width:90px;border-radius:14px" src="'+esc(r.img)+'"><div><h2>Có thể pha '+min+' ly</h2>'+warn(min)+'</div></div><div class=tabs>'+[1,1.25,1.5].map((n,k)=>btn('Size '+['S','M','L'][k],'recipe('+i+','+n+')',n===s?'on':'')).join('')+'</div>'+table('Nguyên liệu|Định lượng|Số ly tối đa',r.parts.map(p=>{let [id,n,a]=p,v=items[id],m=portion(p,s),count=Math.floor(Math.round(qty(id)*1000)/Math.round(m*1000));return [esc(v.name),(a?Math.ceil(a.amount*s)+' '+({hat:'hạt',mieng:'miếng',cai:'cái'}[a.mode]||'miếng')+' ≈ ':'')+unit(v,m),count===min?pill(count+' · Giới hạn','gold'):count]}))+'<footer>'+btn('Xóa công thức','delR('+i+')','danger')+btn('Chỉnh sửa','recipeEdit('+i+')','prime')+'</footer>')}
function downloadReport(t=$('#results table')){let a=document.createElement('a');a.download='Bao-cao-kho.csv';a.href=URL.createObjectURL(new Blob(['\ufeff'+[...t.rows].map(r=>[...r.cells].map(c=>'"'+c.innerText.replaceAll('"','""').replace(/^\s*[=+@-]/,"'$&")+'"').join(',')).join('\r\n')],{type:'text/csv;charset=utf-8'}));a.click();setTimeout(()=>URL.revokeObjectURL(a.href),5000)}

let groupKey='',order=0,viewSize=0
const groups=()=>[...new Set([...items.map(v=>v.category),'Món tráng miệng'])].sort((a,b)=>a.localeCompare(b,'vi'))
const alpha=(a,b)=>a.name.localeCompare(b.name,'vi')
function opts(list,current){return list.map(x=>'<option '+(x===current?'selected':'')+'>'+esc(x)+'</option>').join('')}
function extras(){
if(page===1||(page===3&&tab===1))return inventoryTools()
let arr=page===2?['Tất cả · Mặc định','A → Z','Z → A','Mới nhất','Cũ nhất','Ít ly nhất']:page===3&&tab===3?['Ưu tiên nhập','A → Z','Z → A','Nhiều bao bì nhất','Ít ngày còn lại nhất']:null
return arr?'<select aria-label="Sắp xếp" onchange="order=this.selectedIndex;results()">'+opts(arr,arr[order])+'</select>':''}
function sizeView(){
let scales=[1,1.25,1.5],s=scales[viewSize]||1.5
return '<div class=picksize>'+['S','M','L','Tất cả'].map((n,i)=>btn(n,'viewSize='+i+';draw()',i===viewSize?'prime':'')).join('')+'</div></div>'+
recipes.slice().sort((a,b)=>cap(a,s)-cap(b,s)).slice(0,5).map(r=>'<div class="mini drink"><img alt="" src="'+esc(r.img)+'">'+btn(esc(r.name),'recipe('+recipes.indexOf(r)+','+s+')','link')+'<div class=counts>'+scales.map((x,i)=>{let n=cap(r,x);return viewSize===3||i===viewSize?btn(pill('SML'[i]+' · '+n+' ly',!n?'red':n<10?'gold':''),'recipe('+recipes.indexOf(r)+','+x+')','link'):''}).join('')+'</div></div>').join('')+(viewSize===3?'<small>Xếp theo size L. Các size dùng chung kho nguyên liệu.</small>':'')}
function proposals(vs,use){
let rows=vs.filter(v=>v.rate>0).map(v=>{
let n=use(v)/days,q=qty(v.i),left=n?q/n:Infinity,k=Math.max(0,Math.ceil((n*(v.sku.startsWith('TK')?14:3)-q)/v.rate))
return {v,q,left,k,rank:k?(!q?0:left<1?1:2):3}})
rows.sort((a,b)=>Number(!a.k)-Number(!b.k)||[a.rank-b.rank,alpha(a.v,b.v),alpha(b.v,a.v),b.k-a.k,a.left-b.left][order]||a.left-b.left||alpha(a.v,b.v))
let count=rows.filter(x=>x.k).length
return '<div class=priority><strong>'+count+' nguyên liệu cần ưu tiên nhập</strong><small>Các dòng tô màu luôn nằm trên cùng. Sắp xếp áp dụng trong từng nhóm.</small></div>'+table('Nguyên liệu|Tồn dùng được|Đủ dùng|Đề xuất|',rows.map(({v,q,left,k,rank})=>[k?'<strong class=hot>'+esc(v.name)+'</strong><small>'+esc(v.sku)+'</small>':title(v),unit(v,q),isFinite(left)?fmt(Math.floor(left))+' ngày':'—',k?pill(k+' '+esc(v.package_unit),rank<2?'red':'gold'):isFinite(left)?'Chưa cần':'Chưa đủ dữ liệu',k?btn('Nhập thêm','receive('+v.i+','+k+')','tiny'):'']))}
draw()
if(data.receipt&&page===1){
 const saved=lots.find(l=>l.id===data.receipt)
 if(saved){showLots(saved.i);D.querySelector('h2').prepend('Đã lưu lô #'+saved.id+' · ')}
}
