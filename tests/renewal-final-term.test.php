<?php
require __DIR__.'/../includes/database.php';
$student=['period'=>'2026-2027','semester'=>'2nd Semester','course'=>'College - 4th Year'];
function expectRenewal($result,$expected,$label){if($result!==$expected)throw new RuntimeException($label);}
expectRenewal(completedFinalRenewalTerm($student,[],'2027-2028','1st Semester'),true,'Final term must block next year');
expectRenewal(completedFinalRenewalTerm($student,[],'2026-2027','2nd Semester'),false,'Final term itself remains allowed');
$student['semester']='1st Semester';
expectRenewal(completedFinalRenewalTerm($student,[],'2026-2027','2nd Semester'),false,'Fourth year can enter second semester');
$student['course']='College - 3rd Year';
expectRenewal(completedFinalRenewalTerm($student,[],'2027-2028','1st Semester'),false,'Third year remains eligible');
expectRenewal(completedFinalRenewalTerm($student,[['year'=>'2025-2026','semester'=>'2nd Semester','course'=>'College - 4th Year']],'2027-2028','1st Semester'),true,'History cannot be bypassed');
echo "PASS: final-term cutoff, final-term entry, third year and saved history.\n";
