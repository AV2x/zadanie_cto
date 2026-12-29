// Уведомления и подтверждение вместо системных alert и confirm.
function toast(text){
  let t=document.getElementById('toast');
  if(!t){t=Object.assign(document.createElement('div'),{id:'toast',role:'status'});document.body.append(t)}
  (document.querySelector('dialog[open]')||document.body).append(t);
  t.textContent=text;clearTimeout(t.timer);t.timer=setTimeout(()=>t.textContent='',4000);
}
function ask(question,yes){
  const d=document.createElement('dialog');
  d.innerHTML='<p></p><form method="dialog"><button value="yes"></button> <button value="" type="submit" class="no">Назад</button></form>';
  d.querySelector('p').textContent=question;d.querySelector('button').textContent=yes;
  d.querySelector('.no').style.cssText='background:#fff;color:inherit';
  document.body.append(d);d.showModal();
  return new Promise(ok=>d.onclose=()=>{d.remove();ok(d.returnValue==='yes')});
}
