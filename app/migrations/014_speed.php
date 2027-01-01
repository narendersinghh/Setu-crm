<?php
// Indexes for lists, counters and filters with many businesses. Each table is changed in one go (InnoDB adds indexes while the table stays in use).
// An index that exists is left alone; one that the server refuses is skipped, because Setu also works without it
$add=function($t,$idx){
  $have=array_column(DB::all('SELECT DISTINCT INDEX_NAME n FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$t]),'n');
  $idx=array_diff_key($idx,array_flip($have));if(!$idx)return;
  $sql=fn($x)=>"ALTER TABLE `$t` ".implode(',',array_map(fn($k)=>"ADD KEY `$k` (".$x[$k].')',array_keys($x)));
  try{DB::pdo()->exec($sql($idx));}
  catch(Throwable $e){foreach($idx as $k=>$c)try{DB::pdo()->exec($sql([$k=>$c]));}catch(Throwable $e){logmsg("Index $t.$k: ".$e->getMessage());}}};
// Old indexes that a new one covers: they only cost time on every save, and the server often chose them instead of the better one
$drop=function($t,$old){
  $have=array_column(DB::all('SELECT DISTINCT INDEX_NAME n FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$t]),'n');
  $d=[];foreach($old as $k=>$by)if(in_array($k,$have,true)&&in_array($by,$have,true))$d[]="DROP KEY `$k`";
  if($d)try{DB::pdo()->exec("ALTER TABLE `$t` ".implode(',',$d));}catch(Throwable $e){logmsg('Index '.$t.': '.$e->getMessage());}};
return [
// Newest businesses first and the numbers on Businesses and Home (one index, so the server cannot pick the wrong one) · newest people with an email address · leads by status, owner, source · businesses per industry and per search · replies to answer · leads per person · businesses with their own price
fn()=>$add('leads',['biz'=>'source,last_activity,created_at,stage,is_lead,assigned_to,map_score,email_status,wa_status,replied_at,website','recent_mail'=>'last_activity,created_at,is_lead,assigned_to,email','lead_stats'=>'is_lead,status,source,assigned_to,lead_at,created_at,deal_value,follow_up_at','ind_stats'=>'industry_id,source,website','camp_stats'=>'campaign_id,stage,is_lead,email_status,wa_status,replied_at,website','replied'=>'replied_at','own_price'=>'price','own_yearly'=>'price_yearly','owner_stats'=>'assigned_to,status,is_lead']),
fn()=>$drop('leads',['source'=>'biz','src_lead'=>'biz','is_lead'=>'lead_stats','lead_status'=>'lead_stats','stage'=>'stage_act','owner'=>'owner_stats','industry'=>'ind_stats']),
// WhatsApp messages to send · conversations on Emails · sent today (daily limit)
fn()=>$add('messages',['to_send'=>'channel,direction,status','conv'=>'channel,lead_id,direction,is_read,created_at','sent_day'=>'created_at,direction,lead_id']),
// "Was anything done after the reply?" on Home
fn()=>$add('events',['lead_type'=>'lead_id,type,created_at']),
];
