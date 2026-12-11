<?php
/**
 * CLI: export main Tasks table rows by status into one .xlsx (3 sheets).
 * Uses the same visibility rule as admin/tasks (hide_tasks_on_main_tasks_table).
 *
 * Usage: php export_tasks_by_status.php
 */

$base = dirname(__DIR__);
define('BASEPATH', $base . DIRECTORY_SEPARATOR);
require_once $base . '/application/config/app-config.php';
require_once $base . '/application/vendor_phpspreadsheet/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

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

$hideFilter = 'CASE WHEN rel_type="project" AND rel_id IN (
    SELECT project_id FROM tblproject_settings
    WHERE project_id=tbltasks.rel_id AND name="hide_tasks_on_main_tasks_table" AND value=1
) THEN rel_type != "project" ELSE 1=1 END';

$projectSelect = 'CASE WHEN rel_type = "project" THEN (
    SELECT CONCAT(
        CONCAT(CONCAT("#", tblprojects.id), " - ", tblprojects.name),
        " - ",
        (SELECT CASE company WHEN "" THEN (
            SELECT CONCAT(firstname, " ", lastname) FROM tblcontacts
            WHERE userid = tblclients.userid AND is_primary = 1 LIMIT 1
        ) ELSE company END FROM tblclients WHERE userid=tblprojects.clientid LIMIT 1)
    )
    FROM tblprojects WHERE tblprojects.id = tbltasks.rel_id LIMIT 1
) ELSE "" END';

$assigneesSelect = '(SELECT GROUP_CONCAT(CONCAT(firstname, " ", lastname) ORDER BY tbltask_assigned.id ASC SEPARATOR ", ")
    FROM tbltask_assigned
    JOIN tblstaff ON tblstaff.staffid = tbltask_assigned.staffid
    WHERE taskid=tbltasks.id)';

$statusMap = [
    1 => ['sheet' => 'Not Started', 'label' => 'Not Started', 'expected' => 9772],
    4 => ['sheet' => 'In Progress', 'label' => 'In Progress', 'expected' => 4371],
    5 => ['sheet' => 'Complete', 'label' => 'Complete', 'expected' => 4339],
];

$headers = [
    'Task ID',
    'Name',
    'Status',
    'Start Date',
    'Due Date',
    'Assigned To',
    'Priority',
    'Project',
];

$priorityLabels = [1 => 'Low', 2 => 'Medium', 3 => 'High', 4 => 'Urgent'];

$spreadsheet = new Spreadsheet();
$spreadsheet->removeSheetByIndex(0);
$rowCounts = [];

foreach ($statusMap as $statusId => $meta) {
    $sql = "SELECT
        tbltasks.id,
        tbltasks.name,
        tbltasks.startdate,
        tbltasks.duedate,
        tbltasks.priority,
        tbltasks.rel_type,
        {$projectSelect} AS project_name,
        {$assigneesSelect} AS assignees
    FROM tbltasks
    WHERE status = ? AND {$hideFilter}
    ORDER BY tbltasks.id ASC";

    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        fwrite(STDERR, 'Prepare failed: ' . $mysqli->error . PHP_EOL);
        exit(1);
    }
    $stmt->bind_param('i', $statusId);
    $stmt->execute();
    $result = $stmt->get_result();

    $sheet = $spreadsheet->createSheet();
    $sheet->setTitle($meta['sheet']);
    $sheet->fromArray($headers, null, 'A1');
    $sheet->getStyle('A1:H1')->getFont()->setBold(true);

    $rowNum = 2;
    while ($row = $result->fetch_assoc()) {
        $priority = $priorityLabels[(int) $row['priority']] ?? (string) $row['priority'];
        $sheet->fromArray([
            (int) $row['id'],
            $row['name'],
            $meta['label'],
            $row['startdate'] ?? '',
            $row['duedate'] ?? '',
            $row['assignees'] ?? '',
            $priority,
            $row['project_name'] ?? '',
        ], null, 'A' . $rowNum);
        $rowNum++;
    }
    $dataRows = $rowNum - 2;
    $rowCounts[$meta['sheet']] = $dataRows;
    $stmt->close();

    if ($dataRows !== $meta['expected']) {
        fwrite(STDERR, "WARNING: {$meta['sheet']} has {$dataRows} rows, expected {$meta['expected']}" . PHP_EOL);
    }
}

$outFile = $base . '/_deploy/tasks_by_status_' . date('Y-m-d_His') . '.xlsx';
$writer = new Xlsx($spreadsheet);
$writer->save($outFile);

echo "Written: {$outFile}" . PHP_EOL;
foreach ($rowCounts as $name => $count) {
    echo "  {$name}: {$count} data rows" . PHP_EOL;
}

$mysqli->close();