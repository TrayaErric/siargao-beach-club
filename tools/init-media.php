<?php
// Creates the original photo for each slot (media/<slot>.jpg|png|mp4) from the source files
// listed in _src/slots.json, cropped/resized to the slot's fixed size.
// These originals are what the website shows until a new photo is uploaded in the admin,
// and what the admin's "Reset" button goes back to.
//
//   php tools/init-media.php          only creates files that don't exist yet
//   php tools/init-media.php --force  regenerates every original from its source photo
declare(strict_types=1);
require __DIR__ . '/../admin/lib.php';

if (PHP_SAPI !== 'cli') {
    exit("Run this from the command line.\n");
}
$force = in_array('--force', $argv, true);
$slots = json_decode((string) file_get_contents(SITE_ROOT . '/_src/slots.json'), true);
$made = 0;

foreach ($slots as $slot) {
    $source = SITE_ROOT . '/' . $slot['source'];
    $target = SITE_ROOT . '/' . $slot['file'];
    if (!$force && is_file($target)) {
        continue;
    }
    if (!is_file($source)) {
        fwrite(STDERR, "missing source photo: {$slot['source']} ({$slot['id']})\n");
        continue;
    }
    if ($slot['type'] === 'video') {
        copy($source, $target);
    } else {
        process_image($source, $target, (int) $slot['width'], (int) $slot['height'], $slot['format'] ?? 'jpg', $slot['fit'] ?? 'cover');
    }
    $made++;
}
echo "Done: {$made} original file(s) generated (" . count($slots) . " slots).\n";
