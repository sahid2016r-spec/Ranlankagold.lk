<?php
require_once __DIR__.'/../includes/app.php';
require_once __DIR__.'/../includes/call_center.php';
rl_admin_require_login();

$pageTitle='Call Center Summary';
$pageSubtitle='Search a customer phone number and review every call, person, date and follow-up.';
$activeMenu='call-center-summary';
$phone=trim((string)($_GET['phone']??''));
rl_ensure_call_center_table();
$staffOptions=[];
foreach(rl_db()->query('SELECT DISTINCT handler_id,agent_name FROM call_center_calls ORDER BY agent_name')->fetchAll(PDO::FETCH_ASSOC) as $staffRow){
    $staffKey=(int)$staffRow['handler_id']>0?'id:'.(int)$staffRow['handler_id']:'name:'.(string)$staffRow['agent_name'];
    $staffOptions[$staffKey]=trim((string)$staffRow['agent_name'])?:'Staff name not recorded';
}
$staff=(string)($_GET['staff']??'');
if($staff!==''&&!isset($staffOptions[$staff]))$staff='';
$defaultFrom=(string)(rl_db()->query('SELECT MIN(call_date) FROM call_center_calls')->fetchColumn()?:date('Y-m-01'));
$from=(string)($_GET['from']??$defaultFrom);
$to=(string)($_GET['to']??date('Y-m-d'));
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$from))$from=$defaultFrom;
if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$to))$to=date('Y-m-d');
$searched=$phone!=='';
$digits=preg_replace('/\D+/','',$phone);
$error='';$calls=[];
function rl_ccs_phone_key(string $phone): string {
    $digits=preg_replace('/\D+/','',$phone);
    if(strlen($digits)===13&&substr($digits,0,4)==='0094')return '0'.substr($digits,4);
    if(strlen($digits)===11&&substr($digits,0,2)==='94')return '0'.substr($digits,2);
    return $digits;
}
$selected=rl_ccs_phone_key((string)($_GET['number']??''));
if($from>$to){$error='From date must be before To date.';}
elseif($searched&&strlen($digits)<3){$error='Enter the full phone number or at least the last 3 digits.';}
else{
    // The summary needs every record to provide accurate per-number counts.
    $statement=rl_db()->prepare('SELECT * FROM call_center_calls WHERE call_date BETWEEN :from_date AND :to_date ORDER BY call_date DESC,call_time DESC,id DESC');
    $statement->execute(['from_date'=>$from,'to_date'=>$to]);
    $calls=$statement->fetchAll(PDO::FETCH_ASSOC);
    if($searched){$needle=rl_ccs_phone_key($phone);$calls=array_values(array_filter($calls,static function(array $call)use($needle):bool{return strpos(rl_ccs_phone_key((string)$call['phone']),$needle)!==false;}));}
}
if($staff!=='')$calls=array_values(array_filter($calls,static function(array $call)use($staff):bool{
    $key=(int)($call['handler_id']??0)>0?'id:'.(int)$call['handler_id']:'name:'.(string)$call['agent_name'];
    return $key===$staff;
}));
$seenCalls=[];$uniqueCalls=[];$duplicateCount=0;
foreach($calls as $call){
    $numberKey=rl_ccs_phone_key((string)$call['phone']);
    // Keep the newest saved row for each exact phone/date/time match.
    // Incomplete phone or time values must not collapse unrelated calls.
    $dateKey=trim((string)($call['call_date']??''));
    $timeKey=trim((string)($call['call_time']??''));
    if($numberKey!==''&&$dateKey!==''&&$timeKey!==''){
        $duplicateKey=$numberKey.'|'.$dateKey.'|'.$timeKey;
        if(isset($seenCalls[$duplicateKey])){$duplicateCount++;continue;}
        $seenCalls[$duplicateKey]=true;
    }
    $uniqueCalls[]=$call;
}
$calls=$uniqueCalls;
$numbers=[];
foreach($calls as $call){
    $key=rl_ccs_phone_key((string)$call['phone']);
    if($key==='')continue;
    if(!isset($numbers[$key]))$numbers[$key]=['phone'=>$call['phone'],'names'=>[],'total'=>0,'incoming'=>0,'outgoing'=>0,'days'=>[]];
    $numbers[$key]['total']++;
    if(strpos((string)$call['direction'],'incoming')!==false)$numbers[$key]['incoming']++;
    if(strpos((string)$call['direction'],'outgoing')!==false)$numbers[$key]['outgoing']++;
    if(trim((string)$call['customer_name'])!=='')$numbers[$key]['names'][$call['customer_name']]=true;
    $numbers[$key]['days'][$call['call_date']]=($numbers[$key]['days'][$call['call_date']]??0)+1;
}
$sortOptions=['most'=>'Most Calls First','least'=>'Fewest Calls First','incoming'=>'Most Incoming Calls First','outgoing'=>'Most Outgoing Calls First'];
$sort=(string)($_GET['sort']??'most');
if(!isset($sortOptions[$sort]))$sort='most';
$minimum=max(1,(int)($_GET['min_calls']??1));
$numbers=array_filter($numbers,static function(array $entry)use($minimum):bool{return $entry['total']>=$minimum;});
uasort($numbers,static function(array $a,array $b)use($sort):int{
    $field=in_array($sort,['incoming','outgoing'],true)?$sort:'total';
    $comparison=$sort==='least'?$a[$field]<=>$b[$field]:$b[$field]<=>$a[$field];
    return $comparison!==0?$comparison:strcmp(rl_ccs_phone_key((string)$a['phone']),rl_ccs_phone_key((string)$b['phone']));
});
if($selected==='')$calls=array_values(array_filter($calls,static function(array $call)use($numbers):bool{return isset($numbers[rl_ccs_phone_key((string)$call['phone'])]);}));
if($selected!=='')$calls=array_values(array_filter($calls,static function(array $call)use($selected):bool{return rl_ccs_phone_key((string)$call['phone'])===$selected;}));
$handlers=[];$positive=0;$negative=0;$pending=0;$callbacks=0;$calls3cx=0;$directCalls=0;
$dailyStaff=[];
foreach($calls as $call){
    $staffKey=(int)($call['handler_id']??0)>0?'id:'.(int)$call['handler_id']:'name:'.(string)$call['agent_name'];
    $key=(string)$call['call_date'].'|'.$staffKey;
    if(!isset($dailyStaff[$key]))$dailyStaff[$key]=['date'=>$call['call_date'],'staff'=>$staffKey,'name'=>trim((string)$call['agent_name'])?:'Staff name not recorded','total'=>0,'incoming'=>0,'outgoing'=>0,'positive'=>0,'phones'=>[]];
    $dailyStaff[$key]['total']++;
    if(strpos((string)$call['direction'],'incoming')!==false)$dailyStaff[$key]['incoming']++;
    if(strpos((string)$call['direction'],'outgoing')!==false)$dailyStaff[$key]['outgoing']++;
    if($call['outcome']==='positive')$dailyStaff[$key]['positive']++;
    $numberKey=rl_ccs_phone_key((string)$call['phone']);
    if($numberKey!=='')$dailyStaff[$key]['phones'][$numberKey]=true;
}
uasort($dailyStaff,static function(array $a,array $b):int{return strcmp($b['date'],$a['date'])?:strcasecmp($a['name'],$b['name']);});
foreach($calls as $call){$handlers[$call['agent_name']]=true;$positive+=$call['outcome']==='positive'?1:0;$negative+=$call['outcome']==='negative'?1:0;$pending+=$call['outcome']==='pending'?1:0;$callbacks+=!empty($call['callback_date'])&&($call['callback_status']??'pending')==='pending'?1:0;if(!empty($call['is_3cx']))$calls3cx++;else $directCalls++;}
require __DIR__.'/partials/top.php';
?>
<style<?php echo rl_csp_nonce_attr(); ?>>
.cc-summary-filter{display:grid!important;grid-template-columns:minmax(230px,2fr) minmax(155px,1fr) minmax(155px,1fr) minmax(130px,.7fr)!important;gap:1rem!important;align-items:end;margin:0!important}.cc-summary-filter>div{width:auto!important;max-width:none!important;padding:0!important;margin:0!important;grid-column:auto!important}.cc-summary-filter .form-label,.cc-summary-filter .form-control,.cc-summary-filter .btn{display:block;width:100%;max-width:none}.cc-summary-filter .form-control,.cc-summary-filter .btn{min-height:52px}.cc-summary-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.85rem}.cc-summary-stat{padding:1rem;border:1px solid #e1d5da;border-radius:12px;background:#fff;min-width:0}.cc-summary-stat small{display:block;line-height:1.25}.cc-summary-stat strong{display:block;margin-top:.3rem;font-size:1.65rem;line-height:1;color:#7a0649}.cc-summary-call{border:1px solid #e1d5da;border-radius:12px;padding:1rem;height:100%;background:#fff}.cc-summary-meta{display:flex;flex-wrap:wrap;gap:.45rem;margin:.5rem 0}.cc-summary-meta span{padding:.25rem .5rem;border-radius:999px;background:#f5edf1;font-size:.78rem;font-weight:700}.cc-summary-details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem 1rem}.cc-summary-details p{margin:0}.cc-summary-details .wide{grid-column:1/-1}@media(max-width:1100px){.cc-summary-filter{grid-template-columns:repeat(2,minmax(0,1fr))!important}.cc-summary-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:575px){.cc-summary-filter,.cc-summary-details{grid-template-columns:1fr!important}.cc-summary-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.cc-summary-stat{padding:.8rem}.cc-summary-stat strong{font-size:1.4rem}.cc-summary-details .wide{grid-column:auto}}
</style>
<style<?php echo rl_csp_nonce_attr(); ?>>.cc-summary-stats{grid-template-columns:repeat(4,minmax(0,1fr))}@media(max-width:1100px){.cc-summary-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}</style>
<div class="d-flex flex-wrap gap-2 mb-3"><a class="btn btn-outline-secondary" href="call-center.php"><i class="bi bi-arrow-left"></i> Call Center Persons</a></div>
<section class="admin-section-card mb-4">
 <div class="admin-section-head"><h2>Search Customer Call History</h2><p>Use the full phone number or only the last 3 digits. Results include all call-center persons and dates.</p></div>
 <form method="get" class="cc-summary-filter" id="ccSummaryFilter">
  <?php if($selected!==''):?><input type="hidden" name="number" value="<?php echo rl_h($selected);?>"><?php endif;?>
  <div class="col-md-6"><label class="form-label">Phone number<input class="form-control" type="tel" name="phone" value="<?php echo rl_h($phone);?>" minlength="3" placeholder="Full number or last 3 digits"></label></div>
  <div class="col-md-2"><label class="form-label">From<input class="form-control" type="date" name="from" value="<?php echo rl_h($from);?>"></label></div>
  <div class="col-md-2"><label class="form-label">To<input class="form-control" type="date" name="to" value="<?php echo rl_h($to);?>"></label></div>
  <div><label class="form-label">Staff<select class="form-control" name="staff"><option value="">All Staff</option><?php foreach($staffOptions as $value=>$label):?><option value="<?php echo rl_h($value);?>"<?php echo $staff===$value?' selected':'';?>><?php echo rl_h($label);?></option><?php endforeach;?></select></label></div>
  <?php if($selected===''):?>
  <div><label class="form-label">Order Callers By<select class="form-control" name="sort"><?php foreach($sortOptions as $value=>$label):?><option value="<?php echo rl_h($value);?>"<?php echo $sort===$value?' selected':'';?>><?php echo rl_h($label);?></option><?php endforeach;?></select></label></div>
  <div><label class="form-label">Minimum Calls<input class="form-control" type="number" name="min_calls" min="1" step="1" value="<?php echo $minimum;?>"></label></div>
  <?php endif;?>
  <div class="col-md-2 d-grid"><button class="btn btn-admin-primary"><i class="bi bi-search"></i> Search</button></div>
 </form>
</section>
<?php if($error):?><div class="alert alert-danger"><?php echo rl_h($error);?></div><?php endif;?>
<?php if(!$error):?>
<section class="admin-section-card mb-4">
 <div class="admin-section-head"><h2>Date-wise Staff Summary</h2><p>Daily counts by staff member for the selected filters. Latest dates appear first.</p></div>
 <div class="table-responsive"><table class="table admin-table"><thead><tr><th>Date</th><th>Staff</th><th>Total Calls</th><th>Incoming</th><th>Outgoing</th><th>Positive</th><th>Phone Numbers</th><th></th></tr></thead><tbody>
 <?php foreach($dailyStaff as $day):?><tr><td><?php echo rl_h($day['date']);?></td><td><?php echo rl_h($day['name']);?></td><td><?php echo (int)$day['total'];?></td><td><?php echo (int)$day['incoming'];?></td><td><?php echo (int)$day['outgoing'];?></td><td><?php echo (int)$day['positive'];?></td><td><?php echo count($day['phones']);?></td><td><a class="btn btn-sm btn-outline-primary" href="?<?php echo rl_h(http_build_query(['from'=>$day['date'],'to'=>$day['date'],'staff'=>$day['staff'],'number'=>$selected,'phone'=>$phone]));?>">View Day History</a></td></tr><?php endforeach;?>
 <?php if(!$dailyStaff):?><tr><td colspan="8">No calls found for the selected filters.</td></tr><?php endif;?>
 </tbody></table></div>
</section>
<?php if($duplicateCount>0):?><div class="alert alert-info"><?php echo (int)$duplicateCount;?> duplicate call record(s) excluded from this summary. Matching phone, date and exact time count once. Saved records are unchanged.</div><?php endif;?>
<?php if($selected===''):?>
<section class="admin-section-card mb-4">
 <div class="admin-section-head"><h2>Phone Number History</h2><p>Each number appears once. Counts and dates cover <?php echo rl_h($from);?> to <?php echo rl_h($to);?>. Select View History to see individual calls.</p></div>
 <div class="table-responsive"><table class="table admin-table"><thead><tr><th>Phone / Customer</th><th>Total Calls</th><th>Incoming</th><th>Outgoing</th><th>Call Dates (Calls)</th><th></th></tr></thead><tbody>
 <?php foreach($numbers as $key=>$entry):?><tr><td><strong><?php echo rl_h($entry['phone']);?></strong><br><?php echo rl_h(implode(', ',array_keys($entry['names'])));?></td><td><?php echo (int)$entry['total'];?></td><td><?php echo (int)$entry['incoming'];?></td><td><?php echo (int)$entry['outgoing'];?></td><td><?php foreach($entry['days'] as $day=>$count):?><div><?php echo rl_h($day);?> (<?php echo (int)$count;?>)</div><?php endforeach;?></td><td><a class="btn btn-sm btn-outline-primary" href="?<?php echo rl_h(http_build_query(['number'=>(string)$key,'from'=>$from,'to'=>$to,'staff'=>$staff]));?>">View History</a></td></tr><?php endforeach;?>
 <?php if(!$numbers):?><tr><td colspan="6">No calls found.</td></tr><?php endif;?>
 </tbody></table></div>
</section>
<?php else:?>
<section class="admin-section-card mb-4"><h2>Call History: <?php echo rl_h($selected);?></h2><p><?php echo count($calls);?> total calls in the selected dates. Staff: <?php echo rl_h($staffOptions[$staff]??'All Staff');?></p><a href="?<?php echo rl_h(http_build_query(['from'=>$from,'to'=>$to,'staff'=>$staff]));?>">Back to Phone Numbers</a>
<?php if(isset($numbers[$selected])):?><div class="cc-summary-meta"><?php foreach($numbers[$selected]['days'] as $day=>$count):?><span><?php echo rl_h($day);?>: <?php echo (int)$count;?> call(s)</span><?php endforeach;?></div><?php endif;?>
</section>
<?php endif;?>
<section class="cc-summary-stats mb-4">
 <div class="cc-summary-stat"><small>Total calls</small><strong><?php echo count($calls);?></strong></div>
 <div class="cc-summary-stat"><small>People who called</small><strong><?php echo count($handlers);?></strong></div>
 <div class="cc-summary-stat"><small>Positive</small><strong><?php echo $positive;?></strong></div>
 <div class="cc-summary-stat"><small>Negative</small><strong><?php echo $negative;?></strong></div>
 <div class="cc-summary-stat"><small>Pending</small><strong><?php echo $pending;?></strong></div>
 <div class="cc-summary-stat"><small>Callbacks pending</small><strong><?php echo $callbacks;?></strong></div>
 <div class="cc-summary-stat"><small>3CX Calls</small><strong><?php echo $calls3cx;?></strong></div>
 <div class="cc-summary-stat"><small>Normal Calls</small><strong><?php echo $directCalls;?></strong></div>
</section>
<?php if($selected!==''):?><section class="admin-section-card">
 <div class="admin-section-head"><h2><?php echo $searched?'Matching Call Details':'All Call Details';?></h2><p><?php echo count($calls);?> call(s) found between <?php echo rl_h($from);?> and <?php echo rl_h($to);?>.</p></div>
 <?php if(!$calls):?><div class="alert alert-info mb-0">No calls found for this phone number in the selected dates.</div><?php else:?><div class="row g-3">
 <?php foreach($calls as $call):$interests=[];foreach(['coin_buy'=>'Coin Buy','coin_sell'=>'Coin Sell','biscuit_buy'=>'Biscuit Buy','biscuit_sell'=>'Biscuit Sell'] as $key=>$label)if(!empty($call[$key]))$interests[]=$label;?>
  <div class="col-12 col-xl-6"><article class="cc-summary-call">
   <div class="d-flex flex-wrap justify-content-between gap-2"><div><strong><?php echo rl_h($call['agent_name']);?></strong><br><a href="tel:<?php echo rl_h(preg_replace('/\D+/','',$call['phone']));?>"><?php echo rl_h($call['phone']);?></a></div><div class="text-end"><strong><?php echo rl_h($call['call_date']);?></strong><br><?php echo rl_h(substr($call['call_time'],0,5));?></div></div>
   <div class="cc-summary-meta"><span><?php echo rl_h(ucfirst($call['direction']));?></span><span><?php echo rl_h(ucfirst($call['outcome']));?></span><span><?php echo !empty($call['is_3cx'])?'3CX':'Direct';?></span><span><?php echo rl_h(number_format((float)$call['duration_minutes'],2,'.',''));?> min</span></div>
   <div class="cc-summary-details"><p class="wide"><strong>Conversation:</strong><br><?php echo nl2br(rl_h($call['description']));?></p><p><strong>Customer:</strong><br><?php echo rl_h($call['customer_name']?:'Not entered');?></p><p><strong>Branch:</strong><br><?php echo rl_h($call['branch_name']);?></p><p><strong>Interest:</strong><br><?php echo rl_h(implode(', ',$interests)?:'Not selected');?></p><p><strong>Visit:</strong><br><?php echo !empty($call['visiting'])?'Yes'.(!empty($call['visit_date'])?' - '.rl_h($call['visit_date']):''):'No';?></p><p class="wide"><strong>Remarks:</strong><br><?php echo nl2br(rl_h($call['remarks']?:'None'));?></p>
   <?php foreach([1,2,3] as $n):if(!empty($call['followup_'.$n])||!empty($call['followup_'.$n.'_details'])):?><p class="wide"><strong>Follow-up <?php echo $n;?>:</strong> <?php echo rl_h($call['followup_'.$n]?:'No date');?> · <?php echo rl_h(ucwords(str_replace('_',' ',$call['followup_'.$n.'_outcome'])));?><br><?php echo nl2br(rl_h($call['followup_'.$n.'_details']?:'No details'));?></p><?php endif;endforeach;?>
   </div><div class="mt-3"><a class="btn btn-sm btn-outline-primary" href="call-center-edit.php?id=<?php echo (int)$call['id'];?>"><i class="bi bi-pencil-square"></i> Edit Full Call</a></div>
  </article></div>
 <?php endforeach;?></div><?php endif;?>
</section>
<?php endif;?>
<?php endif;?>
<script<?php echo rl_csp_nonce_attr(); ?>>(function(){var form=document.getElementById('ccSummaryFilter'),phone=form?form.querySelector('input[name="phone"]'):null,timer;if(!form||!phone)return;phone.addEventListener('input',function(){clearTimeout(timer);var digits=phone.value.replace(/\D/g,'');if(digits.length===0||digits.length>=3)timer=setTimeout(function(){form.submit();},700);});form.querySelectorAll('input[type="date"]').forEach(function(field){field.addEventListener('change',function(){form.submit();});});})();</script>
<?php require __DIR__.'/partials/bottom.php';?>
