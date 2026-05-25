<?php
/**
 * Centralised POST-based delete handler with CSRF protection.
 * Include this at the top of any page that needs record deletion.
 *
 * Usage (caller must define $deleteConfig before including):
 *   $deleteConfig = [
 *       'table'    => 'tblstudent',   // table to delete from
 *       'column'   => 'ID',           // primary key column
 *       'redirect' => 'manage-students.php',
 *       'label'    => 'Student record',
 *   ];
 */

// Generate CSRF token once per session
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_delete_id'])) {
    // 1. Verify CSRF token
    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit('Forbidden: invalid CSRF token.');
    }

    // 2. Validate ID is a positive integer
    $deleteId = filter_var($_POST['_delete_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($deleteId === false) {
        echo '<script>Swal.fire({icon:"error",title:"Error",text:"Invalid record ID.",confirmButtonColor:"#4F46E5"});</script>';
    } else {
        // 3. Whitelist table and column names (never interpolate user input)
        $table  = $deleteConfig['table'];
        $column = $deleteConfig['column'];
        $label  = $deleteConfig['label'] ?? 'Record';

        $sql   = "DELETE FROM `{$table}` WHERE `{$column}` = :id";
        $query = $dbh->prepare($sql);
        $query->bindParam(':id', $deleteId, PDO::PARAM_INT);

        if ($query->execute()) {
            echo '<script>
                Swal.fire({
                    icon:"success",title:"Deleted!",
                    text:"' . addslashes($label) . ' deleted successfully.",
                    timer:2000,showConfirmButton:false
                }).then(() => { window.location.href="' . addslashes($deleteConfig['redirect']) . '"; });
            </script>';
        } else {
            echo '<script>Swal.fire({icon:"error",title:"Error",text:"Failed to delete ' . addslashes($label) . '.",confirmButtonColor:"#4F46E5"});</script>';
        }
    }
}
