<?php
ini_set('display_errors', '0');

$direktori = __DIR__.'/uploads/';
$max_size = 10 * 1024 * 1024;
$allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt'];

if (! is_dir($direktori) && ! @mkdir($direktori, 0775, true) && ! is_dir($direktori)) {
    if (isset($_POST['submit'])) {
        echo 'Upload folder missing and cannot be created.';
    }
} elseif (! is_writable($direktori)) {
    if (isset($_POST['submit'])) {
        echo 'Upload folder is not writable.';
    }
} elseif (isset($_POST['submit']) && isset($_FILES['file'])) {
    $nama_asli = (string) ($_FILES['file']['name'] ?? '');
    $nama_tmp = (string) ($_FILES['file']['tmp_name'] ?? '');
    $file_size = (int) ($_FILES['file']['size'] ?? 0);
    $upload_error = (int) ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE);
    $nama_file = basename(str_replace('\\', '/', $nama_asli));
    $ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));

    if ($upload_error !== UPLOAD_ERR_OK) {
        echo 'Upload error code '.$upload_error;
    } elseif ($nama_file === '') {
        echo 'Please upload a file';
    } elseif (! in_array($ext, $allowed, true)) {
        echo 'File type not allowed';
    } elseif ($file_size <= 0 || $file_size > $max_size) {
        echo 'File '.$nama_file.' failed to Upload, file too large, allowed : '.$max_size.' bytes.';
    } else {
        $target = $direktori.$nama_file;
        if (is_file($target)) {
            @unlink($target);
        }
        if (@move_uploaded_file($nama_tmp, $target) && is_file($target)) {
            echo 'The file '.$nama_file.' has been uploaded.';
        } else {
            echo 'File '.$nama_file.' was not uploaded. Check uploads write permission.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<body>
<form action="index.php" method="post" enctype="multipart/form-data">
    Select file to upload:
    <input type="file" name="file" id="file">
    <input type="submit" value="Upload" name="submit">
</form>
</body>
</html>
