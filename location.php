<?php 
include 'konek.php'; // Include the database connection file
session_start(); // Start the session

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $lat = $_POST['latitude'];
  $lng = $_POST['longitude'];
  $conn->query("INSERT INTO locations (latitude, longitude) VALUES ('$lat', '$lng')");
}

// Fetch all coordinates from the DB
$result = $conn->query("SELECT * FROM locations");
$locations = [];
while  ($row = $result->fetch(PDO::FETCH_ASSOC)) {
    $locations[] = $row;
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Leaflet City Selector</title>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">


  <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />

  <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
  <script src="https://unpkg.com/leaflet@1.9.3/dist/leaflet.js"></script>

  <style>
    #map { height: 90vh; width: 100%; }
    #citySelect {
        margin: 20px;
        font-size: 16px;
        border-radius: 5px;
        border: 1px solid #ccc;
        width: 200px;
        height: 40px;
        padding: 0 20px 0 20px;

    }

    button {
        background-color: blue;
        color: white;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        width: 60px;
        height: 33px;
        margin: 5px 0 0 250px;
    }
  </style>
</head>
<body>
  <h2>Add Location</h2>
      <form method="POST" action="">
          <label>Latitude:</label>
          <input type="text" name="latitude" required>
          <label>Longitude:</label>
          <input type="text" name="longitude" required>
          <input type="submit" value="Add Marker">
      </form>

  <select id="citySelect">
    <option value="" disabled selected>Select a city</option>
    <option value="bayambang">Bayambang</option>
    <option value="sancarlos">San Carlos City</option>
    <option value="urdaneta">Urdaneta</option>
  </select>


  <div id="map"></div>

  <script>

    const map =  L.map('map').setView([12.8797, 121.7740], 6); // Default view

    // Load OSM tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    // Add saved markers
    const locations = <?= json_encode($locations) ?>;
    locations.forEach(loc => {
        L.marker([loc.latitude, loc.longitude])
            .addTo(map)
            .bindPopup(`Lat: ${loc.latitude}, Lng: ${loc.longitude}`);
    });

    const cities = {
      bayambang: {
        coords: [15.8075, 120.4575],
        message: 
        `<strong>Welcome to Bayambang!</strong><br>
        <button onclick="alert('You clicked Bayambang!')">View</button>`
      },
      sancarlos: {
        coords: [15.92609, 120.34862],
        message:
         `<strong>Welcome to San Carlos City!</strong><br>
        <button onclick="alert('You clicked San Carlos City!')">View</button>`
      },
      urdaneta: {
        coords: [15.9759, 120.5653],
        message: 
         `<strong>Welcome to Urdaneta!</strong><br>
        <button onclick="alert('You clicked Urdaneta!')">View</button>`
      },
    };

    let currentMarker = null;

    document.getElementById('citySelect').addEventListener('change', function() {
      const selected = this.value;

      if (cities[selected]) {
        const { coords, message } = cities[selected];

        map.setView(coords, 13);

        // if (currentMarker) map.removeLayer(currentMarker);

        // currentMarker = L.marker(coords).addTo(map)
        //   .bindPopup(message)

      }
    });

  </script>

</body>
</html>