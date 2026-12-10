<?php
require_once '../includes/dbh.php';
session_unset();
session_destroy();
header("Location: " . BASE_URL . "index.php");
exit;