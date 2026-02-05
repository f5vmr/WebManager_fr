<?php
// map.php - Leaflet map view for SVXReflector nodes with active talker animation
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SVXReflector Map View</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    body { margin: 0; padding: 0; font-family: Arial, sans-serif; background: #f4f4f4; }
    header {
        background: #222;
        padding: 10px;
        color: #fff;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .header-links a {
        color: #fff;
        margin-left: 20px;
        text-decoration: none;
    }
    #map { width: 100%; height: 90vh; }
    .logo { height: 45px; margin-right: 15px; }

    /* Flashing marker CSS */
    .talking-marker { 
        animation: flash 1s infinite; 
        background-color: red;
        border-radius: 50%;
        width: 12px; 
        height: 12px;
        display: block;
    }
    @keyframes flash {
        0% { opacity: 1; }
        50% { opacity: 0; }
        100% { opacity: 1; }
    }
</style>
</head>
<body>

<header>
    <img src="logo.png" alt="SVX Logo" class="logo">
    <h2>SVXReflector Carte Vue</h2>
    <div class="header-links">
        <a href="index.php">Tableua de Bord</a>
        <a href="nodes.php">Node Information</a>
        <a href="talkgroups.php">Talk Groups</a>
        <a href="downloads/index.php">Téléchargements</a>
        <a href="admin_login.php">Admin</a>
    </div>
</header>

<div id="map"></div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const map = L.map('map').setView([51.5074, -0.1278], 6); // London centre

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    let markers = {};
    let flashIntervals = {};

    async function loadNodeData() {
        try {
            const response = await fetch('status.php');
            const data = await response.json();
            console.log("Returned JSON:", data);

            if (data.nodes) {
                plotNodes(data.nodes);
            } else {
                console.error("No 'nodes' key in JSON.");
            }
        } catch (err) {
            console.error('Error loading JSON:', err);
        }
    }

   function plotNodes(nodes) {
    for (const key in markers) {
        if (!nodes[key]) {
            map.removeLayer(markers[key]);
            delete markers[key];
        }
    }

    Object.entries(nodes).forEach(([callsign, node]) => {
        let lat, lon;
console.log(
    callsign,
    "TOP:", node.lat, node.long,
    "QTH0:", node.qth?.[0]?.pos?.lat, node.qth?.[0]?.pos?.long
);

        if (node.lat && node.long) {
            lat = parseFloat(node.lat);
            lon = parseFloat(node.long);
        } else if (node.qth && node.qth[0] && node.qth[0].pos) {
            lat = parseFloat(node.qth[0].pos.lat);
            lon = parseFloat(node.qth[0].pos.long);
        } else {
            console.warn(`No coordinates for node ${callsign}`);
            return;
        }

        const isTalking = node.isTalker;

        if (!markers[callsign]) {
            markers[callsign] = L.marker([lat, lon]).addTo(map)
                .bindPopup(`<strong>${callsign}</strong><br>Lat: ${lat}<br>Lon: ${lon}`);
        } else {
            markers[callsign].setLatLng([lat, lon]);
        }

        if (isTalking) {
            markers[callsign].setIcon(L.divIcon({ className: 'talking-marker' }));
        } else {
            markers[callsign].setIcon(new L.Icon.Default());
        }
    });
}


    loadNodeData();
    setInterval(loadNodeData, 5000);
</script>

<div style="width: 100%; display: flex; justify-content: center; margin: 15px 0;">
    <img src="france.png" alt="UK Logo" style="max-width:200px; height:auto;">
</div>

</body>
</html>
