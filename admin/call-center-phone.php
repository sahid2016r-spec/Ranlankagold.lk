<?php
require_once __DIR__.'/../includes/app.php';require_once __DIR__.'/../includes/call_center.php';rl_admin_require_login();
header('Content-Type: application/json; charset=utf-8');$items=rl_call_center_phone_history((string)($_GET['phone']??''));$result=[];
foreach($items as $item)$result[]=['date'=>$item['call_date'],'time'=>substr($item['call_time'],0,5),'handler'=>$item['agent_name'],'customer_name'=>$item['customer_name'],'description'=>$item['description'],'outcome'=>$item['outcome'],'branch'=>$item['branch_name'],'remarks'=>$item['remarks'],'followups'=>[
 ['date'=>$item['followup_1'],'outcome'=>$item['followup_1_outcome'],'details'=>$item['followup_1_details']],['date'=>$item['followup_2'],'outcome'=>$item['followup_2_outcome'],'details'=>$item['followup_2_details']],['date'=>$item['followup_3'],'outcome'=>$item['followup_3_outcome'],'details'=>$item['followup_3_details']]]];
echo json_encode(['found'=>count($result)>0,'calls'=>$result],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
