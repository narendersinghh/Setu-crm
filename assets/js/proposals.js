// Proposal library: start the AI and refresh the page when it is done
(function(){
var f=document.querySelector('.aipr');if(!f||!window.A)return;
f.addEventListener('submit',function(e){e.preventDefault();var b=f.querySelector('.btn-p'),t=b.querySelector('span');b.disabled=true;t.textContent='Writing…';A.toast('The AI is writing your proposal – about a minute');
  A.proposalAI({industry:f.industry.value,notes:f.notes.value,kind:f.dataset.kind},function(r){if(r.error){A.toast(r.error);b.disabled=false;t.textContent='Create';return}location.reload()})});
[].forEach.call(f.querySelectorAll('[data-i]'),function(x){x.addEventListener('click',function(){f.industry.value=x.dataset.i;f.industry.focus()})});
[].forEach.call(document.querySelectorAll('[data-w]'),function(x){A.proposalWait(x.dataset.w,function(){location.reload()})});
})();
