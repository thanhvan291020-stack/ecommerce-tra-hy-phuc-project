(()=>{
const cfg=window.hpiShop, $=window.jQuery;
const el=(tag,cls='',txt='')=>{const x=document.createElement(tag);x.className=cls;x.textContent=txt;return x};
const norm=s=>String(s||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/đ/g,'d').replace(/[^a-z0-9]/g,'');
const names=new Map(Object.entries(cfg.menu).flatMap(([k,t])=>[[norm(k),k],[norm(t.name),k]]));
for(const [a,b] of Object.entries({thachdautay:'TP-THACHDAU-14',khucbachphomaiman:'TP-KHUCBPHMAI-11',tranchauoolong:'TP-TRANCHAUOL-08',taotauvakytu:'TP-TAOTAU-13'}))names.set(norm(a),b);
const root=n=>n.closest('.summary,.product-summary,.product')||n.parentElement;
const label=x=>x.labels?.[0]||x.closest('label')||x.parentElement;
function size(box){
 const native=box.querySelector('input[name="hyphuc_size"]:checked')?.value;
 if(['S','M','L'].includes(native))return native;
 for(const x of box.querySelectorAll('input[type=radio]:checked,select')){
  for(const v of [x.tagName==='SELECT'?x.selectedOptions[0]?.textContent:label(x)?.textContent,x.value]){
   const m=String(v||'').trim().match(/^(?:size\s*)?([sml])(?:\s*[+(].*)?$/i);
   if(m)return m[1].toUpperCase();
  }
 }
 return 'S';
}
function hidden(f,name,value){
 const h=el('input');h.type='hidden';h.name=name;h.value=value;h.dataset.hpiChoice='1';f.append(h);
}
function choices(f,box,snapshot){
 const code=size(box),chosen=[];
 const qty=Math.max(1,Number(f.querySelector('input.qty')?.value)||1);
 f.querySelectorAll('[data-hpi-choice]').forEach(h=>h.remove());
 if(!f.matches('.variations_form'))hidden(f,'hpi_size',code);
 for(const x of box.querySelectorAll('input[type=checkbox]')){
  const l=label(x), sku=names.get(norm(x.value))||names.get(norm(l.textContent.split(/[+＋]/)[0]))||names.get(norm(x.dataset.name));
  if(!sku)continue;
  if(snapshot && sku in snapshot.tops){
   const available=snapshot.tops[sku]===true, row=l.querySelectorAll('input').length>1?x:l;
   if(x.dataset.hpDisabled||!x.disabled){
    x.disabled=!available;
    if(!available)x.dataset.hpDisabled='1';else delete x.dataset.hpDisabled;
    row.classList.toggle('hpi-top-out',!available);
    row.title=available?'':sku in snapshot.tops?'Không đủ topping cho số ly này':'Chưa liên kết kho';
    if(x.checked&&!available){x.checked=false;x.dispatchEvent(new Event('change',{bubbles:true}))}
   }
  }
  if(x.checked&&!x.disabled){chosen.push(sku);hidden(f,'hpi_top[]',sku)}
 }
 return {code,qty,chosen};
}
function paint(node,rows,code,vid){
 node.setAttribute('role','status');node.replaceChildren();
 let current;
 rows.forEach(r=>{
  if(vid && r.id!=vid)return;
  const s=r.sizes[code]||r.sizes.S;
  if(vid||rows.length===1)current=s;
  if(s.count===undefined)return;
  const n=s.count;
  if(r.label)node.append(el('small','hp-variant',r.label));
  const line=el('span','hpi-line'),a=el('span','hp-pill '+(!n?'hp-error':'')),b=el('span','hp-pill '+(!n?'hp-error':n<cfg.threshold?'hp-warn':''));
  a.append(el('span','hp-mark',n?'✓':'×'),el('span','',n?'Có thể pha '+n+'\u00a0ly':'Không thể pha'));
  b.append(el('span','hp-mark',n>=cfg.threshold?'✓':'!'),el('span','',!n?'Không đủ nguyên liệu':n<cfg.threshold?'Cần nhập thêm nguyên liệu':'Đủ nguyên liệu'));
  line.append(a,b);node.append(line)
 });return current;
}
function lock(f,blocked,msg){
 f.querySelectorAll('.single_add_to_cart_button,button[name="add-to-cart"]').forEach(b=>{
  if(blocked&&!b.disabled){b.dataset.hpiLock='1';b.disabled=true}
  if(!blocked&&b.dataset.hpiLock){delete b.dataset.hpiLock;b.disabled=false}
 });
 let note=f.querySelector('.hp-note');
 if(!blocked){note?.remove();return}
 if(!note){note=el('div','hp-note');f.append(note)}
 note.textContent=msg;
}
const tickets=new WeakMap();
async function load(nodes,f){
 const holder=nodes[0],box=root(holder);
 const ticket={};tickets.set(holder,ticket);
 const {qty,chosen}=f?choices(f,box):{qty:1,chosen:[]};
 const body=new URLSearchParams({action:'hpi_live_cart',token:cfg.token,qty});
 chosen.forEach(s=>body.append('hpi_top[]',s));
 new Set(nodes.map(n=>n.dataset.hpiId)).forEach(id=>body.append('ids[]',id));
 try{
  const res=await fetch(cfg.url,{body,method:'POST',credentials:'same-origin',cache:'no-store'});
  const json=await res.json();
  if(tickets.get(holder)!==ticket)return;
  if(!json.success)throw Error();
  const data=json.data;
  const code=f?choices(f,box,data).code:'S',vid=Number(f?.querySelector('.variation_id')?.value||0);
  nodes.forEach(n=>{
   const state=paint(n,data.items[n.dataset.hpiId]||[],code,vid);
   if(f)lock(f,!!state&&!state.fits,state?.ok?'Không đủ cho lựa chọn này. Hãy giảm số ly hoặc bỏ bớt topping.':'Không thể thêm ly nữa. Hãy kiểm tra giỏ hàng hoặc chọn size khác.');
  })
 }catch(e){console.warn('Hỷ Phúc chưa cập nhật được giỏ hàng.',e)}
}
function scan(){
 const cards=[];
 document.querySelectorAll('.hpi-count[data-hpi-id]').forEach(n=>{
  const f=root(n).querySelector('form.cart');
  if(f)load([n],f);else cards.push(n)
 });
 for(let i=0;i<cards.length;i+=100)load(cards.slice(i,i+100),null);
}
let timer;
function queue(){clearTimeout(timer);timer=setTimeout(scan,90)}
function change(e){
 const f=e.target.closest('form.cart');
 if(!f)return;
 const box=root(f),n=box.querySelector('.hpi-count');
 if(!n)return;
 choices(f,box);queue()
}
document.addEventListener('change',change,true);
document.addEventListener('input',e=>{if(e.target.matches('input.qty'))change(e)},true);
document.addEventListener('submit',e=>{
 const f=e.target;
 if(!f.matches('form.cart')||!root(f).querySelector('.hpi-count'))return;
 if(f.querySelector('[data-hpi-lock]'))e.preventDefault();
 else choices(f,root(f));
},true);
for(const ev of ['wc-blocks_added_to_cart','wc-blocks_removed_from_cart'])document.addEventListener(ev,queue);
if($)$(document.body).on('added_to_cart removed_from_cart updated_cart_totals wc_fragments_refreshed wc_fragments_loaded found_variation reset_data show_variation hide_variation updated_wc_div',queue).on('change','form.cart input.qty',queue);
window.addEventListener('pageshow',queue);
document.addEventListener('visibilitychange',()=>{if(!document.hidden)queue()});
new MutationObserver(records=>{
 if(records.some(r=>r.target.closest?.('.cart-icon,.cart-contents,.widget_shopping_cart_content')))queue();
 if(records.some(r=>[...r.addedNodes].some(n=>n.nodeType===1&&(n.matches('form.cart,.hpi-count,input[type=radio],input[type=checkbox]')||n.querySelector('form.cart,.hpi-count,input[type=radio],input[type=checkbox]')))))queue();
}).observe(document.body,{childList:true,subtree:true});
scan();
})();
