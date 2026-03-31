<?php
ob_start(); 
session_start();
include 'db.php';

?>

<div>
    <h2>Hello</h2>
</div>
<?php 
$page_content = ob_get_clean(); 
include 'navro.php'; 
?>