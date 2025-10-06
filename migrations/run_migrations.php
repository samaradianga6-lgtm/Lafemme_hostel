<?php
// Run migrations from the SQL file. Usage: open in browser or run php from CLI.
require dirname(__DIR__) . '/connect.php';
$file = __DIR__ . '/create_rooms_payments.sql';
if(!file_exists($file)){
    echo "Migration file not found: $file";
    exit;
}
$sql = file_get_contents($file);
try{
    // Split statements by semicolon for basic runner (doesn't handle procedures)
    $stmts = array_filter(array_map('trim', preg_split('/;\s*\n/', $sql)));
    foreach($stmts as $stmt){
        if($stmt==='') continue;
        $pdo->exec($stmt);
    }
    echo "Migrations applied successfully.";
} catch(Exception $e){
    echo "Migration error: " . $e->getMessage();
}
