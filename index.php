<?php
date_default_timezone_set('Asia/Manila');

$action = $_POST['action'] ?? "";
$filename_input_enabled = false;
$content_input_enabled = false;
$status_message = "";                 
$file_preview = "";
$just_viewed = false;

$folder = "Files/";
if (!is_dir($folder)) mkdir($folder);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = basename(trim($_POST['filename'] ?? "")); 
    $content = trim($_POST['content'] ?? "");
    $filepath = $folder . $name;

    // Enable input fields based on action
    if ($action === "create" || $action === "append") {
        $filename_input_enabled = true;
        $content_input_enabled = true;
    }
    if ($action === "view" || $action === "delete") {
        $filename_input_enabled = true;
        $content_input_enabled = false;
    }

    // CREATE FILE
    if ($action === "submit-create") {
        if (!empty($name)) {
            $file = fopen($filepath, "w");
            if ($file) {
                fwrite($file, $content);
                fclose($file);
                $status_message = "File has been successfully created.";
            } else {
                $status_message = "Unable to create file.";
            }
        } else {
            $status_message = "Please enter a file name.";
        }
    }

    // APPEND FILE
    if ($action === "submit-append") {
        if (!empty($name) && file_exists($filepath)) {
            $file = fopen($filepath, "a");
            if ($file) {
                fwrite($file, "\n" . $content);
                fclose($file);
                $status_message = "Text has been added to the file.";
            } else {
                $status_message = "Failed to open file for appending.";
            }
        } else {
            $status_message = "File does not exist or filename is empty.";
        }
    }

    // VIEW FILE
    if ($action === "submit-view") {
        if (!empty($name) && file_exists($filepath) && filesize($filepath) > 0) {
            $content = nl2br(file_get_contents($filepath));
            $file_preview = "<h3 class='preview-filename'>$name</h3>
                             <div class='preview-content'>$content</div>";
            $just_viewed = true;
            $status_message = "File contents are now displayed.";
        } else {
            $status_message = "File empty, does not exist, or filename is empty.";
        }
    }
    
    // DELETE FILE
    if ($action === "submit-delete") {
        if (!empty($name) && file_exists($filepath)) {
            unlink($filepath);
            $status_message = "File has been successfully deleted.";
        } else {
            $status_message = "File does not exist or filename is empty.";
        }
    }
}
?>


<!DOCTYPE html>
<html>
<head>
<title>File Manager</title>
<link rel="stylesheet" href="stylesheet.css">
</head>
<body>

<div class="layout">

    <!-- LEFT PANEL: FILE MANAGER -->
    <div class="file-manager">
        <h2>File Manager</h2>
        <div class="instructions">
            <i>Instruction.</i> Please choose an action to proceed.
        </div>
        <form method="POST">
            <div class="top-buttons">
                <button type="submit" name="action" value="create" class="act-btn <?= ($action === 'create') ? 'selected' : '' ?>">Create</button>
                <button type="submit" name="action" value="append" class="act-btn <?= ($action === 'append') ? 'selected' : '' ?>">Append</button>
                <button type="submit" name="action" value="view" class="act-btn <?= ($action === 'view') ? 'selected' : '' ?>">View</button>
                <button type="submit" name="action" value="delete" class="act-btn <?= ($action === 'delete') ? 'selected' : '' ?>">Delete</button>
            </div>


            <label class="<?= $filename_input_enabled ? '' : 'disabled-label' ?>">File Name:</label>
            <input type="text" name="filename" placeholder="example.txt"
                <?= $filename_input_enabled ? '' : 'disabled' ?> class="<?= $filename_input_enabled ? '' : 'disabled-field' ?>">

            <label class="<?= $content_input_enabled ? '' : 'disabled-label' ?>">File Content:</label>
            <textarea name="content" rows="5" placeholder="Write here..."
                <?= $content_input_enabled ? '' : 'disabled' ?> class="<?= $content_input_enabled ? '' : 'disabled-field' ?>"></textarea>

            <?php if ($action === "create" || $action === "append" || $action === "view" || $action === "delete"): ?>
                <div class="submit-area">
                    <button name="action" value="default" class="back-btn">Back</button>
                    <?php if ($action === "create"): ?>
                        <button name="action" value="submit-create" class="submit-btn">Create</button>
                    <?php endif; ?>
                    <?php if ($action === "append"): ?>
                        <button name="action" value="submit-append" class="submit-btn">Append</button>
                    <?php endif; ?>
                    <?php if ($action === "view"): ?>
                        <button name="action" value="submit-view" class="submit-btn">View</button>
                    <?php endif; ?>
                    <?php if ($action === "delete"): ?>
                        <button name="action" value="submit-delete" class="delete-btn">Delete</button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <!-- RIGHT PANEL: STATUS + FILE LIST -->
    <div class="right-side">

        <!-- STATUS -->
        <div class="status-box">
            <h3>Activity Status</h3>
            <div class="status-text"><?= $status_message ?></div>
        </div>

        <!-- FILE LIST -->
        <div class="file-list">
            <h3>All Files</h3>
            <ul>
                <?php
                $folder = "Files/";
                if (is_dir($folder)) {
                    $files = array_diff(scandir($folder), ['.', '..']);
                    $file_infos = [];
                    foreach ($files as $f) {
                        $filepath = $folder . $f;
                        $file_infos[] = [
                            'name' => $f,
                            'mtime' => filemtime($filepath)
                        ];
                    }
                    // Sort by modified date descending (newest first)
                    usort($file_infos, function($a, $b) {
                        return $b['mtime'] - $a['mtime'];
                    });

                    foreach ($file_infos as $file) {
                        $mod_time = date("Y-m-d g:i A", $file['mtime']);
                        echo "<li>
                        <svg width='16' height='16' viewBox='0 0 24 24'
                             fill='none' stroke='currentColor' stroke-width='2'
                             stroke-linecap='round' stroke-linejoin='round'>
                            <path d='M14 2H6a2 2 0 0 0-2 2v16a2 
                                     2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z'/>
                            <polyline points='14 2 14 8 20 8'/>
                        </svg>
                        <span class='file-name'>{$file['name']}</span>
                        <span class='file-date'>$mod_time</span>
                    </li>";
                    }
                }
                ?>
            </ul>
        </div>

    </div>

</div>

<!-- FILE PREVIEW -->
<?php if ($just_viewed): ?>
<div class="static-preview">
    <?= $file_preview ?>
</div>
<?php endif; ?>

</body>
</html>
