<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avatar Usage Analytics</title>

    <!-- Design System (Phase 1 & 3) -->
    <link rel="stylesheet" href="../public/assets/css/design-tokens.css">
    <link rel="stylesheet" href="../public/assets/css/utilities.css">
    <link rel="stylesheet" href="../public/assets/css/animations.css">
    <link rel="stylesheet" href="../public/assets/css/components.css">
    <link rel="stylesheet" href="../public/assets/css/analytics-dashboard.css">

    <!-- Bootstrap CSS for responsive styling -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    
    <!-- Leaflet CSS for map -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
    
    <!-- Chart.js for time series chart -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
    
    <!-- Leaflet JS for map -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
    
    <!-- DateRangePicker for filtering -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-daterangepicker/3.0.5/daterangepicker.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-daterangepicker/3.0.5/daterangepicker.min.js"></script>
    
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f8f9fa;
        }
        
        .dashboard-container {
            padding: 20px;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            border: none;
        }
        
        .card-header {
            background-color: #fff;
            border-bottom: 1px solid #eaeaea;
            padding: 15px 20px;
            font-weight: 600;
            border-radius: 10px 10px 0 0 !important;
        }
        
        .card-body {
            padding: 20px;
        }
        
        #mapContainer {
            height: 400px;
            width: 100%;
            border-radius: 5px;
        }
        
        @media (max-width: 768px) {
            .dashboard-container {
                padding: 10px;
            }
            
            #mapContainer {
                height: 300px;
            }
        }
        
        .filters {
            background-color: #fff;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }
        
        .card-title {
            margin-bottom: 0;
            font-size: 18px;
        }
        
        .stats-container {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            flex: 1;
            min-width: 200px;
            background-color: #fff;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            text-align: center;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #4361ee;
            margin: 10px 0;
        }
        
        .stat-title {
            color: #718096;
            font-size: 14px;
        }
        
        .heat-container {
            height: 50px;
            border-radius: 5px;
            margin-top: 10px;
            background: linear-gradient(to right, 
                rgba(0, 128, 0, 0.5), 
                rgba(255, 255, 0, 0.5), 
                rgba(255, 0, 0, 0.5));
            position: relative;
        }
        
        .heat-indicator {
            position: absolute;
            top: -10px;
            width: 10px;
            height: 70px;
            background-color: rgba(0, 0, 0, 0.7);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <h1 class="mb-4 text-center">Avatar Usage Analytics</h1>
        
        <div class="filters">
            <div class="row">
                <div class="col-md-4 mb-3 mb-md-0">
                    <label for="dateRangePicker" class="form-label">Date Range:</label>
                    <input type="text" id="dateRangePicker" class="form-control" readonly>
                </div>
                <div class="col-md-4 mb-3 mb-md-0">
                    <label for="timeUnitSelector" class="form-label">Time Resolution:</label>
                    <select id="timeUnitSelector" class="form-select">
                        <option value="hour">Hourly</option>
                        <option value="day" selected>Daily</option>
                        <option value="week">Weekly</option>
                        <option value="month">Monthly</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button id="refreshBtn" class="btn btn-primary w-100">Apply Filters</button>
                </div>
            </div>
        </div>
        
        <!-- Stats Overview -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-title">Total Sessions</div>
                <div class="stat-value" id="totalSessions">0</div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Unique Locations</div>
                <div class="stat-value" id="uniqueLocations">0</div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Average Usage/Day</div>
                <div class="stat-value" id="avgUsage">0</div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Activity Level</div>
                <div class="stat-value" id="activityLevel">Moderate</div>
                <div class="heat-container">
                    <div class="heat-indicator" style="left: 50%"></div>
                </div>
            </div>
        </div>
        
        <!-- Time Series Chart Card -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title">Avatar Usage Timeline</h5>
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-outline-secondary active" id="lineChartBtn">Line</button>
                    <button type="button" class="btn btn-outline-secondary" id="areaChartBtn">Area</button>
                </div>
            </div>
            <div class="card-body">
                <div style="height: 300px; width: 100%;">
                    <canvas id="usageChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Map Card -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title">Geographic Usage Distribution</h5>
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-outline-secondary active" id="markersBtn">Markers</button>
                    <button type="button" class="btn btn-outline-secondary" id="heatmapBtn">Heatmap</button>
                </div>
            </div>
            <div class="card-body">
                <div id="mapContainer"></div>
            </div>
        </div>
    </div>
    
    <!-- JavaScript Code -->
    <script>
        // This would normally be fetched from PHP backend
        // For demonstration, we're simulating data that would come from PHP
        let avatarData = [];
        
        // Fetch data function from PHP backend
        function fetchData(uuid, startDate, endDate) {
            // Show loading indicator
            document.body.classList.add('loading');
            
            // Get the time unit from the selector
            const timeUnit = document.getElementById('timeUnitSelector').value;
            
            // Clear existing data
            avatarData = [];
            
            // Format dates for API
            const formattedStartDate = startDate ? moment(startDate).format('YYYY-MM-DD') : moment("01-01-2019", "DD-MM-YYYY").format('YYYY-MM-DD');
            const formattedEndDate = endDate ? moment(endDate).format('YYYY-MM-DD') : moment().format('YYYY-MM-DD');
            
            // Fetch data from PHP API
            const apiUrl = `/avatar/frames/analytics.php?uuid=${encodeURIComponent(uuid)}&start_date=${formattedStartDate}&end_date=${formattedEndDate}&time_unit=${timeUnit}`;
            
            fetch(apiUrl)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    // Process map data
                    if (data.map_data && Array.isArray(data.map_data)) {
                        avatarData = data.map_data.map(item => ({
                            event_time: new Date(item.event_time),
                            latitude: parseFloat(item.latitude),
                            longitude: parseFloat(item.longitude)
                        }));
                    }
                    
                    // Store timeline data for chart
                    timelineData = data.timeline || [];
                    
                    // Store stats data
                    statsData = data.stats || {};
                    
                    // Update UI with stats
                    if (statsData) {
                        document.getElementById('totalSessions').textContent = statsData.total_sessions || 0;
                        document.getElementById('uniqueLocations').textContent = statsData.unique_locations || 0;
                        document.getElementById('avgUsage').textContent = parseFloat(statsData.avg_per_day || 0).toFixed(1);
                        
                        // Set activity level
                        const activityLevel = statsData.activity_level || 'Moderate';
                        document.getElementById('activityLevel').textContent = activityLevel;
                        
                        // Set position of heat indicator
                        let heatPosition = '50%';
                        if (activityLevel === 'Low') {
                            heatPosition = '20%';
                        } else if (activityLevel === 'High') {
                            heatPosition = '80%';
                        }
                        document.querySelector('.heat-indicator').style.left = heatPosition;
                    }
                    
                    // Render visualizations
                    renderTimeseriesChart(data.timeline, data.time_unit);
                    renderMap();
                    
                    // Hide loading indicator
                    document.body.classList.remove('loading');
                })
                .catch(error => {
                    console.error('Error fetching data:', error);
                    alert('Error loading data. Please try again.');
                    document.body.classList.remove('loading');
                });
        }
        
        let usageChart;
        let timelineData = [];  // Store timeline data from API
        let statsData = {};     // Store stats data from API
        
        function renderTimeseriesChart(timeline, timeUnit) {
            const ctx = document.getElementById('usageChart').getContext('2d');
            
            // Prepare chart data from API response
            const labels = timeline ? timeline.map(item => item.period) : [];
            const counts = timeline ? timeline.map(item => item.count) : [];
            
            // Destroy existing chart if it exists
            if (usageChart) {
                usageChart.destroy();
            }
            
            // Choose type based on selected button
            const chartType = document.getElementById('areaChartBtn').classList.contains('active') ? 'line' : 'line';
            const fill = document.getElementById('areaChartBtn').classList.contains('active');
            
            // Format X-axis labels based on time unit
            let timeUnitFormat;
            switch (timeUnit) {
                case 'hour':
                    timeUnitFormat = 'MMM D, HH:00';
                    break;
                case 'day':
                    timeUnitFormat = 'MMM D, YYYY';
                    break;
                case 'week':
                    timeUnitFormat = '[Week] W, YYYY';
                    break;
                case 'month':
                    timeUnitFormat = 'MMM YYYY';
                    break;
                default:
                    timeUnitFormat = 'MMM D, YYYY';
            }
            
            // Format labels if they're date strings
            const formattedLabels = labels.map(label => {
                // Try to parse as date if it looks like a date
                if (label.match(/^\d{4}-\d{2}/) || label.match(/^\d{4}-\d{1,2}-\d{1,2}/)) {
                    return moment(label).format(timeUnitFormat);
                }
                return label;
            });
            
            // Create the chart
            usageChart = new Chart(ctx, {
                type: chartType,
                data: {
                    labels: formattedLabels,
                    datasets: [{
                        label: 'Avatar Usage',
                        data: counts,
                        backgroundColor: 'rgba(54, 162, 235, 0.2)',
                        borderColor: 'rgba(54, 162, 235, 1)',
                        borderWidth: 2,
                        tension: 0.3,
                        fill: fill,
                        pointRadius: 3,
                        pointHoverRadius: 5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                maxRotation: 45,
                                minRotation: 45
                            }
                        },
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Usage Count'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.7)',
                            padding: 10,
                            cornerRadius: 4,
                            callbacks: {
                                label: function(context) {
                                    return `Sessions: ${context.raw}`;
                                }
                            }
                        }
                    }
                }
            });
        }
        
        // Initialize map
        let map;
        let markers = [];
        let heatLayer;
        
        function renderMap() {
            // Initialize map if not already initialized
            if (!map) {
                map = L.map('mapContainer').setView([0, 0], 2);
                
                // Add tile layer (map background)
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                    maxZoom: 18
                }).addTo(map);
            }
            
            // Remove heatmap layer if exists
            if (heatLayer && map.hasLayer(heatLayer)) {
                map.removeLayer(heatLayer);
            }
            
            // Clear existing markers
            markers.forEach(marker => map.removeLayer(marker));
            markers = [];
            
            // Add markers for each data point
            avatarData.forEach(point => {
                if (point.latitude && point.longitude) {
                    const marker = L.circleMarker([point.latitude, point.longitude], {
                        radius: 5,
                        fillColor: '#4361ee',
                        color: '#3a0ca3',
                        weight: 1,
                        opacity: 0.8,
                        fillOpacity: 0.6
                    });
                    
                    // Add popup with date info
                    marker.bindPopup(`
                        <b>Date:</b> ${moment(point.event_time).format('YYYY-MM-DD')}<br>
                        <b>Time:</b> ${moment(point.event_time).format('HH:mm:ss')}<br>
                        <b>Coordinates:</b> ${point.latitude.toFixed(5)}, ${point.longitude.toFixed(5)}
                    `);
                    
                    marker.addTo(map);
                    markers.push(marker);
                }
            });
            
            // If we have data points, fit the map to show all markers
            if (markers.length > 0) {
                const markerGroup = L.featureGroup(markers);
                map.fitBounds(markerGroup.getBounds(), { padding: [30, 30] });
            }
        }
        
        // Render heatmap view
        function renderHeatmap() {
            // Check if Leaflet.heat plugin is available
            if (!L.heatLayer) {
                alert("Heatmap functionality requires Leaflet.heat plugin which is not available.");
                // Fall back to regular map
                document.getElementById('markersBtn').classList.add('active');
                document.getElementById('heatmapBtn').classList.remove('active');
                renderMap();
                return;
            }
            
            // Initialize map if not already initialized
            if (!map) {
                map = L.map('mapContainer').setView([0, 0], 2);
                
                // Add tile layer (map background)
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                    maxZoom: 18
                }).addTo(map);
            }
            
            // Clear existing markers
            markers.forEach(marker => map.removeLayer(marker));
            markers = [];
            
            // Remove existing heatmap layer if it exists
            if (heatLayer && map.hasLayer(heatLayer)) {
                map.removeLayer(heatLayer);
            }
            
            // Format data for heatmap
            const heatData = avatarData
                .filter(point => point.latitude && point.longitude)
                .map(point => [point.latitude, point.longitude, 1]); // 1 is the intensity
            
            // Create and add heatmap layer
            if (heatData.length > 0) {
                heatLayer = L.heatLayer(heatData, {
                    radius: 25,
                    blur: 15,
                    maxZoom: 10,
                    max: 1.0,
                    gradient: {0.4: 'blue', 0.6: 'cyan', 0.7: 'lime', 0.8: 'yellow', 1.0: 'red'}
                }).addTo(map);
                
                // Fit map to data bounds
                const bounds = L.latLngBounds(heatData.map(point => [point[0], point[1]]));
                map.fitBounds(bounds, { padding: [30, 30] });
            }
            
            // If we have data points, fit the map to show all markers
            if (markers.length > 0) {
                const markerGroup = L.featureGroup(markers);
                map.fitBounds(markerGroup.getBounds(), { padding: [30, 30] });
            }
        }
        
        // Aggregate data by time unit
        function aggregateDataByTimeUnit(data, timeUnit) {
            const counts = {};
            const formatString = {
                'hour': 'YYYY-MM-DD HH:00',
                'day': 'YYYY-MM-DD',
                'week': 'YYYY [W]WW',
                'month': 'YYYY-MM'
            }[timeUnit];
            
            // Count events by time period
            data.forEach(point => {
                const key = moment(point.event_time).format(formatString);
                counts[key] = (counts[key] || 0) + 1;
            });
            
            // Convert to sorted arrays for chart
            const sortedKeys = Object.keys(counts).sort();
            const sortedCounts = sortedKeys.map(key => counts[key]);
            
            return {
                labels: sortedKeys,
                counts: sortedCounts
            };
        }
        
        // Update statistics
        function updateStats() {
            // Total sessions
            document.getElementById('totalSessions').textContent = avatarData.length;
            
            // Unique locations
            const uniqueCoords = new Set(avatarData.map(d => `${d.latitude.toFixed(4)},${d.longitude.toFixed(4)}`));
            document.getElementById('uniqueLocations').textContent = uniqueCoords.size;
            
            // Average usage per day
            const dayRange = Math.round((
                Math.max(...avatarData.map(d => d.event_time.getTime())) - 
                Math.min(...avatarData.map(d => d.event_time.getTime()))
            ) / (1000 * 60 * 60 * 24)) || 1;
            
            const avgPerDay = (avatarData.length / dayRange).toFixed(1);
            document.getElementById('avgUsage').textContent = avgPerDay;
            
            // Set activity level based on average
            let activityLevel;
            let heatPosition;
            if (avgPerDay < 1) {
                activityLevel = "Low";
                heatPosition = "20%";
            } else if (avgPerDay < 3) {
                activityLevel = "Moderate";
                heatPosition = "50%";
            } else {
                activityLevel = "High";
                heatPosition = "80%";
            }
            
            document.getElementById('activityLevel').textContent = activityLevel;
            document.querySelector('.heat-indicator').style.left = heatPosition;
        }
        
        // Initialize date range picker
        $(document).ready(function() {
            // Get UUID from URL parameter
            const uuid = "<?php echo $_GET['uuid'] ?>";
            
            // Update page title with UUID
            document.title = `Avatar Analytics for ${uuid}`;
            
            // Initialize daterangepicker
            $('#dateRangePicker').daterangepicker({
                opens: 'left',
                maxDate: new Date(),
                ranges: {
                   'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                   'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                   'This Month': [moment().startOf('month'), moment().endOf('month')],
                   'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
                },
                // startDate: moment().subtract(29, 'days'),
                startDate: moment("01-01-2019", "DD-MM-YYYY"),
                endDate: moment()
            });
            
            // Event listeners for chart type toggle
            document.getElementById('lineChartBtn').addEventListener('click', function() {
                document.getElementById('lineChartBtn').classList.add('active');
                document.getElementById('areaChartBtn').classList.remove('active');
                // Re-render chart with current data
                const timeUnit = document.getElementById('timeUnitSelector').value;
                renderTimeseriesChart(timelineData, timeUnit);
            });
            
            document.getElementById('areaChartBtn').addEventListener('click', function() {
                document.getElementById('areaChartBtn').classList.add('active');
                document.getElementById('lineChartBtn').classList.remove('active');
                // Re-render chart with current data
                const timeUnit = document.getElementById('timeUnitSelector').value;
                renderTimeseriesChart(timelineData, timeUnit);
            });
            
            // Event listeners for map type toggle
            document.getElementById('markersBtn').addEventListener('click', function() {
                document.getElementById('markersBtn').classList.add('active');
                document.getElementById('heatmapBtn').classList.remove('active');
                renderMap();
            });
            
            document.getElementById('heatmapBtn').addEventListener('click', function() {
                document.getElementById('heatmapBtn').classList.add('active');
                document.getElementById('markersBtn').classList.remove('active');
                renderHeatmap();
            });
            
            // Apply button event listener
            document.getElementById('refreshBtn').addEventListener('click', function() {
                const dateRange = $('#dateRangePicker').data('daterangepicker');
                fetchData(
                    uuid,
                    dateRange.startDate.format('YYYY-MM-DD'),
                    dateRange.endDate.format('YYYY-MM-DD')
                );
            });
            
            // Time unit change listener
            document.getElementById('timeUnitSelector').addEventListener('change', function() {
                // Refresh data with new time unit
                const dateRange = $('#dateRangePicker').data('daterangepicker');
                fetchData(
                    uuid,
                    dateRange.startDate.format('YYYY-MM-DD'),
                    dateRange.endDate.format('YYYY-MM-DD')
                );
            });
            
            // Initial data fetch
            fetchData(uuid);
        });
    </script>
</body>
</html>