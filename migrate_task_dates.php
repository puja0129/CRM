<?php
require 'config.php';

try {
    // Add assigned_date and completed_date columns if they don't exist
    $cols = $pdo->query("SHOW COLUMNS FROM tasks")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('assigned_date', $cols)) {
        $pdo->exec("ALTER TABLE tasks ADD COLUMN assigned_date DATE NULL DEFAULT NULL AFTER status");
        echo "Added assigned_date column\n";
    } else {
        echo "assigned_date already exists\n";
    }
    
    if (!in_array('completed_date', $cols)) {
        $pdo->exec("ALTER TABLE tasks ADD COLUMN completed_date DATETIME NULL DEFAULT NULL AFTER assigned_date");
        echo "Added completed_date column\n";
    } else {
        echo "completed_date already exists\n";
    }

    // Set assigned_date = task_date for existing tasks that don't have it
    $pdo->exec("UPDATE tasks SET assigned_date = task_date WHERE assigned_date IS NULL");
    echo "Updated existing tasks with assigned_date = task_date\n";

    // Set completed_date for existing Done tasks
    $pdo->exec("UPDATE tasks SET completed_date = NOW() WHERE status = 'Done' AND completed_date IS NULL");
    echo "Updated existing Done tasks with completed_date\n";

    echo "\nMigration complete!";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
