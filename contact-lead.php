<?php
/**
 * WGATE — Per-property contact form handler.
 *
 * Receives POST from the contact form on listing.php (name + phone only),
 * logs a row into the `leads` table (see INTEGRATION.md for CREATE TABLE),
 * then redirects the visitor to WhatsApp 01129151156 (wa.me/201129151156)
 * with a pre-composed Arabic message identifying the unit and the visitor.
 *
 * No WhatsApp message is sent by the server — the redirect opens the chat
 * with the text pre-filled; the visitor presses send.
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/helpers.php';
$pdo = db();

const WG_LEAD_WHATSAPP = '201129151156';

$listingId = isset($_POST['listing_id']) ? (int) $_POST['listing_id'] : 0;
$name      = trim((string) ($_POST['name'] ?? ''));
$phone     = trim((string) ($_POST['phone'] ?? ''));

$back = 'listing.php?id=' . $listingId . '#wgContactForm';

if ($listingId <= 0 || $name === '' || $phone === '') {
    header('Location: ' . $back);
    exit;
}

/* Load listing + property for the message and the lead's broker. */
$stmt = $pdo->prepare(
    "SELECT l.id, l.property_id, l.listing_code, l.price, l.deal_type, l.publisher_user_id,
            l.title_ar, l.title_en, p.title_ar AS p_title_ar, p.title_en AS p_title_en
       FROM listings l
       JOIN properties p ON p.id = l.property_id
      WHERE l.id = ?"
);
$stmt->execute([$listingId]);
$listing = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$listing) {
    header('Location: listings.php');
    exit;
}

/* Optional free-text message (used by the broker-page form variant). */
$message = isset($_POST['message']) ? trim((string) $_POST['message']) : null;
if ($message === '') {
    $message = null;
}

/* Log the lead. broker_user_id = the listing's publisher. */
try {
    $ins = $pdo->prepare(
        "INSERT INTO leads (listing_id, property_id, broker_user_id, visitor_name, visitor_phone, message, source, created_at)
         VALUES (?, ?, ?, ?, ?, ?, 'listing', NOW())"
    );
    $ins->execute([
        $listingId,
        !empty($listing['property_id']) ? (int) $listing['property_id'] : null,
        !empty($listing['publisher_user_id']) ? (int) $listing['publisher_user_id'] : null,
        $name,
        $phone,
        $message,
    ]);
} catch (Throwable $ignored) {
    // Never block the visitor's enquiry on a logging failure.
}

/* Compose the WhatsApp message (Arabic — the receiving team works in Arabic). */
$title = (string) ($listing['title_ar'] ?: $listing['p_title_ar']);
$code  = (string) ($listing['listing_code'] ?? '');
$price = (float) $listing['price'] > 0
    ? number_format((float) $listing['price'], 0) . ' ج.م'
    : 'السعر عند الاستفسار';

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'wgate-eg.com';
$listingUrl = $scheme . '://' . $host . '/listing.php?id=' . $listingId;

$lines = [
    'طلب تواصل بخصوص وحدة على WGATE',
    'الوحدة: ' . $title,
];
if ($code !== '') {
    $lines[] = 'كود الوحدة: ' . $code;
}
$lines[] = 'السعر: ' . $price;
$lines[] = 'رابط الوحدة: ' . $listingUrl;
$lines[] = 'الاسم: ' . $name;
$lines[] = 'رقم التليفون: ' . $phone;
if ($message !== null) {
    $lines[] = 'الرسالة: ' . $message;
}

$waUrl = 'https://wa.me/' . WG_LEAD_WHATSAPP . '?text=' . urlencode(implode("\n", $lines));

header('Location: ' . $waUrl);
exit;
