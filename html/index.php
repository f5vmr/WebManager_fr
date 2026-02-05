<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UK-Wide SvxLink Node Monitor</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Header Section -->
    <header>
        <img src="logo.png" alt="SVX Logo" class="logo">
        <div class="header-links">
            <a href="nodes.php" class="info-link">Node Information</a>
            <a href="talkgroups.php" class="info-link">Talk Groups</a>
            <a href="map.php" class="info-link">Carte Vue</a>
            <a href="downloads/index.php" class="info-link">Téléchargements</a>
            
            
        </div>
    </header>

    <!-- Main Content Section -->
    <main>
    <div style="display: flex; align-items: center; justify-content: center; gap: 15px;">
    <h1>UK-Wide SvxLink Node Moniteur</h1>
    <span id="connected-nodes-count" style="font-size: 2.5em; font-weight: bold;">0 Nodes</span>
    </div>



    <div class="container" id="nodes-container"></div>
</main>

   <!-- Centered Logo Section -->
<!-- Centered Logo Section -->
<!-- Centered Logo Section -->
<div style="width: 100%; display: flex; justify-content: center; margin: 20px 0;">
    <img src="france.png" alt="SVX Logo" style="max-width:200px; height:auto;">
</div>
    <!-- Footer Section -->
    <footer>
        <p>&copy; 2024 YorkshireSVX. All rights reserved.</p>
        <p>Powered by SvxLink | Contact: <a href="mailto:support@svxlink.uk">support@svxlink.uk</a></p>
    </footer>

    <!-- JavaScript Section -->
    <script>
let activeNodes = {};  // Store active nodes

async function fetchData() {
    try {
        const response = await fetch('status.php');  // Fetch data from status.php
        const data = await response.json();
        
        if (data.nodes) {
            updateNodes(data.nodes);  // Call function to update nodes and count
        } else {
            console.error("No 'nodes' key found in JSON response");
        }
    } catch (error) {
        console.error('Error fetching data:', error);
    }
}

// Function to update nodes and count
function updateNodes(nodes) {
    const nodesContainer = document.getElementById('nodes-container');
    nodesContainer.innerHTML = '';

    // Count nodes exactly as displayed
    const connectedCount = Object.keys(nodes).length;

    // Update the title counter
    const counterElement = document.getElementById('connected-nodes-count');
    if (counterElement) {
        counterElement.textContent = `${connectedCount} Node${connectedCount !== 1 ? 's' : ''}`;
    }

    // --- Existing node rendering loop (unchanged) ---
    for (const [key, node] of Object.entries(nodes)) {

        const isTalking = node.isTalker;

        if (isTalking) {
            if (!activeNodes[key]) {
                activeNodes[key] = {
                    startTime: new Date(),
                    timerId: null
                };
            }
        } else {
            if (activeNodes[key]) {
                clearInterval(activeNodes[key].timerId);
                delete activeNodes[key];
            }
        }

        const nodeDiv = document.createElement('div');
        nodeDiv.className = `node ${isTalking ? 'talking' : ''}`;

        const startTime = activeNodes[key]?.startTime
            ? activeNodes[key].startTime.toLocaleTimeString()
            : '';

        const talkTime = activeNodes[key]?.startTime
            ? Math.floor((new Date() - activeNodes[key].startTime) / 1000)
            : 0;

        nodeDiv.innerHTML = `
            <div class="node-summary">
                <div>
                    <span class="node-name">${key}</span>
                    <span class="node-tgs">Monitored TGs: ${node.monitoredTGs.join(', ')}</span>
                </div>
                <div class="node-time">
                    ${isTalking ? `<p><strong>Active TG:</strong> ${node.tg || 'N/A'}</p>` : ''}
                    ${isTalking ? `<p><strong>Start Talk:</strong> ${startTime}</p>` : ''}
                    ${isTalking ? `<p><strong>Talk Time:</strong> <span id="talk-time-${key}">${talkTime} seconds</span></p>` : ''}
                </div>
            </div>
        `;

        nodesContainer.appendChild(nodeDiv);

        if (isTalking && !activeNodes[key].timerId) {
            activeNodes[key].timerId = setInterval(() => {
                const elapsedTime = Math.floor((new Date() - activeNodes[key].startTime) / 1000);
                const talkTimeElement = document.getElementById(`talk-time-${key}`);
                if (talkTimeElement) {
                    talkTimeElement.textContent = `${elapsedTime} seconds`;
                }
            }, 1000);
        }
    }
}


// Start the data fetch and interval
fetchData();
setInterval(fetchData, 1000);


</script>




</body>
</html>
