<?php
declare(strict_types=1);

function rl_ensure_call_center_table(): void
{
    $db = rl_db();
    if (!$db) throw new RuntimeException('Database connection is required for the Call Center CRM.');
    $db->exec('CREATE TABLE IF NOT EXISTS call_center_calls (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      call_date DATE NOT NULL, call_time TIME NOT NULL,
      agent_admin_id INT NULL, agent_name VARCHAR(120) NOT NULL,
      direction ENUM("incoming","outgoing","3cx_incoming","3cx_outgoing","whatsapp_incoming") NOT NULL,
      is_3cx TINYINT(1) NOT NULL DEFAULT 0,
      customer_name VARCHAR(150) NOT NULL, phone VARCHAR(40) NOT NULL,
      description TEXT NOT NULL, duration_minutes DECIMAL(8,2) UNSIGNED NOT NULL DEFAULT 0.00,
      whatsapp_contacted TINYINT(1) NOT NULL DEFAULT 0,
      customer_type ENUM("new","returning") NOT NULL DEFAULT "new",
      visiting TINYINT(1) NOT NULL DEFAULT 0,
      branch_name VARCHAR(150) NOT NULL DEFAULT "", visit_date DATE NULL,
      outcome ENUM("positive","negative","pending") NOT NULL DEFAULT "pending",
      followup_1 DATE NULL, followup_2 DATE NULL, followup_3 DATE NULL,
      remarks TEXT NULL,
      rate_22_buy DECIMAL(15,2) NOT NULL DEFAULT 0, rate_22_sell DECIMAL(15,2) NOT NULL DEFAULT 0,
      rate_24_buy DECIMAL(15,2) NOT NULL DEFAULT 0, rate_24_sell DECIMAL(15,2) NOT NULL DEFAULT 0,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      INDEX idx_call_date (call_date), INDEX idx_phone (phone), INDEX idx_outcome (outcome), INDEX idx_agent (agent_admin_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    $db->exec('CREATE TABLE IF NOT EXISTS call_center_handlers (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(120) NOT NULL UNIQUE,
      is_active TINYINT(1) NOT NULL DEFAULT 1,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    $db->exec('CREATE TABLE IF NOT EXISTS call_center_sheets (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      handler_id INT UNSIGNED NOT NULL,
      sheet_date DATE NOT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY unique_handler_date (handler_id,sheet_date),
      INDEX idx_sheet_date (sheet_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    $columns = $db->query('SHOW COLUMNS FROM call_center_calls')->fetchAll(PDO::FETCH_COLUMN);
    $db->exec('ALTER TABLE call_center_calls MODIFY direction ENUM("incoming","outgoing","3cx_incoming","3cx_outgoing","whatsapp_incoming") NOT NULL');
    if (!in_array('handler_id', $columns, true)) {
        $db->exec('ALTER TABLE call_center_calls ADD handler_id INT UNSIGNED NULL AFTER agent_name, ADD INDEX idx_handler (handler_id)');
    }
    $followupColumns = [
        'followup_1_outcome' => 'VARCHAR(20) NOT NULL DEFAULT "pending" AFTER followup_1',
        'followup_1_details' => 'TEXT NULL AFTER followup_1_outcome',
        'followup_2_outcome' => 'VARCHAR(20) NOT NULL DEFAULT "pending" AFTER followup_2',
        'followup_2_details' => 'TEXT NULL AFTER followup_2_outcome',
        'followup_3_outcome' => 'VARCHAR(20) NOT NULL DEFAULT "pending" AFTER followup_3',
        'followup_3_details' => 'TEXT NULL AFTER followup_3_outcome',
    ];
    foreach ($followupColumns as $column => $definition) {
        if (!in_array($column, $columns, true)) $db->exec('ALTER TABLE call_center_calls ADD '.$column.' '.$definition);
    }
    $interestColumns = [
        'coin_buy' => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER remarks',
        'coin_sell' => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER coin_buy',
        'biscuit_buy' => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER coin_sell',
        'biscuit_sell' => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER biscuit_buy',
        'jewellery_buy' => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER biscuit_sell',
        'jewellery_sell' => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER jewellery_buy',
        'silver_buy' => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER jewellery_sell',
        'silver_sell' => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER silver_buy',
        'callback_date' => 'DATE NULL AFTER silver_sell',
        'callback_status' => 'VARCHAR(20) NOT NULL DEFAULT "pending" AFTER callback_date',
    ];
    foreach ($interestColumns as $column => $definition) {
        if (!in_array($column, $columns, true)) $db->exec('ALTER TABLE call_center_calls ADD '.$column.' '.$definition);
    }
    $durationColumn = $db->query("SHOW COLUMNS FROM call_center_calls LIKE 'duration_minutes'")->fetch();
    if ($durationColumn && stripos((string)$durationColumn['Type'], 'decimal') === false) {
        $db->exec('ALTER TABLE call_center_calls MODIFY duration_minutes DECIMAL(8,2) UNSIGNED NOT NULL DEFAULT 0.00');
    }
}

function rl_call_center_duration(string $value): string
{
    $value = trim($value);
    if ($value === '') return '0.00';
    if (!preg_match('/^\d+(?:\.(\d{2}))?$/', $value, $match)) {
        throw new RuntimeException('Enter duration as MM.SS, for example 0.27 or 1.05.');
    }
    $seconds = isset($match[1]) ? (int)$match[1] : 0;
    if ($seconds > 59) throw new RuntimeException('Duration seconds must be between 00 and 59.');
    $minutes = (int)explode('.', $value, 2)[0];
    return $minutes.'.'.str_pad((string)$seconds, 2, '0', STR_PAD_LEFT);
}

function rl_call_center_handlers(): array
{
    rl_ensure_call_center_table();
    return rl_db()->query('SELECT id,name,is_active FROM call_center_handlers WHERE is_active=1 ORDER BY name')->fetchAll();
}

function rl_call_center_add_handler(string $name): int
{
    rl_ensure_call_center_table(); $name=trim($name);
    if ($name==='') throw new RuntimeException('Enter the call handler name.');
    $stmt=rl_db()->prepare('INSERT INTO call_center_handlers (name) VALUES (:name) ON DUPLICATE KEY UPDATE is_active=1,id=LAST_INSERT_ID(id)');
    $stmt->execute(['name'=>$name]); return (int)rl_db()->lastInsertId();
}

function rl_call_center_rename_handler(int $handlerId,string $name): void
{
    $name=trim($name);if($handlerId<1||$name==='')throw new RuntimeException('Enter a valid person name.');
    $stmt=rl_db()->prepare('UPDATE call_center_handlers SET name=:name WHERE id=:id');$stmt->execute(['name'=>$name,'id'=>$handlerId]);
    rl_db()->prepare('UPDATE call_center_calls SET agent_name=:name WHERE handler_id=:id')->execute(['name'=>$name,'id'=>$handlerId]);
}

function rl_call_center_delete_handler(int $handlerId): void
{
    $stmt=rl_db()->prepare('SELECT COUNT(*) FROM call_center_calls WHERE handler_id=:id');$stmt->execute(['id'=>$handlerId]);
    if((int)$stmt->fetchColumn()>0)throw new RuntimeException('This person has saved calls and cannot be deleted. Rename the person instead.');
    rl_db()->prepare('DELETE FROM call_center_sheets WHERE handler_id=:id')->execute(['id'=>$handlerId]);rl_db()->prepare('DELETE FROM call_center_handlers WHERE id=:id')->execute(['id'=>$handlerId]);
}

function rl_call_center_create_sheet(int $handlerId,string $date): void
{
    if($handlerId<1||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))throw new RuntimeException('Select a person and valid sheet date.');
    $stmt=rl_db()->prepare('INSERT IGNORE INTO call_center_sheets (handler_id,sheet_date) VALUES (:handler_id,:sheet_date)');$stmt->execute(['handler_id'=>$handlerId,'sheet_date'=>$date]);
}

function rl_call_center_create_today_sheets(): int
{
    rl_ensure_call_center_table();
    $stmt=rl_db()->prepare('INSERT IGNORE INTO call_center_sheets (handler_id,sheet_date) SELECT id,:sheet_date FROM call_center_handlers WHERE is_active=1');
    $stmt->execute(['sheet_date'=>date('Y-m-d')]);
    return $stmt->rowCount();
}

function rl_call_center_delete_sheet(int $handlerId,string $date): void
{
    $stmt=rl_db()->prepare('SELECT COUNT(*) FROM call_center_calls WHERE handler_id=:handler_id AND call_date=:sheet_date');$stmt->execute(['handler_id'=>$handlerId,'sheet_date'=>$date]);
    if((int)$stmt->fetchColumn()>0)throw new RuntimeException('This date sheet contains calls and cannot be deleted. Delete or move its calls first.');
    rl_db()->prepare('DELETE FROM call_center_sheets WHERE handler_id=:handler_id AND sheet_date=:sheet_date')->execute(['handler_id'=>$handlerId,'sheet_date'=>$date]);
}

function rl_call_center_save(array $data): int
{
    rl_ensure_call_center_table();
    foreach (['call_date','call_time','phone'] as $key) {
        if (trim((string)($data[$key] ?? '')) === '') throw new RuntimeException('Complete all required call fields.');
    }
    $user = rl_admin_user(); $rates = rl_gold_rates();
    $rate = static function(array $rates, int $karat, string $type): float {
        foreach ($rates as $key => $row) {
            $rowKarat = is_array($row) ? (int)($row['karat'] ?? $key) : (int)$key;
            if ($rowKarat === $karat) return (float)(is_array($row) ? ($row[$type.'_rate'] ?? $row[$type] ?? 0) : 0);
        }
        return 0;
    };
    $handlerId=(int)($data['handler_id']??0);$handlerName='';
    if($handlerId>0){$handlerStmt=rl_db()->prepare('SELECT name FROM call_center_handlers WHERE id=:id AND is_active=1');$handlerStmt->execute(['id'=>$handlerId]);$handlerName=(string)$handlerStmt->fetchColumn();}
    if($handlerName==='') throw new RuntimeException('Select the call handler for this sheet.');
    $sql = 'INSERT INTO call_center_calls (call_date,call_time,agent_admin_id,agent_name,handler_id,direction,is_3cx,customer_name,phone,description,duration_minutes,whatsapp_contacted,visiting,branch_name,visit_date,outcome,followup_1,followup_1_outcome,followup_1_details,followup_2,followup_2_outcome,followup_2_details,followup_3,followup_3_outcome,followup_3_details,remarks,coin_buy,coin_sell,biscuit_buy,biscuit_sell,jewellery_buy,jewellery_sell,silver_buy,silver_sell,callback_date,callback_status,rate_22_buy,rate_22_sell,rate_24_buy,rate_24_sell) VALUES (:call_date,:call_time,:agent_id,:agent_name,:handler_id,:direction,:is_3cx,:customer_name,:phone,:description,:duration,:whatsapp,:visiting,:branch,:visit_date,:outcome,:followup_1,:followup_1_outcome,:followup_1_details,:followup_2,:followup_2_outcome,:followup_2_details,:followup_3,:followup_3_outcome,:followup_3_details,:remarks,:coin_buy,:coin_sell,:biscuit_buy,:biscuit_sell,:jewellery_buy,:jewellery_sell,:silver_buy,:silver_sell,:callback_date,:callback_status,:r22b,:r22s,:r24b,:r24s)';
    $stmt=rl_db()->prepare($sql);$stmt->execute([
      'call_date'=>$data['call_date'],'call_time'=>$data['call_time'],'agent_id'=>(int)($user['id']??0)?:null,'agent_name'=>$handlerName,'handler_id'=>$handlerId,
      'direction'=>in_array(($data['direction']??''),['incoming','outgoing','3cx_incoming','3cx_outgoing','whatsapp_incoming'],true)?$data['direction']:'incoming','is_3cx'=>empty($data['is_3cx'])?0:1,
      'customer_name'=>trim((string)($data['customer_name']??'')),'phone'=>trim((string)$data['phone']),'description'=>trim((string)$data['description']),'duration'=>rl_call_center_duration((string)($data['duration_minutes']??'')),
      'whatsapp'=>empty($data['whatsapp_contacted'])?0:1,'visiting'=>empty($data['visiting'])?0:1,
      'branch'=>trim((string)($data['branch_name']??''))?:'Ran Lanka Colombo Main Branch','visit_date'=>($data['visit_date']??'')?:null,'outcome'=>in_array(($data['outcome']??''),['positive','negative'],true)?$data['outcome']:'positive',
      'followup_1'=>($data['followup_1']??'')?:null,'followup_1_outcome'=>rl_call_center_followup_outcome((string)($data['followup_1_outcome']??'pending')),'followup_1_details'=>trim((string)($data['followup_1_details']??'')),
      'followup_2'=>($data['followup_2']??'')?:null,'followup_2_outcome'=>rl_call_center_followup_outcome((string)($data['followup_2_outcome']??'pending')),'followup_2_details'=>trim((string)($data['followup_2_details']??'')),
      'followup_3'=>($data['followup_3']??'')?:null,'followup_3_outcome'=>rl_call_center_followup_outcome((string)($data['followup_3_outcome']??'pending')),'followup_3_details'=>trim((string)($data['followup_3_details']??'')),'remarks'=>trim((string)($data['remarks']??'')),
      'coin_buy'=>empty($data['coin_buy'])?0:1,'coin_sell'=>empty($data['coin_sell'])?0:1,'biscuit_buy'=>empty($data['biscuit_buy'])?0:1,'biscuit_sell'=>empty($data['biscuit_sell'])?0:1,'jewellery_buy'=>empty($data['jewellery_buy'])?0:1,'jewellery_sell'=>empty($data['jewellery_sell'])?0:1,'silver_buy'=>empty($data['silver_buy'])?0:1,'silver_sell'=>empty($data['silver_sell'])?0:1,'callback_date'=>($data['callback_date']??'')?:null,'callback_status'=>($data['callback_status']??'pending')==='completed'?'completed':'pending',
      'r22b'=>$rate($rates,22,'buying'),'r22s'=>$rate($rates,22,'selling'),'r24b'=>$rate($rates,24,'buying'),'r24s'=>$rate($rates,24,'selling')]);
    $callId=(int)rl_db()->lastInsertId();
    rl_db()->prepare('INSERT IGNORE INTO call_center_sheets (handler_id,sheet_date) VALUES (:handler_id,:sheet_date)')->execute(['handler_id'=>$handlerId,'sheet_date'=>$data['call_date']]);
    return $callId;
}

function rl_call_center_followup_outcome(string $value): string
{
    return in_array($value,['pending','positive','negative','no_answer'],true)?$value:'pending';
}

function rl_call_center_phone_history(string $phone): array
{
    rl_ensure_call_center_table();$digits=preg_replace('/\D+/','',$phone);
    if(strlen($digits)<3)return [];
    $stmt=rl_db()->prepare("SELECT * FROM call_center_calls WHERE REPLACE(REPLACE(REPLACE(REPLACE(phone,' ',''),'-',''),'(',''),')','') LIKE :phone ORDER BY call_date DESC,call_time DESC,id DESC LIMIT 12");
    $stmt->execute(['phone'=>'%'.substr($digits,-9)]);return $stmt->fetchAll();
}

function rl_call_center_handler_phone_history(int $handlerId,string $phone): array
{
    rl_ensure_call_center_table();$digits=preg_replace('/\D+/','',$phone);
    if($handlerId<1||strlen($digits)<3)return [];
    $stmt=rl_db()->prepare("SELECT * FROM call_center_calls WHERE handler_id=:handler_id AND REPLACE(REPLACE(REPLACE(REPLACE(phone,' ',''),'-',''),'(',''),')','') LIKE :phone ORDER BY call_date DESC,call_time DESC,id DESC LIMIT 100");
    $stmt->execute(['handler_id'=>$handlerId,'phone'=>'%'.substr($digits,-9)]);return $stmt->fetchAll();
}

function rl_call_center_global_phone_history(string $phone,string $from,string $to): array
{
    rl_ensure_call_center_table();$digits=preg_replace('/\D+/','',$phone);
    if(strlen($digits)<3)return [];
    $stmt=rl_db()->prepare("SELECT * FROM call_center_calls WHERE call_date BETWEEN :from_date AND :to_date AND REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone,' ',''),'-',''),'(',''),')',''),'+','') LIKE :phone ORDER BY call_date DESC,call_time DESC,id DESC LIMIT 500");
    $stmt->execute(['from_date'=>$from,'to_date'=>$to,'phone'=>'%'.substr($digits,-9)]);return $stmt->fetchAll();
}

function rl_call_center_day_sheets(int $handlerId): array
{
    rl_ensure_call_center_table();
    $stmt=rl_db()->prepare('SELECT days.call_date,COUNT(c.id) total_calls,COALESCE(SUM(c.outcome="positive"),0) positive_calls,COALESCE(SUM(c.visiting=1),0) visiting_calls FROM (SELECT sheet_date call_date FROM call_center_sheets WHERE handler_id=:handler_sheet UNION SELECT call_date FROM call_center_calls WHERE handler_id=:handler_call) days LEFT JOIN call_center_calls c ON c.handler_id=:handler_join AND c.call_date=days.call_date GROUP BY days.call_date ORDER BY days.call_date DESC LIMIT 370');
    $stmt->execute(['handler_sheet'=>$handlerId,'handler_call'=>$handlerId,'handler_join'=>$handlerId]);return $stmt->fetchAll();
}

function rl_call_center_complete_callback(int $callId): void
{
    rl_ensure_call_center_table();
    $stmt=rl_db()->prepare('UPDATE call_center_calls SET callback_status="completed" WHERE id=:id');
    $stmt->execute(['id'=>$callId]);
}

function rl_call_center_due_callbacks(): array
{
    rl_ensure_call_center_table();
    $stmt=rl_db()->prepare('SELECT id,callback_date,customer_name,phone,description,agent_name FROM call_center_calls WHERE callback_status="pending" AND callback_date IS NOT NULL AND callback_date<=:today ORDER BY callback_date ASC,call_time ASC,id ASC LIMIT 100');
    $stmt->execute(['today'=>date('Y-m-d')]);
    return $stmt->fetchAll();
}

function rl_call_center_can_delete(): bool
{
    $user=rl_admin_user();
    return is_array($user)&&in_array((string)($user['role']??''),['admin','superadmin'],true);
}

function rl_call_center_require_delete_permission(): void
{
    if(!rl_call_center_can_delete())throw new RuntimeException('Only an administrator can delete call-center records, people or sheets.');
}

function rl_call_center_get(int $callId): ?array
{
    rl_ensure_call_center_table();$stmt=rl_db()->prepare('SELECT * FROM call_center_calls WHERE id=:id LIMIT 1');$stmt->execute(['id'=>$callId]);$row=$stmt->fetch();return $row?:null;
}

function rl_call_center_update(int $callId,array $data): void
{
    rl_ensure_call_center_table();
    foreach(['call_date','call_time','phone','description'] as $key)if(trim((string)($data[$key]??''))==='')throw new RuntimeException('Complete the date, time, phone number and description.');
    $handlerId=(int)($data['handler_id']??0);$stmt=rl_db()->prepare('SELECT name FROM call_center_handlers WHERE id=:id AND is_active=1');$stmt->execute(['id'=>$handlerId]);$handlerName=(string)$stmt->fetchColumn();if($handlerName==='')throw new RuntimeException('Select a call handler.');
    $sql='UPDATE call_center_calls SET call_date=:call_date,call_time=:call_time,handler_id=:handler_id,agent_name=:agent_name,direction=:direction,is_3cx=:is_3cx,customer_name=:customer_name,phone=:phone,description=:description,duration_minutes=:duration,whatsapp_contacted=:whatsapp,visiting=:visiting,branch_name=:branch,visit_date=:visit_date,outcome=:outcome,followup_1=:f1,followup_1_outcome=:f1o,followup_1_details=:f1d,followup_2=:f2,followup_2_outcome=:f2o,followup_2_details=:f2d,followup_3=:f3,followup_3_outcome=:f3o,followup_3_details=:f3d,remarks=:remarks,coin_buy=:coin_buy,coin_sell=:coin_sell,biscuit_buy=:biscuit_buy,biscuit_sell=:biscuit_sell,jewellery_buy=:jewellery_buy,jewellery_sell=:jewellery_sell,silver_buy=:silver_buy,silver_sell=:silver_sell,callback_date=:callback_date,callback_status=:callback_status WHERE id=:id';
    rl_db()->prepare($sql)->execute(['id'=>$callId,'call_date'=>$data['call_date'],'call_time'=>$data['call_time'],'handler_id'=>$handlerId,'agent_name'=>$handlerName,'direction'=>in_array(($data['direction']??''),['incoming','outgoing','3cx_incoming','3cx_outgoing','whatsapp_incoming'],true)?$data['direction']:'incoming','is_3cx'=>empty($data['is_3cx'])?0:1,'customer_name'=>trim((string)($data['customer_name']??'')),'phone'=>trim((string)$data['phone']),'description'=>trim((string)($data['description']??'')),'duration'=>max(0,(int)($data['duration_minutes']??0)),'whatsapp'=>empty($data['whatsapp_contacted'])?0:1,'visiting'=>empty($data['visiting'])?0:1,'branch'=>trim((string)($data['branch_name']??''))?:'Ran Lanka Colombo Main Branch','visit_date'=>($data['visit_date']??'')?:null,'outcome'=>in_array(($data['outcome']??''),['positive','negative'],true)?$data['outcome']:'positive','f1'=>($data['followup_1']??'')?:null,'f1o'=>rl_call_center_followup_outcome((string)($data['followup_1_outcome']??'')),'f1d'=>trim((string)($data['followup_1_details']??'')),'f2'=>($data['followup_2']??'')?:null,'f2o'=>rl_call_center_followup_outcome((string)($data['followup_2_outcome']??'')),'f2d'=>trim((string)($data['followup_2_details']??'')),'f3'=>($data['followup_3']??'')?:null,'f3o'=>rl_call_center_followup_outcome((string)($data['followup_3_outcome']??'')),'f3d'=>trim((string)($data['followup_3_details']??'')),'remarks'=>trim((string)($data['remarks']??'')),'coin_buy'=>empty($data['coin_buy'])?0:1,'coin_sell'=>empty($data['coin_sell'])?0:1,'biscuit_buy'=>empty($data['biscuit_buy'])?0:1,'biscuit_sell'=>empty($data['biscuit_sell'])?0:1,'jewellery_buy'=>empty($data['jewellery_buy'])?0:1,'jewellery_sell'=>empty($data['jewellery_sell'])?0:1,'silver_buy'=>empty($data['silver_buy'])?0:1,'silver_sell'=>empty($data['silver_sell'])?0:1,'callback_date'=>($data['callback_date']??'')?:null,'callback_status'=>($data['callback_status']??'')==='completed'?'completed':'pending']);
    rl_db()->prepare('UPDATE call_center_calls SET duration_minutes=:duration WHERE id=:id')->execute([
        'duration'=>rl_call_center_duration((string)($data['duration_minutes']??'')),
        'id'=>$callId,
    ]);
}

function rl_call_center_delete_call(int $callId): void
{
    rl_ensure_call_center_table();$stmt=rl_db()->prepare('DELETE FROM call_center_calls WHERE id=:id');$stmt->execute(['id'=>$callId]);
}

function rl_call_center_copy_call(int $callId,int $handlerId,string $date): int
{
    rl_ensure_call_center_table();$source=rl_call_center_get($callId);if(!$source)throw new RuntimeException('Original call record was not found.');
    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))throw new RuntimeException('Select a valid destination date.');
    $stmt=rl_db()->prepare('SELECT name FROM call_center_handlers WHERE id=:id AND is_active=1');$stmt->execute(['id'=>$handlerId]);$handlerName=(string)$stmt->fetchColumn();if($handlerName==='')throw new RuntimeException('Select a valid destination person.');
    $columns=['call_time','direction','is_3cx','customer_name','phone','description','duration_minutes','whatsapp_contacted','visiting','branch_name','visit_date','outcome','followup_1','followup_1_outcome','followup_1_details','followup_2','followup_2_outcome','followup_2_details','followup_3','followup_3_outcome','followup_3_details','remarks','coin_buy','coin_sell','biscuit_buy','biscuit_sell','jewellery_buy','jewellery_sell','silver_buy','silver_sell','callback_date','callback_status','rate_22_buy','rate_22_sell','rate_24_buy','rate_24_sell'];
    $data=['call_date'=>$date,'agent_admin_id'=>(int)(rl_admin_user()['id']??0)?:null,'agent_name'=>$handlerName,'handler_id'=>$handlerId];foreach($columns as $column)$data[$column]=$source[$column];
    $insertColumns=array_keys($data);$placeholders=array_map(function($column){return ':'.$column;},$insertColumns);$sql='INSERT INTO call_center_calls ('.implode(',',$insertColumns).') VALUES ('.implode(',',$placeholders).')';rl_db()->prepare($sql)->execute($data);$newId=(int)rl_db()->lastInsertId();rl_call_center_create_sheet($handlerId,$date);return $newId;
}

function rl_call_center_list(array $filters): array
{
    rl_ensure_call_center_table();$where=['call_date BETWEEN :from_date AND :to_date'];$params=['from_date'=>$filters['from'],'to_date'=>$filters['to']];
    if(!empty($filters['outcome'])&&in_array($filters['outcome'],['positive','negative','pending'],true)){$where[]='outcome=:outcome';$params['outcome']=$filters['outcome'];}
    if(trim((string)($filters['q']??''))!==''){
        $where[]='(customer_name LIKE :q OR phone LIKE :q OR agent_name LIKE :q OR description LIKE :q OR remarks LIKE :q OR branch_name LIKE :q OR direction LIKE :q OR outcome LIKE :q OR call_date LIKE :q)';
        $params['q']='%'.trim($filters['q']).'%';
    }
    if(!empty($filters['handler_id'])){$where[]='handler_id=:handler_id';$params['handler_id']=(int)$filters['handler_id'];}
    $stmt=rl_db()->prepare('SELECT * FROM call_center_calls WHERE '.implode(' AND ',$where).' ORDER BY call_date DESC,call_time DESC,id DESC LIMIT 500');$stmt->execute($params);return $stmt->fetchAll();
}

function rl_call_center_pdf(array $calls,string $from,string $to): string
{
    $esc=static function(string $text):string{$v=iconv('UTF-8','Windows-1252//TRANSLIT//IGNORE',$text);return str_replace(['\\','(',')',"\r","\n"],['\\\\','\\(','\\)',' ',' '],$v?:'');};
    $positive=0;$visiting=0;$coinBuy=0;$coinSell=0;$biscuitBuy=0;$biscuitSell=0;$callbacks=0;foreach($calls as $c){$positive+=$c['outcome']==='positive'?1:0;$visiting+=(int)$c['visiting'];$coinBuy+=(int)($c['coin_buy']??0);$coinSell+=(int)($c['coin_sell']??0);$biscuitBuy+=(int)($c['biscuit_buy']??0);$biscuitSell+=(int)($c['biscuit_sell']??0);$callbacks+=!empty($c['callback_date'])&&($c['callback_status']??'pending')==='pending'?1:0;}$pages=array_chunk($calls,24);if(!$pages)$pages=[[]];$objects=[];$refs=[];
    foreach($pages as $pi=>$rows){$stream="BT /F1 16 Tf 40 555 Td (".$esc('Ran Lanka Call Center Report').") Tj ET\nBT /F1 9 Tf 40 536 Td (".$esc("Period: $from to $to   Total: ".count($calls)."   Positive: $positive   Visiting: $visiting").") Tj ET\n0.48 0.02 0.29 rg 38 508 766 20 re f\nBT 1 1 1 rg /F1 8 Tf 43 515 Td (Date / Time) Tj 85 0 Td (Customer) Tj 125 0 Td (Phone) Tj 90 0 Td (Type) Tj 60 0 Td (Result) Tj 65 0 Td (Branch) Tj 120 0 Td (Agent) Tj ET\n";$y=492;foreach($rows as $r){$v=[substr($r['call_date'].' '.$r['call_time'],0,16),substr($r['customer_name'],0,22),substr($r['phone'],0,16),ucfirst($r['direction']),ucfirst($r['outcome']),substr($r['branch_name'],0,20),substr($r['agent_name'],0,17)];$moves=[85,125,90,60,65,120];$stream.="0.98 0.96 0.97 rg 38 ".($y-4)." 766 18 re f\nBT 0.12 0.08 0.1 rg /F1 7 Tf 43 $y Td (".$esc($v[0]).") Tj ";for($i=1;$i<count($v);$i++)$stream.=$moves[$i-1]." 0 Td (".$esc($v[$i]).") Tj ";$stream.="ET\n";$y-=18;}$stream.="BT /F1 7 Tf 740 25 Td (Page ".($pi+1).' of '.count($pages).") Tj ET\n";$cid=4+$pi*2;$pid=$cid+1;$objects[$cid]="<< /Length ".strlen($stream)." >>\nstream\n$stream\nendstream";$objects[$pid]="<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R >> >> /Contents $cid 0 R >>";$refs[]="$pid 0 R";}
    $objects[1]='<< /Type /Catalog /Pages 2 0 R >>';$objects[2]='<< /Type /Pages /Kids ['.implode(' ',$refs).'] /Count '.count($refs).' >>';$objects[3]='<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';ksort($objects);$pdf="%PDF-1.4\n";$offset=[0];foreach($objects as $id=>$body){$offset[$id]=strlen($pdf);$pdf.="$id 0 obj\n$body\nendobj\n";}$xref=strlen($pdf);$max=max(array_keys($objects));$pdf.="xref\n0 ".($max+1)."\n0000000000 65535 f \n";for($i=1;$i<=$max;$i++)$pdf.=sprintf('%010d 00000 n ',$offset[$i])."\n";return $pdf."trailer << /Size ".($max+1)." /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
}
