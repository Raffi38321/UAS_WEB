<?php
require_once '../config.php';
header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
  case 'stats':
    $db = getDB();
    echo json_encode([
      'total'    => $db->query("SELECT COUNT(*) FROM laporan")->fetchColumn(),
      'menunggu' => $db->query("SELECT COUNT(*) FROM laporan WHERE status='menunggu'")->fetchColumn(),
      'diproses' => $db->query("SELECT COUNT(*) FROM laporan WHERE status='diproses'")->fetchColumn(),
      'selesai'  => $db->query("SELECT COUNT(*) FROM laporan WHERE status='selesai'")->fetchColumn(),
    ]);
    break;

  case 'chart_harian':
    $db = getDB();
    $data = [];
    for ($i = 29; $i >= 0; $i--) {
      $d = date('Y-m-d', strtotime("-$i days"));
      $r = $db->prepare("SELECT COUNT(*) FROM laporan WHERE DATE(tanggal_laporan)=?");
      $r->execute([$d]);
      $data[] = ['tanggal' => date('d/m', strtotime("-$i days")), 'total' => (int)$r->fetchColumn()];
    }
    echo json_encode($data);
    break;

  case 'reverse_geocode':
    $lat = floatval($_GET['lat'] ?? 0);
    $lng = floatval($_GET['lng'] ?? 0);
    if ($lat && $lng) {
      $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat=$lat&lon=$lng&accept-language=id";
      $ctx = stream_context_create(['http'=>['header'=>'User-Agent: LaporSampahApp/1.0']]);
      $res = @file_get_contents($url, false, $ctx);
      echo $res ?: '{"error":"gagal"}';
    }
    break;

  default:
    echo json_encode(['error' => 'Action tidak valid']);
}
?>
