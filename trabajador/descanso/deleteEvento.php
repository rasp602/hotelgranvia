<?php
require_once __DIR__ . '/config.php';
$id = (int) ($_POST['id'] ?? $_REQUEST['id'] ?? 0);
$stmt = $con->prepare("DELETE FROM eventoscalendar WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
