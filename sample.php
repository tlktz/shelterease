<?php
  include 'connection.php';
  session_start();

  // fetch all evac points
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.3/dist/leaflet.js"></script>
    <title>Document</title>
</head>
<style>
    #map {
      display: flex;
      align-self: center;
      justify-self: center;
      width: 80%;
      height: 80vh;
    }
</style>
<body>
    <div id="map"></div>

    <script>
    const map =  L.map('map').setView([12.8797, 121.7740], 6); // Default view

// Load OSM tiles
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

// Add saved markers

// after you’ve done: const map = L.map('map')…
const locations = <?= json_encode($locations) ?>;
locations.forEach(loc => {
  L.marker([loc.latitude, loc.longitude])
    .addTo(map)
    .bindPopup(`<strong>${loc.evac_name}</strong>`);
});

// disable the default
map.zoomControl.remove();

// add it elsewhere
L.control.zoom({
  position: 'bottomright'  // or 'topleft', 'topright', 'bottomleft'
}).addTo(map);

let currentMarker = null;

document.getElementById('citySelect').addEventListener('change', function() {
  const selected = this.value;

  if (cities[selected]) {
    const { coords, message } = cities[selected];

    map.setView(coords, 13);
  }
});
  </script>
</body>
</html>