<?php
/**
 * Delete tasks not linked to a project, filtered by status.
 *
 * Project rule: rel_type IS NULL OR rel_type = '' OR rel_type <> 'project'
 *
 * Usage:
 *   php _deploy/cli_delete_not_started_tasks_without_project.php
 *   php _deploy/cli_delete_not_started_tasks_without_project.php --statuses=4,5
 *   php _deploy/cli_delete_not_started_tasks_without_project.php --statuses=1,4,5 --execute
 *
 * Status IDs (Perfex): 1 = Not Started, 4 = In Progress, 5 = Complete
 * Default --statuses: 1 (backward compatible)
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only\n");
    exit(1);
}

$execute = in_array('--execute', $argv, true);
$batchSize = 500;
$statuses = [1];
$allowed = [1, 4, 5];

foreach ($argv as $arg) {
    if (strncmp($arg, '--statuses=', 11) === 0) {
        $parts = explode(',', substr($arg, 11));
        $statuses = [];
        foreach ($parts as $p) {
            $s = (int) trim($p);
            if ($s <= 0 || !in_array($s, $allowed, true)) {
                fwrite(STDERR, "Invalid status in --statuses: {$p} (use 1, 4, and/or 5)" . PHP_EOL);
                exit(1);
            }
            $statuses[] = $s;
        }
        $statuses = array_values(array_unique($statuses));
    }
}

$statusLabels = [
    1 => 'Not Started',
    4 => 'In Progress',
    5 => 'Complete',
];

$base = dirname(__DIR__);
define('BASEPATH', $base . DIRECTORY_SEPARATOR);
require_once $base . '/application/config/app-config.php';

$mysqli = new mysqli(
    APP_DB_HOSTNAME,
    APP_DB_USERNAME,
    APP_DB_PASSWORD,
    APP_DB_NAME,
    defined('APP_DB_PORT') ? (int) APP_DB_PORT : 3306
);
if ($mysqli->connect_error) {
    fwrite(STDERR, 'DB connect failed: ' . $mysqli->connect_error . PHP_EOL);
    exit(1);
}
$mysqli->set_charset(APP_DB_CHARSET ?? 'utf8mb4');

$statusIn = implode(',', array_map('intval', $statuses));
$whereSql = 'status IN (' . $statusIn . ') AND (rel_type IS NULL OR rel_type = \'\' OR rel_type <> \'project\')';

function count_matching(mysqli $db, string $whereSql): int
{
    $res = $db->query('SELECT COUNT(*) AS c FROM tbltasks WHERE ' . $whereSql);
    $row = $res->fetch_assoc();

    return (int) $row['c'];
}

function fetch_task_ids(mysqli $db, string $whereSql, int $limit): array
{
    $ids = [];
    $res = $db->query('SELECT id FROM tbltasks WHERE ' . $whereSql . ' ORDER BY id ASC LIMIT ' . (int) $limit);
    while ($row = $res->fetch_assoc()) {
        $ids[] = (int) $row['id'];
    }

    return $ids;
}

function delete_tasks_batch(mysqli $db, array $ids): void
{
    if (count($ids) === 0) {
        return;
    }
    $in = implode(',', $ids);

    $db->begin_transaction();
    try {
        $db->query('DELETE FROM tbltask_comments WHERE taskid IN (' . $in . ')');
        $db->query('DELETE FROM tbltask_checklist_items WHERE taskid IN (' . $in . ')');
        $db->query('DELETE FROM tbltask_assigned WHERE taskid IN (' . $in . ')');
        $db->query('DELETE FROM tbltask_followers WHERE taskid IN (' . $in . ')');
        $db->query('DELETE FROM tbltaskstimers WHERE task_id IN (' . $in . ')');
        $db->query('DELETE FROM tblcustomfieldsvalues WHERE fieldto = \'tasks\' AND relid IN (' . $in . ')');
        $db->query('DELETE FROM tbltaggables WHERE rel_type = \'task\' AND rel_id IN (' . $in . ')');
        $db->query('DELETE FROM tblreminders WHERE rel_type = \'task\' AND rel_id IN (' . $in . ')');
        $db->query('DELETE FROM tblrelated_items WHERE rel_type = \'task\' AND rel_id IN (' . $in . ')');
        $db->query('DELETE FROM tblfiles WHERE rel_type = \'task\' AND rel_id IN (' . $in . ')');

        foreach ($ids as $id) {
            $db->query('DELETE FROM tbluser_meta WHERE meta_key = \'task-hide-completed-items-' . $id . '\'');
        }

        $db->query('DELETE FROM tbltasks WHERE id IN (' . $in . ')');
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

$labelParts = [];
foreach ($statuses as $s) {
    $labelParts[] = $statusLabels[$s] . " ({$s})";
}

echo 'Database: ' . APP_DB_NAME . ' @ ' . APP_DB_HOSTNAME . PHP_EOL;
echo 'Statuses: ' . implode(', ', $labelParts) . PHP_EOL;
echo 'Scope: tasks with no project link' . PHP_EOL;

$byStatus = $mysqli->query(
    'SELECT status, COUNT(*) AS c FROM tbltasks WHERE ' . $whereSql . ' GROUP BY status ORDER BY status'
);
while ($row = $byStatus->fetch_assoc()) {
    $sid = (int) $row['status'];
    echo '  ' . ($statusLabels[$sid] ?? $sid) . ': ' . $row['c'] . PHP_EOL;
}

$total = count_matching($mysqli, $whereSql);
echo 'Total matching rows: ' . $total . PHP_EOL;

if ($total === 0) {
    exit(0);
}

$sample = $mysqli->query('SELECT id, status, name FROM tbltasks WHERE ' . $whereSql . ' ORDER BY id ASC LIMIT 5');
echo 'Sample IDs: ';
while ($row = $sample->fetch_assoc()) {
    echo $row['id'] . ' ';
}
echo PHP_EOL;

if (!$execute) {
    echo PHP_EOL . 'Dry run. Add --execute to delete (irreversible).' . PHP_EOL;
    exit(0);
}

$deleted = 0;
while (true) {
    $ids = fetch_task_ids($mysqli, $whereSql, $batchSize);
    if (count($ids) === 0) {
        break;
    }
    delete_tasks_batch($mysqli, $ids);
    $deleted += count($ids);
    echo 'Deleted so far: ' . $deleted . PHP_EOL;
}

$remaining = count_matching($mysqli, $whereSql);
echo 'Finished. Deleted: ' . $deleted . ', remaining: ' . $remaining . PHP_EOL;

exit($remaining === 0 ? 0 : 1);