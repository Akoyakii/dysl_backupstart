<?php
require __DIR__.'/../includes/database.php';
require __DIR__.'/../includes/reports.php';
function check($ok,$message){if(!$ok)throw new RuntimeException($message);}
$student=['id'=>'2026-00125','name'=>'Original, Student','course'=>'College - 1st Year','period'=>'2026-2027','semester'=>'1st Semester','status'=>'Approved','scholarship'=>['Existing award'],'updated'=>'2026-12-04','email'=>'old@example.test','_sampleBatch'=>'keep','paymentAssessment'=>['paid'=>500]];
$updated=enrollmentRosterProfile($student,['first_name'=>'New','last_name'=>'Name','department'=>'College','year_level'=>'2','email'=>'new@example.test','contact'=>'09170000000','scholarship'=>'Injected award','status'=>'Approved']);
check($updated['name']==='Name, New','Name updated');check($updated['email']==='new@example.test','Email updated');check($updated['scholarship']===$student['scholarship'],'Awards preserved');check($updated['period']===$student['period']&&$updated['semester']===$student['semester'],'History term preserved');check($updated['paymentAssessment']===$student['paymentAssessment']&&$updated['_sampleBatch']==='keep','Payment and sample metadata preserved');
check(enrollmentRosterProfile($student,[])===$student,'Missing optional values preserve profile');
foreach([['first_name'=>'Incomplete'],['department'=>'College','year_level'=>'bad'],['email'=>'invalid']] as $profile){$rejected=false;try{enrollmentRosterProfile($student,$profile);}catch(InvalidArgumentException){$rejected=true;}check($rejected,'Invalid profile rejected');}
$profiles=[];$csv="student_id,school_year,semester,enrollment_status,first_name,last_name,department,year_level\n2026-00125,2026-2027,2nd Semester,Regular,New,Name,College,2\n2026-00126,2026-2027,2nd Semester,Irregular,Other,Name,College,2";
$ids=regularRosterIds($csv,'csv',canonicalReportYear('2026-2027'),'2nd Semester',$profiles);check($ids===['2026-00125'],'Only Regular target-term rows selected');check($profiles['2026-00125']['first_name']==='New','Profile fields retained');
echo "PASS: profile updates, preserved awards/history/payments, invalid fields and Regular enrollment filtering.\n";
