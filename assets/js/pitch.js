// "Send pitch" window: live check of the chosen businesses, best proposal and message preview
(function(){
var m=document.getElementById('m-pitch');if(!m||!window.A)return;
var q=function(s){return m.querySelector(s)},qa=function(s){return [].slice.call(m.querySelectorAll(s))},esc=function(s){var d=document.createElement('div');d.textContent=s==null?'':s;return d.innerHTML},f=document.getElementById(m.dataset.form),timer,seq=0;
function ids(){return m.dataset.id?[m.dataset.id]:A.sel().map(function(c){return c.value||c})}
function scope(){var s=f.querySelector('[name=scope]');return s?s.value:''}
function load(){var n=++seq,d=new FormData();
  [].forEach.call(f.elements,function(e){if(!e.name||e.name==='a'||e.name==='ids[]')return;if((e.type==='checkbox'||e.type==='radio')&&!e.checked)return;d.append(e.name,e.value)});
  d.set('cid',m.dataset.cid);ids().slice(0,2000).forEach(function(i){d.append('ids[]',i)});d.set('_csrf',document.body.dataset.csrf);
  fetch('index.php?r=api&do=pitch',{method:'POST',body:d,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(r){if(n===seq)show(r)}).catch(function(){q('#pt-sum').textContent='Could not check the selection – please reload the page.'})}
function show(r){
  var one=!!m.dataset.id,p=r.preview||{};
  q('#pt-sum').innerHTML=r.error?esc(r.error):one?'<b>'+esc(r.name)+'</b> · '+(r.has_web?'has a website':'no website')+(r.contacted?' · already contacted':''):'<b>'+r.total+' business'+(r.total===1?'':'es')+'</b> · '+r.noweb+' without website · '+(r.total-r.noweb)+' with website'+(r.contacted?' · '+r.contacted+' already contacted':'')+(r.noreport?' · '+r.noreport+' without a report':'');
  q('#pt-wa').textContent=one?'':'('+r.phone+' with number)';q('#pt-em').textContent=one?'':'('+r.email+' with address)';
  var w=(f.querySelector('[name=what]:checked')||qa('[name=what]:checked')[0]||{}).value;
  q('#pt-prop').hidden=w==='report';q('#pt-design').hidden=w==='proposal'||r.noreport===r.total&&!one;
  if(!one)['n','w'].forEach(function(k){var s=q('[name=prop_'+k+']');s.closest('label').hidden=k==='n'?!r.noweb:r.noweb===r.total});
  var g=q('#pt-groups');if(g)g.innerHTML=(r.groups||[]).map(function(x){return '<span><b>'+x.n+'</b> '+esc(x.name)+'</span>'}).join('');
  var b=q('#pt-best');if(b)b.innerHTML=p.best?'★ Best match: <b>'+esc(p.best)+'</b> – '+esc(p.best_why):esc(p.best_why||'');
  var ai=q('#pt-ai'),ab=ai.querySelector('button');if(!ai.dataset.busy){ai.hidden=w==='report'||(!one&&!r.ai);ai.dataset.lead=one?m.dataset.id:'';ai.dataset.ind=r.ai||'';ai.dataset.kind=r.kind||'';ab.querySelector('span').textContent=one?'Write one for this business with AI':'Write a '+(r.kind==='website'?'website':'marketing')+' offer for “'+r.ai+'” with AI';ai.querySelector('small').textContent=one?'In your logo, colours and fonts':'This industry has no own offer of this kind yet'}
  var v=q('#pt-view');v.hidden=!p.link;if(p.link)v.href=p.link;
  q('#pt-who').textContent=one||!r.name?'':'– example: '+r.name;
  [['wa_text','whatsapp'],['subject','subject'],['email_text','email']].forEach(function(x){var e=q('[data-n='+x[0]+']');if(!e.name)e.value=p[x[1]]||''});
  q('#pt-warn').innerHTML=(p.files&&p.files.length?'<p class="pt-files">Attached: '+p.files.map(esc).join(' + ')+'</p>':'')+(p.warnings||[]).map(function(x){return '<p class="pt-w">'+esc(x)+'</p>'}).join('');
  q('#pt-go').disabled=!r.total}
m.addEventListener('change',function(e){clearTimeout(timer);timer=setTimeout(load,120)});
// A text the user changes is sent as written; untouched texts are filled in by Setu
m.addEventListener('input',function(e){var n=e.target.dataset&&e.target.dataset.n;if(n&&!e.target.readOnly)e.target.name=n});
q('#pt-go').addEventListener('click',function(){if(!qa('[name="ch[]"]:checked').length){A.toast('Choose WhatsApp, email or both');return}this.disabled=true;if(m.dataset.id)f.submit();else A.bulk('pitch')});
q('#pt-ai button').addEventListener('click',function(){
  var ai=q('#pt-ai'),b=this,s=ai.querySelector('small'),t0=Date.now();ai.dataset.busy=1;b.disabled=true;s.textContent='The AI is writing… about a minute';
  var end=function(x){delete ai.dataset.busy;b.disabled=false;s.textContent=x};
  A.proposalAI({lead:ai.dataset.lead,industry:ai.dataset.ind,kind:ai.dataset.kind},function(r){
    if(r.error){end(r.error);return}
    qa('[name=prop_n],[name=prop_w]').forEach(function(e){if(m.dataset.id||e.name===(ai.dataset.kind==='website'?'prop_n':'prop_w')){var o=document.createElement('option');o.value=r.id;o.textContent='✓ '+r.name;e.insertBefore(o,e.options[1]);if(m.dataset.id)e.value=r.id}});
    end('');load()})});
A.pitch=function(){if(!m.dataset.id&&!scope()&&!A.sel().length){A.toast('Select at least one business first');return}A.modal('m-pitch');q('#pt-go').disabled=true;var s=scope();if(s)q('[name=what][value='+(s==='noweb'?'proposal':'both')+']').checked=true;var k=q('[name=what]:checked');if(k)setTimeout(function(){k.focus({focusVisible:false,preventScroll:true})},60);load()};
if(/[?&]pitch=1/.test(location.search))A.pitch();
})();
