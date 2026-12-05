<?php
require __DIR__.'/../includes/database.php';
function checkStatus($ok,$message){if(!$ok)throw new RuntimeException($message);}
$catalog=['TES'=>['TES','External and Government Grants'],'Custom'=>['Custom','External and Government Grants'],'DISSF'=>['DISSF','Internal']];
$old=['status'=>'Pending','scholarship'=>['TES','DISSF'],'awardDetails'=>['TES'=>['status'=>'Pending','benefit'=>'PHP 500'],'DISSF'=>['status'=>'Approved']],'_sampleBatch'=>'keep'];
$new=receivedScholarshipRecord($old,'scholars',$catalog);
checkStatus($new['status']==='Pending'&&$new['awardDetails']['TES']['status']==='Pending','External starts Pending');
checkStatus($new['awardDetails']['DISSF']['status']==='Approved'&&$new['_sampleBatch']==='keep','Internal and metadata unchanged');
checkStatus(receivedScholarshipRecord($new,'scholars',$catalog)===$new,'Migration idempotent');
checkStatus(receivedScholarshipRecord(['status'=>'Approved','scholarship'=>['TES']],'scholars',$catalog)['status']==='Received','External completed decisions become Received');
checkStatus(receivedScholarshipRecord(['status'=>'Pending','scholarships'=>['Custom']],'discountHistory',$catalog)['status']==='Pending','Custom external history stays Pending');
checkStatus(receivedScholarshipRecord(['status'=>'Pending','scholarship'=>['DISSF']],'scholars',$catalog)['status']==='Approved','Internal is Approved');
validateScholarshipStatus(['TES'],'Received');validateScholarshipStatus(['DISSF'],'Approved');
$rejected=false;try{validateScholarshipStatus(['DISSF'],'Received');}catch(InvalidArgumentException){$rejected=true;}checkStatus($rejected,'Internal Received rejected');
echo "PASS: external Received, internal Approved, history, approved decisions and idempotent normalization.\n";

$legacy=['id'=>'2026-00125','name'=>'Sample Student','course'=>'College','status'=>'Pending','updated'=>'2026-12-05','period'=>'2026-2027','scholarship'=>['TES']];
checkStatus(validateRecord('scholars',$legacy)['status']==='Pending','Pending imports remain Pending');
echo "PASS: imported external profiles remain Pending.\n";
