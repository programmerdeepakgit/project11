<?php
require_once __DIR__ . '/app/bootstrap.php';
use App\Core\Database;

header('Content-Type: application/xml; charset=UTF-8');
$pdo = Database::pdo();
$services = $pdo->query("SELECT slug FROM services WHERE is_published = 1 AND deleted_at IS NULL")->fetchAll();
$doctors = $pdo->query("SELECT slug FROM doctors WHERE is_published = 1 AND is_active = 1")->fetchAll();

$urls = [
    base_url('index.php'),
    base_url('about.php'),
    base_url('services.php'),
    base_url('pricing.php'),
    base_url('doctors.php'),
    base_url('gallery.php'),
    base_url('book.php'),
    base_url('check-report.php'),
    base_url('contact.php'),
];
foreach ($services as $s) {
    $urls[] = base_url('services/' . $s['slug'] . '.php');
}
foreach ($doctors as $d) {
    $urls[] = base_url('doctor.php?slug=' . $d['slug']);
}

echo '<?xml version="1.0" encoding="UTF-8"?>';
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach ($urls as $u) {
    echo '<url><loc>' . htmlspecialchars($u, ENT_XML1) . '</loc></url>';
}
echo '</urlset>';
