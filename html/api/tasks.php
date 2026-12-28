<?php
declare(strict_types=1);
require __DIR__ . "/../private-path.php";
$privateDir = todohub_private_dir();
require $privateDir . "/bootstrap.php";
require $privateDir . "/db.php";
$userId = require_user();
if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $q = $pdo->prepare("SELECT id, task_text AS text, DATE_FORMAT(due_date,'%Y-%m-%d') AS date, TIME_FORMAT(due_time,'%H:%i') AS time, completed, reminder_sent AS reminderSent, overdue_alert_sent AS overdueAlertSent FROM tasks WHERE user_id=? ORDER BY due_date,due_time");
    $q->execute([$userId]); json_response(["tasks"=>$q->fetchAll()]);
}
require_csrf();
$body = json_decode(file_get_contents("php://input"), true);
if (!is_array($body)) json_response(["error"=>"Invalid request."],400);
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!empty($body["clearAll"])) { $pdo->prepare("DELETE FROM tasks WHERE user_id=?")->execute([$userId]); json_response(["saved"=>true]); }
    $items = isset($body["tasks"]) && is_array($body["tasks"]) ? $body["tasks"] : [$body];
    $pdo->beginTransaction();
    try {
        if (!empty($body["replaceAll"])) $pdo->prepare("DELETE FROM tasks WHERE user_id=?")->execute([$userId]);
        foreach ($items as $task) {
            $id = $task["id"] ?? ""; $text = trim((string)($task["text"]??"")); $date=(string)($task["date"]??""); $time=(string)($task["time"]??"");
            if (!preg_match('/^[a-f0-9-]{36}$/i',$id) || $text==="" || strlen($text)>500 || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date) || !preg_match('/^\d{2}:\d{2}$/',$time)) throw new InvalidArgumentException("A task has incomplete or invalid details.");
            $owner=$pdo->prepare("SELECT user_id FROM tasks WHERE id=?");$owner->execute([$id]);$existing=$owner->fetchColumn();
            if ($existing!==false && (int)$existing!==$userId) throw new DomainException("Task conflict.");
            if ($existing===false) $pdo->prepare("INSERT INTO tasks(id,user_id,task_text,due_date,due_time,completed,reminder_sent,overdue_alert_sent) VALUES(?,?,?,?,?,?,?,?)")->execute([$id,$userId,$text,$date,$time,!empty($task["completed"]),!empty($task["reminderSent"]),!empty($task["overdueAlertSent"])]);
            else $pdo->prepare("UPDATE tasks SET task_text=?,due_date=?,due_time=?,completed=?,reminder_sent=?,overdue_alert_sent=? WHERE id=? AND user_id=?")->execute([$text,$date,$time,!empty($task["completed"]),!empty($task["reminderSent"]),!empty($task["overdueAlertSent"]),$id,$userId]);
        }
        $pdo->commit(); json_response(["saved"=>true]);
    } catch (Throwable $e) { $pdo->rollBack(); if ($e instanceof InvalidArgumentException) json_response(["error"=>$e->getMessage()],422); if ($e instanceof DomainException) json_response(["error"=>$e->getMessage()],409); throw $e; }
}
if ($_SERVER["REQUEST_METHOD"] === "DELETE") {
    $id=(string)($body["id"]??""); if(!preg_match('/^[a-f0-9-]{36}$/i',$id))json_response(["error"=>"Invalid task ID."],422);
    $pdo->prepare("DELETE FROM tasks WHERE id=? AND user_id=?")->execute([$id,$userId]);json_response(["deleted"=>true]);
}
header("Allow: GET, POST, DELETE");json_response(["error"=>"Method not allowed."],405);