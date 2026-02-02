<?php
// Helper function to normalize SIP number (remove SIP prefix for comparison)
function normalizeSipForLookup($sip) {
    $sip = trim($sip ?? '');
    if ($sip === '') return '';
    // Remove "SIP" prefix (case insensitive) and spaces
    $sip = preg_replace('/^sip\s*/i', '', $sip);
    return str_replace(' ', '', $sip);
}

// Helper function to extract numeric value (removes leading zeros)
function getNumericValue($str) {
    $str = trim($str ?? '');
    if ($str === '') return 0;
    // Remove "SIP" prefix and get numeric part
    $str = preg_replace('/^sip\s*/i', '', $str);
    $str = preg_replace('/\D/', '', $str); // Remove non-digits
    return (int)$str; // Cast to int to remove leading zeros
}

// Helper function to check if a SIP number is in a range folder
function isSipInRange($sipNumber, $folderName) {
    // Handle folders like "SIP01 TO 437"
    // Extract start and end numbers from range folders
    if (preg_match('/SIP\s*(\d+)\s+TO\s+(\d+)/i', $folderName, $matches)) {
        $startNum = (int)$matches[1];
        $endNum = (int)$matches[2];
        $sipNum = getNumericValue($sipNumber);
        return ($sipNum >= $startNum && $sipNum <= $endNum);
    }
    return false;
}

// Get SIP number from URL
if (!isset($_GET['sip'])) die("No SIP selected.");
$sip = $_GET['sip'];

// Normalize SIP number for lookup
$sipNormalized = normalizeSipForLookup($sip);
$sipNumeric = getNumericValue($sip);

// Base folder path
$baseFolder = __DIR__ . "/SIP Record/";

// Scan for folders that match the SIP number
// First, check top-level folders, then check subfolders
$matchedFolders = [];
if (is_dir($baseFolder)) {
    $directories = glob($baseFolder . "*", GLOB_ONLYDIR);
    
    foreach ($directories as $dir) {
        $folderName = basename($dir);
        
        // Check if this is a range folder (like "SIP01 TO 437")
        if (isSipInRange($sip, $folderName)) {
            // This is a range folder, check for subfolders matching the SIP
            $subdirs = glob($dir . DIRECTORY_SEPARATOR . "*", GLOB_ONLYDIR);
            foreach ($subdirs as $subdir) {
                $subdirName = basename($subdir);
                // Check if subfolder name contains the SIP number
                $subdirSipNum = getNumericValue($subdirName);
                if ($subdirSipNum === $sipNumeric || 
                    stripos($subdirName, $sipNormalized) !== false ||
                    stripos($subdirName, $sip) !== false) {
                    $matchedFolders[] = rtrim($subdir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
                }
            }
        } else {
            // Direct match - check if folder name matches SIP
            $folderSipNum = getNumericValue($folderName);
            if ($folderSipNum === $sipNumeric || 
                stripos($folderName, $sip) !== false ||
                stripos($folderName, $sipNormalized) !== false) {
                $matchedFolders[] = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            }
        }
    }
}

if (empty($matchedFolders)) {
    // Provide helpful error message
    $errorMsg = "No folder found for SIP: " . htmlspecialchars($sip);
    if (is_dir($baseFolder)) {
        $allFolders = glob($baseFolder . "*", GLOB_ONLYDIR);
        if (!empty($allFolders)) {
            $errorMsg .= "<br><br>Available folders: <br>";
            foreach ($allFolders as $f) {
                $errorMsg .= "- " . htmlspecialchars(basename($f)) . "<br>";
            }
        }
    }
    die($errorMsg);
}

// Take the first matched folder
$folder = $matchedFolders[0];
$companyName = basename($folder);

// Allowed file types
$allowedExt = ['jpg','jpeg','png','gif','pdf','doc','docx'];

// Collect all files from multiple possible locations
$files = [];

// Helper function to recursively search for files
function findFilesRecursively($dir, $extensions, $files = []) {
    if (!is_dir($dir)) return $files;
    
    $items = scandir($dir);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        
        $path = $dir . $item;
        if (is_dir($path)) {
            $files = findFilesRecursively($path . DIRECTORY_SEPARATOR, $extensions, $files);
        } elseif (is_file($path)) {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (in_array($ext, $extensions)) {
                $files[] = $path;
            }
        }
    }
    return $files;
}

// Recursively search for all files in the folder and subdirectories
// This handles files directly in folder, in "scanned_document" subfolder, or anywhere else
$files = findFilesRecursively($folder, $allowedExt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Scanned Documents - <?= htmlspecialchars($companyName) ?></title>
<style>
body { font-family: Arial, sans-serif; padding:20px; background:#eef2f6; }
h2 { text-align:center; margin-bottom:20px; color:#0a3d62; }
.gallery { display:flex; flex-wrap:wrap; gap:10px; justify-content:center; }
.gallery .item { border:1px solid #ccc; border-radius:5px; padding:5px; background:white; width:200px; text-align:center; }
.gallery img { max-width:100%; height:auto; border-radius:5px; cursor:pointer; transition: transform 0.2s; }
.gallery img:hover { transform: scale(1.05); }
.file-link { display:block; margin-top:5px; color:#0a3d62; text-decoration:none; font-size:14px; }
.file-link:hover { text-decoration:underline; }
.button-bar { text-align:center; margin-top:20px; }
.button-bar a { text-decoration:none; color:white; background:#0a3d62; padding:10px 18px; border-radius:5px; margin:0 8px; cursor:pointer; }
.button-bar a:hover { background:#062c49; }
</style>
</head>
<body>

<h2>Scanned Documents - <?= htmlspecialchars($companyName) ?></h2>

<div class="gallery">
<?php
if (!empty($files)) {
    foreach ($files as $file) {
        $filename = basename($file);
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        
        // Generate correct relative path from project root for web URL
        // Get relative path from project directory
        $projectRoot = str_replace('\\', '/', __DIR__);
        $filePath = str_replace('\\', '/', $file);
        
        // Calculate relative path
        $relativePath = str_replace($projectRoot . '/', '', $filePath);
        
        // For URL, use forward slashes
        $fileURL = $relativePath;

        echo "<div class='item'>";
        if (in_array($ext, ['jpg','jpeg','png','gif'])) {
            echo "<a href='$fileURL' target='_blank'><img src='$fileURL' alt='Document'></a>";
        } else {
            echo "<a class='file-link' href='$fileURL' target='_blank'>📄 $filename</a>";
        }
        echo "</div>";
    }
} else {
    echo "<p style='text-align:center; color:#555;'>No documents uploaded for this SIP.</p>";
}
?>
</div>

<div class="button-bar">
    <a href="javascript:history.back()">Back to Dashboard</a>
</div>

</body>
</html>
