(()=>{
 const form=document.getElementById('hp-first');
 if(!form)return;
 const get=id=>document.getElementById(id);
 const rows=Array.from(form.querySelectorAll('tr[data-rate]'),row=>({
  rate:Number(row.dataset.rate),unit:row.dataset.unit,qty:row.querySelector('.hp-packs'),
  out:row.querySelector('output'),date:row.querySelector('input[type=date]')
 }));
 const fmt=new Intl.NumberFormat('vi-VN',{maximumFractionDigits:3});
 function refresh(){
  let count=0,missing=0;
  for(const r of rows){
   const amount=Number(r.qty.value);
   r.date.required=amount>0;
   r.out.textContent=amount>0?fmt.format(amount*r.rate)+' '+r.unit:'—';
   if(amount>0){count++;if(!r.date.value)missing++}
  }
  get('hp-n').textContent=count+' lô đã chọn'+(missing?' · '+missing+' lô chưa có hạn sử dụng':'');
 }
 get('hp-one').onclick=()=>{
  for(const r of rows)if(r.qty.value==='')r.qty.value='1';
  refresh();
 };
 get('hp-fill').onclick=()=>{
  const date=get('hp-date'),term=get('hp-term');
  if(!date.reportValidity())return;
  if(!term.value){term.setCustomValidity('Chọn thời hạn mẫu trước.');term.reportValidity();return}
  const [y,m,d]=date.value.split('-').map(Number);
  const month=m-1+Number(term.value);
  const last=new Date(Date.UTC(y,month+1,0)).getUTCDate();
  const end=new Date(Date.UTC(y,month,Math.min(d,last))).toISOString().slice(0,10);
  for(const r of rows)if(Number(r.qty.value)>0&&!r.date.value)r.date.value=end;
  refresh();
 };
 get('hp-term').onchange=()=>get('hp-term').setCustomValidity('');
 form.addEventListener('input',refresh);refresh();
})();
