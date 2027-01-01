<div class="alw"><form class="card" method="post" action="oauth.php"><?=csrf_field()?><input type="hidden" name="q" value="<?=e($W['q'])?>">
<div class="alw-t"><span class="hi c-violet"><?=icon('bot')?></span><i></i><img src="assets/img/setu-logo.webp" alt="Setu"></div>
<h1>Connect <?=e($W['name'])?> to Setu?</h1><p class="muted">You are signed in as <?=e(user()['name'])?>. You go back to <?=e($W['where'])?>.</p>
<?php if($W['odd']):?><div class="al al-warn"><?=icon('alert')?><span><b>Setu does not know this website.</b> Allow it only if you started this yourself and trust <?=e($W['where'])?>.</span></div><?php endif?>
<div class="li"><span class="hi c-blue"><?=icon('eye')?></span><div class="grow"><b>See your work in Setu</b><small>Searches, businesses, reports and proposals</small></div></div>
<div class="li"><span class="hi c-violet"><?=icon('spark')?></span><div class="grow"><b>Search Google Maps and create reports</b><small>Uses your Google and AI credits</small></div></div>
<div class="li"><span class="hi c-amber"><?=icon('send')?></span><div class="grow"><b>Send messages for you</b><small>Real emails and WhatsApp messages to businesses. Leave off if unsure</small></div><label class="chk mb0"><span class="sw"><input type="checkbox" name="send" value="1" aria-label="Send messages for you"><i></i></span></label></div>
<div class="alw-b"><button class="btn" name="ok" value="0">Cancel</button><button class="btn btn-p" name="ok" value="1"><?=icon('check')?>Allow</button></div>
<p class="hint">You can disconnect it at any time in Setu: Settings → Connections → MCP for AI tools.</p></form></div>
