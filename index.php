<?php
require_once "db_connection.php";
session_start();

$dashboard_url = "";
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] == 'staff') $dashboard_url = "staff_dashboard.php";
    elseif ($_SESSION['role'] == 'organiser') $dashboard_url = "organiser_dashboard.php";
    elseif ($_SESSION['role'] == 'participant') $dashboard_url = "participant_dashboard.php";
}

$events_data = [];
$sql = "SELECT id, event_name, start_date, end_date, event_location, event_photo_path, event_info 
        FROM events WHERE status = 'approved'";
$res = $conn->query($sql);
if ($res) {
    while($row = $res->fetch_assoc()) {
        $events_data[] = [
            'id' => $row['id'],
            'title' => $row['event_name'],
            'start' => !empty($row['start_date']) ? $row['start_date'] : date('Y-m-d'),
            'end' => !empty($row['end_date']) && $row['end_date'] != '0000-00-00' ? $row['end_date'] : $row['start_date'],
            'location' => $row['event_location'],
            'img' => !empty($row['event_photo_path']) ? $row['event_photo_path'] : 'images/placeholder.png',
            'info' => mb_strimwidth(strip_tags($row['event_info']), 0, 80, "...")
        ];
    }
}

$chart_data = array_fill(1, 12, 0); 
$chart_sql = "SELECT MONTH(start_date) as m, COUNT(id) as count FROM events WHERE status = 'approved' AND start_date IS NOT NULL GROUP BY m";
$chart_res = $conn->query($chart_sql);
if ($chart_res) {
    while($row = $chart_res->fetch_assoc()) { $chart_data[(int)$row['m']] = (int)$row['count']; }
}
$chart_json = json_encode(array_values($chart_data));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>UTAR EPMS | Welcome</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/bootstrap.css">
  <link rel="stylesheet" href="Mstyle.css?v=6"> 
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <style>
      .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 10px; margin-top: 15px; }
      .calendar-day { aspect-ratio: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; background: rgba(255, 255, 255, 0.03); border-radius: 12px; cursor: pointer; transition: 0.3s; border: 1px solid transparent; position: relative; }
      .calendar-day:hover:not(.empty) { background: rgba(197, 160, 89, 0.15); border-color: rgba(197, 160, 89, 0.5); }
      .calendar-day.active { background: var(--accent-gold); color: var(--dark-green); box-shadow: 0 4px 15px rgba(197, 160, 89, 0.4); font-weight: bold;}
      .calendar-day.has-event { background: rgba(197, 160, 89, 0.1); border: 1px solid rgba(197, 160, 89, 0.3); }
      .calendar-day.active.has-event { background: var(--accent-gold); border-color: var(--accent-gold); }
      .event-dot { width: 6px; height: 6px; background: var(--accent-gold); border-radius: 50%; margin-top: 4px; }
      .calendar-day.active .event-dot { background: var(--dark-green); }
      .day-name { text-align: center; font-weight: bold; color: rgba(255, 255, 255, 0.4); font-size: 0.8rem; padding-bottom: 5px; }

      .peek-card { display: flex; background: rgba(255, 255, 255, 0.05); border-radius: 15px; overflow: hidden; margin-bottom: 15px; border: 1px solid rgba(255, 255, 255, 0.1); transition: transform 0.2s; }
      .peek-card:hover { transform: translateX(5px); background: rgba(255, 255, 255, 0.08); border-color: var(--accent-gold); }
      .peek-img { width: 100px; height: 100px; object-fit: cover; }
      .peek-content { padding: 15px; flex: 1; }
      
      .search-input { width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.2); color: white; border-radius: 10px; padding: 12px 15px; outline: none; transition: 0.3s; }
      .search-input:focus { border-color: var(--accent-gold); background: rgba(255,255,255,0.1); }
      .search-input::placeholder { color: rgba(255,255,255,0.4); }
  </style>
</head>
<body class="page-dashboard">

  <div style="display: flex; flex-direction: column; min-height: 100vh;">
    <header class="ep-navbar">
      <div class="ep-container ep-nav-inner">
        <a class="ep-brand" href="index.php"><span class="ep-brand-dot"></span> UTAR EPMS</a>
        
        <nav class="ep-nav-links" style="display: flex; gap: 15px; align-items: center;">
          <?php if ($dashboard_url): ?>
            <a class="ep-btn-gold" href="<?= $dashboard_url ?>" style="border-radius: 20px; padding: 8px 20px;">My Workspace</a>
          <?php else: ?>
            <a class="ep-btn-outline" href="login.php" style="border-radius: 20px; padding: 6px 20px; font-weight: 800;">Login</a>
            <a class="ep-btn-gold" href="register.php" style="border-radius: 20px; padding: 6px 20px; font-weight: 800;">Register</a>
          <?php endif; ?>
        </nav>
      </div>
    </header>

    <main class="ep-container" style="flex: 1; padding-top: 50px; padding-bottom: 60px;">
      
      <div class="text-center mb-5 border-bottom pb-5" style="border-color: rgba(255,255,255,0.1)!important;">
         <div class="d-inline-block mb-3" style="background: rgba(197, 160, 89, 0.15); color: var(--accent-gold); padding: 6px 18px; border-radius: 20px; font-size: 0.85rem; font-weight: 700; border: 1px solid rgba(197, 160, 89, 0.3);">
             Stretch, plan & grow
         </div>
         <h1 class="ep-hero-title" style="font-size: 3.2rem;">Welcome to <span style="color: var(--accent-gold);">UTAR Event Planning<br>Management System</span></h1>
         <p class="ep-hero-sub" style="max-width: 750px; margin: 0 auto;">Plan, organise, and participate in events with ease — built for staff, organisers, and participants.</p>
         
         <div class="row g-4 mt-4">
             <div class="col-md-4"><div class="ep-card text-center py-4"><h3 style="color: var(--accent-gold);">For Organisers</h3><p class="ep-hero-sub text-sm">Self-service tools to propose events and manage schedules.</p></div></div>
             <div class="col-md-4"><div class="ep-card text-center py-4"><h3 style="color: var(--accent-gold);">For Staff</h3><p class="ep-hero-sub text-sm">A centralized dashboard to monitor and manage approvals.</p></div></div>
             <div class="col-md-4"><div class="ep-card text-center py-4"><h3 style="color: var(--accent-gold);">For Participants</h3><p class="ep-hero-sub text-sm">Discover campus events, register in seconds, and submit feedback.</p></div></div>
         </div>
      </div>

      <div class="text-center mb-4"><h2 class="ep-hero-title">Explore <span style="color: var(--accent-gold);">Campus Life</span></h2></div>

      <div class="row g-4">
        <div class="col-lg-7">
          <div class="ep-card h-100">
            <input type="text" id="searchInput" class="search-input mb-4" placeholder="🔍 Search events by name or location..." onkeyup="filterEvents()">
            <div class="d-flex justify-content-between align-items-center mb-3">
               <h4 class="m-0 fw-bold" style="color: var(--accent-gold);"><span id="month-name"></span> <span id="year-val"></span></h4>
               <div class="d-flex gap-2">
                  <button class="ep-btn-outline" style="padding: 4px 15px; border-radius: 8px;" onclick="changeMonth(-1)">Prev</button>
                  <button class="ep-btn-outline" style="padding: 4px 15px; border-radius: 8px;" onclick="changeMonth(1)">Next</button>
               </div>
            </div>
            <div class="calendar-grid"><div class="day-name">SUN</div><div class="day-name">MON</div><div class="day-name">TUE</div><div class="day-name">WED</div><div class="day-name">THU</div><div class="day-name">FRI</div><div class="day-name">SAT</div></div>
            <div class="calendar-grid" id="calendar-body"></div>
          </div>
        </div>

        <div class="col-lg-5">
            <div class="ep-card mb-4">
                <h6 style="color: var(--accent-gold);">📈 2026 Event Trends</h6>
                <canvas id="eventChart" height="100"></canvas>
            </div>
            <div class="ep-card" style="min-height: 300px;">
                <h5 class="mb-3 border-bottom pb-2" style="color: var(--accent-gold); border-color: rgba(255,255,255,0.1)!important;" id="peek-date-label">Select a date</h5>
                <div id="peek-list">
                    <div class="text-center py-4 text-muted"><span style="font-size: 2.5rem; display: block;">🗓️</span>Click on a date with events.</div>
                </div>
            </div>
        </div>
      </div>
    </main>
    
    <footer class="ep-footer"><p>&copy; 2026 UTAR Event Planning Management System · Designed by <strong>Low Fang Jun</strong></p></footer>
  </div>

  <script>
    const allDbEvents = <?= json_encode($events_data) ?>;
    let currentFilteredEvents = [...allDbEvents]; 
    let viewDate = new Date(); 

    function renderCalendar() {
        const body = document.getElementById('calendar-body');
        body.innerHTML = '';
        const year = viewDate.getFullYear(), month = viewDate.getMonth();
        document.getElementById('month-name').innerText = viewDate.toLocaleString('en-US', { month: 'long' });
        document.getElementById('year-val').innerText = year;

        const firstDay = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();

        for (let i = 0; i < firstDay; i++) body.innerHTML += '<div class="calendar-day empty"></div>';

        for (let d = 1; d <= daysInMonth; d++) {
            const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
            const dayEvents = currentFilteredEvents.filter(e => dateStr >= e.start && dateStr <= e.end);
            
            let dayHtml = `<div class="calendar-day ${dayEvents.length > 0 ? 'has-event' : ''}" onclick="showEventsForDate('${dateStr}', this)">
                            <span style="font-size: 1.1rem;">${d}</span>`;
            if (dayEvents.length > 0) dayHtml += `<div class="event-dot"></div>`;
            dayHtml += `</div>`;
            body.innerHTML += dayHtml;
        }
    }

    function showEventsForDate(dateStr, element) {
        document.querySelectorAll('.calendar-day').forEach(el => el.classList.remove('active'));
        element.classList.add('active');
        const dayEvents = currentFilteredEvents.filter(e => dateStr >= e.start && dateStr <= e.end);
        const list = document.getElementById('peek-list');
        document.getElementById('peek-date-label').innerText = `Events on ${new Date(dateStr).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' })}`;
        list.innerHTML = '';

        if (dayEvents.length === 0) {
            list.innerHTML = '<div class="text-center py-4 text-muted">No events found.</div>';
        } else {
            dayEvents.forEach(e => {
                list.innerHTML += `
                    <div class="peek-card">
                        <img src="${e.img}" class="peek-img">
                        <div class="peek-content">
                            <h6 class="text-white mb-1">${e.title}</h6>
                            <p style="font-size:0.8rem; color:rgba(255,255,255,0.6);">📍 ${e.location}</p>
                            <a href="<?= $dashboard_url ? 'participant_dashboard.php' : 'login.php' ?>" class="ep-btn-gold" style="font-size:0.75rem; padding: 4px 12px;">View & Join</a>
                        </div>
                    </div>`;
            });
        }
    }

    function changeMonth(step) { viewDate.setMonth(viewDate.getMonth() + step); renderCalendar(); }

    function filterEvents() {
        const query = document.getElementById('searchInput').value.toLowerCase();
        currentFilteredEvents = allDbEvents.filter(e => e.title.toLowerCase().includes(query) || e.location.toLowerCase().includes(query));
        renderCalendar(); 
        document.getElementById('peek-date-label').innerText = "Select a date";
        document.getElementById('peek-list').innerHTML = `<div class="text-center py-4 text-muted">Search applied. Click a highlighted date.</div>`;
    }

    document.addEventListener('DOMContentLoaded', function() {
        renderCalendar(); 
        new Chart(document.getElementById('eventChart').getContext('2d'), {
            type: 'bar',
            data: { labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'], datasets: [{ data: <?= $chart_json ?>, backgroundColor: 'rgba(197, 160, 89, 0.8)', borderRadius: 4 }] },
            options: { plugins: { legend: { display: false } }, scales: { y: { ticks: { stepSize: 1, color: 'rgba(255,255,255,0.5)' }, grid: { color: 'rgba(255,255,255,0.1)' } }, x: { ticks: { color: 'rgba(255,255,255,0.5)' }, grid: { display: false } } } }
        });
    });
  </script>
</body>
</html>