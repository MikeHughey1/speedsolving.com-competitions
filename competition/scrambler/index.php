<?php
// PHP 8.1+ throws on any failed MySQL query by default; keep the legacy behaviour this app was written for (plan item 22, 2026-10-20).
mysqli_report(MYSQLI_REPORT_OFF);
// Shows the stored scramble text for one week of the weekly competition.
//
// 2026-10-19 (community plan, item 3): the week and year used to go straight from
// the URL into the SQL, there was no login check, and the page printed "Array".
// Now: both values are integers, the query is a prepared statement, and only a
// logged-in forum member can view it (the same XenForo bridge every other
// competition page uses). Previous version: ~/backups/plan-2026-10-19/before/index.php
$weekNo = (int) ($_GET['week'] ?? 0);
$yearNo = (int) ($_GET['year'] ?? 0);

require_once '../newconnect.php';
require_once '../sync/XF.php';
$app = sync\XF::app();

header('Content-Type: text/plain; charset=utf-8');
if (!\XF::visitor()->user_id) {
    http_response_code(403);
    exit("Please log in to the forum to view competition scrambles.\n");
}

$statement = $mysqli->prepare('SELECT scramble FROM scrambles WHERE eventId = 0 AND weekId = ? AND yearId = ?');
$statement->bind_param('ii', $weekNo, $yearNo);
$statement->execute();
$statement->bind_result($scramble);
$found = $statement->fetch();
$statement->close();

echo "Scrambles for week $weekNo - $yearNo\n\n";
echo $found ? $scramble : "No scrambles stored for this week.";
echo "\n";
