<?php
require_once __DIR__.'/../includes/app.php';
require_once __DIR__.'/../includes/call_center.php';
rl_admin_require_login();
$from=(string)($_GET['from']??date('Y-m-01'));$to=(string)($_GET['to']??date('Y-m-d'));$handlerId=max(0,(int)($_GET['handler_id']??0));
$calls=rl_call_center_list(['from'=>$from,'to'=>$to,'outcome'=>(string)($_GET['outcome']??''),'q'=>(string)($_GET['q']??''),'handler_id'=>$handlerId]);
$summary=['coin_buy'=>0,'coin_sell'=>0,'biscuit_buy'=>0,'biscuit_sell'=>0,'callbacks'=>0];
foreach($calls as $call){foreach(['coin_buy','coin_sell','biscuit_buy','biscuit_sell'] as $key)$summary[$key]+=(int)($call[$key]??0);$summary['callbacks']+=!empty($call['callback_date'])&&($call['callback_status']??'pending')==='pending'?1:0;}
$reportTo=$to.' | Coin B/S '.$summary['coin_buy'].'/'.$summary['coin_sell'].' | Biscuit B/S '.$summary['biscuit_buy'].'/'.$summary['biscuit_sell'].' | Callbacks '.$summary['callbacks'];
$pdf=rl_call_center_pdf($calls,$from,$reportTo);
header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="ran-lanka-call-center-'.$from.'-to-'.$to.'.pdf"');header('Content-Length: '.strlen($pdf));echo $pdf;
