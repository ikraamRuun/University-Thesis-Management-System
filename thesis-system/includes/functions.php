<?php
// Reusable helpers.

/** Escape text before printing it (stops XSS). */
function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

/** Read one value from the settings table. */
function setting(mysqli $conn, string $key, string $default = ''): string
{
    $stmt = $conn->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row['setting_value'] ?? $default;
}

/** Published pages for one menu: 'nav' or 'sidebar'. */
function menu_pages(mysqli $conn, string $position): array
{
    $stmt = $conn->prepare(
        "SELECT title, slug FROM pages
         WHERE page_status = 'published' AND menu_position IN (?, 'both')
         ORDER BY sort_order, title"
    );
    $stmt->bind_param('s', $position);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
