<?php
// ============================================================
// IMS v2 — Course image lookup helper  |  includes/course_image.php
// Finds a matching picture in /pic/imscourses for a course,
// accepting <Title>.png/jpg/jpeg or <Code> <Title>.png/jpg/jpeg.
// Returns the matched filename (with extension) or null.
// ============================================================
if (!defined('IMS_ROOT')) define('IMS_ROOT', dirname(__DIR__));

function course_image_file(string $code, string $title): ?string {
    $base = preg_replace('/[\s:]+/', ' ', trim($title));
    $prefixed = trim($code . ' ' . $base);
    $candidates = [
        $base . '.png',    $base . '.jpg',    $base . '.jpeg',
        $prefixed . '.png', $prefixed . '.jpg', $prefixed . '.jpeg',
    ];
    foreach ($candidates as $name) {
        if (file_exists(IMS_ROOT . '/pic/imscourses/' . $name)) {
            return $name;
        }
    }
    return null;
}
