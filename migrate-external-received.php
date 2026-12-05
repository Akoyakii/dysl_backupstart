<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__.'/includes/database.php';
try {
    $db = recordsDatabase();
    // Append enum value so existing numeric enum positions retain their meaning.
    $db->exec("ALTER TABLE scholarship_assignments MODIFY status ENUM('Approved','Pending','Not Approved','Received') NOT NULL DEFAULT 'Pending'");
    $db->beginTransaction();
    if ($db->query('SELECT id FROM record_write_lock WHERE id=1 FOR UPDATE')->fetchColumn() === false) throw new RuntimeException('Missing write lock.');
    $catalog = array_column(scholarshipCatalog($db), null, 0);
    $rows = $db->query("SELECT record_id,kind,payload FROM records WHERE kind IN ('scholars','discountHistory')")->fetchAll(PDO::FETCH_ASSOC);
    $save = $db->prepare('UPDATE records SET payload=? WHERE record_id=?'); $changed = 0;
    foreach ($rows as $row) {
        $before = json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR);
        $after = receivedScholarshipRecord($before, $row['kind'], $catalog);
        if ($after !== $before) { $save->execute([json_encode($after, JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE), $row['record_id']]); $changed++; }
    }
    $assignments = $db->query("SELECT id,scholarship,status FROM scholarship_assignments WHERE status IN ('Pending','Approved','Received')")->fetchAll(PDO::FETCH_ASSOC);
    $save = $db->prepare('UPDATE scholarship_assignments SET status=? WHERE id=?'); $queueChanged = 0;
    foreach ($assignments as $row) {
        $record = receivedScholarshipRecord(['scholarship'=>[$row['scholarship']],'status'=>$row['status']], 'scholars', $catalog);
        if ($record['status'] !== $row['status']) { $save->execute([$record['status'],$row['id']]); $queueChanged++; }
    }
    $db->commit(); echo "Updated $changed profile/history records and $queueChanged renewal assignments.\n";
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, "Status migration failed. Check server logs.\n"); error_log('Received migration: '.get_class($error)); exit(1);
}
