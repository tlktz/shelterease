<?php
include 'connection.php';

// Fetch evacuation locations
$stmt = $conn->prepare("
    SELECT 
      ei.evac_name,
      ea.evac_latitude AS latitude,
      ea.evac_longitude AS longitude
    FROM 
      evacuation_info ei
    INNER JOIN 
      evacuation_address ea ON ei.evac_id = ea.evac_id
");
$stmt->execute();
$locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Evacuees per month in 2025
$year = '2025';
$evacueeMonthlyCounts = [];
for ($m = 1; $m <= 12; $m++) {
    $monthKey = sprintf("%s-%02d", $year, $m);
    $evacueeMonthlyCounts[$monthKey] = 0;
}

$stmt = $conn->prepare(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS total
     FROM evacuee_info
     WHERE DATE_FORMAT(created_at, '%Y') = :year
     GROUP BY month
     ORDER BY month"
);
$stmt->execute(['year' => $year]);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $evacueeMonthlyCounts[$row['month']] = (int) $row['total'];
}

$evacueeLabels = array_map(function($monthKey) {
    $timestamp = strtotime($monthKey . '-01');
    return date('M', $timestamp);
}, array_keys($evacueeMonthlyCounts));

$evacueeCounts = array_values($evacueeMonthlyCounts);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Evacuee Report</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.3/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.3/dist/leaflet.js"></script>
    <style>
      h2 { font-size: 20px; }
      #map {
        width: 350px;
        height: 300px;
        margin: 10px 0;
        border-radius: 5px;
      }
      .leaflet-control-attribution, .leaflet-control-zoom {
        display: none;
      }
    </style>
</head>
<body>
  <div class="container" style="display: flex; margin-top: 40px; gap: 50px; justify-content: center;">

    <div>
        <h2 style="justify-self: center; font-weight: 600;">Evacuations in Pangasinan</h2>
        <div id="map"></div>
    </div>
  </div>

  <script>
    // Bar Chart - Evacuees Per Month
    // Leaflet Map - Evacuation Locations
    const pangasinanLatLng = [15.8949, 120.2863];
    const map = L.map('map', {
      center: pangasinanLatLng,
      zoom: 10,
      minZoom: 9,
      maxBounds: [
        [15.0, 119.3],
        [16.9, 121.3]
      ],
      maxBoundsViscosity: 1.0
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    // Add markers from PHP data
    const locations = <?= json_encode($locations) ?>;
    locations.forEach(loc => {
      L.marker([loc.latitude, loc.longitude])
        .addTo(map)
        .bindPopup(`<strong>${loc.evac_name}</strong>`);
    });

    map.zoomControl.remove();
    L.control.zoom({ position: 'topleft' }).addTo(map);
  </script>
</body>
</html>
