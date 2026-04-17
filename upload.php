<?php
// ============================================================
//  Kabootar — File / Image upload handler
//  POST /upload.php  multipart/form-data  field: "file"
//  Requires:  Authorization: Bearer <token>
// ============================================================
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

function upOk(array $d): never  { echo json_encode(['ok'=>true]+$d,  JSON_UNESCAPED_UNICODE); exit; }
function upErr(string $m, int $c=400): never { http_response_code($c); echo json_encode(['ok'=>false,'error'=>$m]); exit; }

// ── Auth ─────────────────────────────────────────────────────
$db    = Database::getInstance();
$token = null;

// Try multiple methods (cPanel / shared hosting often strips Authorization header)
$authHeaders = [
    $_SERVER['HTTP_AUTHORIZATION'] ?? '',
    $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '',
];
if (function_exists('apache_request_headers')) {
    $ah = apache_request_headers();
    $authHeaders[] = $ah['Authorization'] ?? $ah['authorization'] ?? '';
}
foreach ($authHeaders as $auth) {
    if ($auth && preg_match('/Bearer\s+(.+)/i', $auth, $mm)) { $token = $mm[1]; break; }
}
// Query parameter fallback
if (!$token && !empty($_GET['token'])) $token = $_GET['token'];

if (!$token) upErr('Unauthorized', 401);

// Verify via sessions table (multi-device support)
$session = $db->fetchOne("SELECT user_id FROM sessions WHERE token = ? AND token_expires > NOW()", [$token]);
if (!$session) upErr('Unauthorized', 401);
$user = $db->fetchOne("SELECT id FROM users WHERE id = ?", [$session['user_id']]);
if (!$user) upErr('Unauthorized', 401);

// ── File checks ───────────────────────────────────────────────
if (!isset($_FILES['file'])) upErr('No file uploaded');

$f       = $_FILES['file'];
$errCode = $f['error'];
if ($errCode !== UPLOAD_ERR_OK) {
    $errs = [
        UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload_max_filesize',
        UPLOAD_ERR_FORM_SIZE  => 'File exceeds form MAX_FILE_SIZE',
        UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded',
        UPLOAD_ERR_NO_FILE    => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION  => 'A PHP extension stopped the upload',
    ];
    upErr($errs[$errCode] ?? "Upload error #$errCode");
}

if ($f['size'] > MAX_FILE_SIZE) upErr('File too large (max ' . (MAX_FILE_SIZE/1024/1024) . ' MB)');
if ($f['size'] === 0)           upErr('Empty file');

$origName = basename($f['name']);
$ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

// Detect type
$type = null;
if (in_array($ext, ALLOWED_EXTENSIONS['image']))  $type = 'image';
elseif (in_array($ext, ['mp4','mov','avi','webm','mkv'])) $type = 'video';
elseif (in_array($ext, ALLOWED_EXTENSIONS['file'])) $type = 'file';
else upErr("File type .$ext is not allowed");

// ── Save file ─────────────────────────────────────────────────
$subDir   = ($type === 'image') ? 'files' : 'files'; // same dir, thumbnails separate
$safeName = bin2hex(random_bytes(12)) . '.' . $ext;
$destDir  = UPLOAD_DIR . 'files/';
$destPath = $destDir . $safeName;

if (!is_dir($destDir)) mkdir($destDir, 0755, true);
if (!move_uploaded_file($f['tmp_name'], $destPath)) upErr('Could not move uploaded file');

$fileUrl = UPLOAD_URL . 'files/' . $safeName;
$thumb   = null;
$thumbUrl = null;

// ── Thumbnail for images ──────────────────────────────────────
if ($type === 'image' && extension_loaded('gd')) {
    $thumb = makeThumbnail($destPath, $ext);
    if ($thumb) $thumbUrl = UPLOAD_URL . 'thumbs/' . basename($thumb);
}

upOk([
    'file_path'  => $fileUrl,
    'file_name'  => $origName,
    'file_size'  => (int)$f['size'],
    'msg_type'   => $type,
    'thumb'      => $thumbUrl,
]);

// ── GD thumbnail generator ───────────────────────────────────
function makeThumbnail(string $srcPath, string $ext): ?string
{
    $img = null;
    try {
        $img = match($ext) {
            'jpg','jpeg' => @imagecreatefromjpeg($srcPath),
            'png'        => @imagecreatefrompng($srcPath),
            'gif'        => @imagecreatefromgif($srcPath),
            'webp'       => @imagecreatefromwebp($srcPath),
            default      => null,
        };
    } catch (Throwable) {}

    if (!$img) return null;

    $origW = imagesx($img);
    $origH = imagesy($img);

    [$tw, $th] = calcThumbSize($origW, $origH, THUMB_WIDTH, THUMB_HEIGHT);

    $thumb = imagecreatetruecolor($tw, $th);

    // Preserve transparency for PNG/GIF
    if (in_array($ext, ['png','gif','webp'])) {
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        $transparent = imagecolorallocatealpha($thumb, 0, 0, 0, 127);
        imagefilledrectangle($thumb, 0, 0, $tw, $th, $transparent);
    }

    imagecopyresampled($thumb, $img, 0, 0, 0, 0, $tw, $th, $origW, $origH);
    imagedestroy($img);

    $thumbDir  = UPLOAD_DIR . 'thumbs/';
    if (!is_dir($thumbDir)) mkdir($thumbDir, 0755, true);
    $thumbName = 'th_' . bin2hex(random_bytes(8)) . '.' . ($ext === 'gif' ? 'jpg' : $ext);
    $thumbPath = $thumbDir . $thumbName;

    $saved = match($ext) {
        'jpg','jpeg' => imagejpeg($thumb, $thumbPath, 80),
        'png'        => imagepng($thumb, $thumbPath, 7),
        'gif'        => imagejpeg($thumb, $thumbPath, 80), // convert gif-thumb to jpg
        'webp'       => imagewebp($thumb, $thumbPath, 80),
        default      => false,
    };

    imagedestroy($thumb);
    return $saved ? $thumbPath : null;
}

function calcThumbSize(int $w, int $h, int $maxW, int $maxH): array
{
    if ($w <= $maxW && $h <= $maxH) return [$w, $h];
    $ratio = min($maxW / $w, $maxH / $h);
    return [(int)round($w * $ratio), (int)round($h * $ratio)];
}
