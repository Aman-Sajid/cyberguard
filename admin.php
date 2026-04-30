<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php"); exit;
}
require_once 'db/config.php';
$db = getDB();

$total     = $db->query("SELECT COUNT(*) FROM incidents")->fetchColumn();
$open      = $db->query("SELECT COUNT(*) FROM incidents WHERE status='open'")->fetchColumn();
$inReview  = $db->query("SELECT COUNT(*) FROM incidents WHERE status='in_review'")->fetchColumn();
$resolved  = $db->query("SELECT COUNT(*) FROM incidents WHERE status IN ('resolved','closed')")->fetchColumn();
$critical  = $db->query("SELECT COUNT(*) FROM incidents WHERE severity='critical' AND status!='resolved'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CyberGuard — Admin Panel</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Segoe UI', sans-serif; background: #0a1628; min-height: 100vh; }
.sidebar { width: 220px; background: #050d1a; position: fixed; top: 0; left: 0; height: 100vh; border-right: 1px solid #1e3050; display: flex; flex-direction: column; }
.sidebar-brand { padding: 1.5rem; border-bottom: 1px solid #1e3050; }
.brand-icon { width: 38px; height: 38px; background: #e24b4a; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; margin-bottom: 8px; }
.brand-name { color: #fff; font-size: 14px; font-weight: 600; }
.brand-role { color: #64748b; font-size: 11px; margin-top: 2px; }
.nav { flex: 1; padding: 1rem 0; }
.nav-item { display: flex; align-items: center; gap: 10px; padding: 11px 1.5rem; color: #64748b; cursor: pointer; font-size: 14px; transition: all 0.2s; border-left: 3px solid transparent; }
.nav-item:hover { color: #94a3b8; background: rgba(255,255,255,0.03); }
.nav-item.active { color: #60a5fa; background: rgba(96,165,250,0.08); border-left-color: #60a5fa; }
.nav-icon { font-size: 16px; }
.sidebar-footer { padding: 1rem 1.5rem; border-top: 1px solid #1e3050; }
.admin-user { color: #94a3b8; font-size: 12px; margin-bottom: 8px; }
.logout-btn { display: block; color: #64748b; font-size: 12px; text-decoration: none; padding: 6px 12px; border: 1px solid #1e3050; border-radius: 6px; text-align: center; }
.logout-btn:hover { color: #f09595; border-color: rgba(226,75,74,0.4); }
.main { margin-left: 220px; min-height: 100vh; background: #f1efe8; }
.topbar { background: #0f1f38; padding: 0 2rem; height: 56px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #1e3050; }
.page-title { color: #fff; font-size: 15px; font-weight: 500; }
.live-chip { display: flex; align-items: center; gap: 6px; background: rgba(226,75,74,0.15); border: 1px solid rgba(226,75,74,0.3); border-radius: 20px; padding: 4px 12px; font-size: 12px; color: #f09595; }
.pulse { display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: #e24b4a; animation: pulse 1.5s infinite; }
@keyframes pulse { 0%,100%{opacity:1;transform:scale(1);}50%{opacity:0.5;transform:scale(1.3);} }
.content { padding: 2rem; }
.section { display: none; }
.section.active { display: block; }
.stats { display: grid; grid-template-columns: repeat(5, 1fr); gap: 1rem; margin-bottom: 1.5rem; }
.stat-card { background: #fff; border-radius: 12px; padding: 1.2rem; border: 1px solid #d3d1c7; }
.stat-label { font-size: 11px; color: #888780; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px; }
.stat-val { font-size: 28px; font-weight: 600; color: #2c2c2a; }
.stat-val.red { color: #a32d2d; }
.stat-val.green { color: #3b6d11; }
.stat-val.amber { color: #854f0b; }
.stat-val.blue { color: #185fa5; }
.card { background: #fff; border-radius: 12px; padding: 1.5rem; border: 1px solid #d3d1c7; margin-bottom: 1.5rem; }
.card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem; }
.card-title { font-size: 15px; font-weight: 600; color: #2c2c2a; }
.badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 500; }
.badge-red { background: #fcebeb; color: #a32d2d; }
.badge-amber { background: #faeeda; color: #854f0b; }
.badge-blue { background: #e6f1fb; color: #185fa5; }
.badge-gray { background: #f1efe8; color: #5f5e5a; }
.badge-green { background: #eaf3de; color: #3b6d11; }
table { width: 100%; border-collapse: collapse; font-size: 13px; }
th { background: #f1efe8; padding: 10px 12px; text-align: left; font-weight: 500; color: #5f5e5a; font-size: 12px; }
td { padding: 12px; border-bottom: 1px solid #f1efe8; color: #2c2c2a; }
.action-btn { padding: 5px 12px; border-radius: 6px; font-size: 12px; cursor: pointer; border: none; font-weight: 500; margin-right: 4px; }
.btn-review { background: #e6f1fb; color: #185fa5; }
.btn-resolve { background: #eaf3de; color: #3b6d11; }
.btn-close { background: #f1efe8; color: #5f5e5a; }
.btn { padding: 10px 20px; border-radius: 8px; font-size: 14px; font-weight: 500; cursor: pointer; border: none; }
.btn-primary { background: #185fa5; color: #fff; }
.btn-danger { background: #a32d2d; color: #fff; }
label { font-size: 13px; color: #5f5e5a; display: block; margin-bottom: 5px; margin-top: 12px; }
input, select, textarea { width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid #d3d1c7; font-size: 14px; color: #2c2c2a; background: #fff; font-family: inherit; }
textarea { min-height: 80px; resize: vertical; }
.alert-box { border-left: 3px solid; border-radius: 8px; padding: 12px 16px; margin-bottom: 10px; display: flex; align-items: flex-start; justify-content: space-between; }
.alert-box.critical { border-color: #e24b4a; background: #fcebeb; }
.alert-box.high { border-color: #ef9f27; background: #faeeda; }
.alert-box.medium { border-color: #185fa5; background: #e6f1fb; }
.alert-title { font-size: 13px; font-weight: 600; color: #2c2c2a; }
.alert-desc { font-size: 12px; color: #5f5e5a; margin-top: 3px; }
.toast { position: fixed; bottom: 24px; right: 24px; background: #0a1628; color: #fff; padding: 14px 20px; border-radius: 10px; font-size: 13px; border-left: 4px solid #1d9e75; display: none; z-index: 999; min-width: 250px; }
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: none; align-items: center; justify-content: center; z-index: 500; }
.modal-overlay.show { display: flex; }
.modal { background: #fff; border-radius: 16px; padding: 2rem; width: 480px; max-width: 95vw; }
.modal-title { font-size: 16px; font-weight: 600; color: #2c2c2a; margin-bottom: 1.25rem; }
.modal-actions { display: flex; gap: 10px; margin-top: 1.25rem; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.log-entry { display: flex; gap: 12px; padding: 10px 0; border-bottom: 1px solid #f1efe8; }
.log-dot { width: 10px; height: 10px; border-radius: 50%; background: #185fa5; margin-top: 5px; flex-shrink: 0; }
.log-text { font-size: 13px; color: #2c2c2a; }
.log-sub { font-size: 11px; color: #888780; margin-top: 2px; }
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">🛡</div>
        <div class="brand-name">CyberGuard IRS</div>
        <div class="brand-role">Admin Panel</div>
    </div>
    <nav class="nav">
        <div class="nav-item active" onclick="showSection('overview')" id="n-overview"><span class="nav-icon">📊</span> Overview</div>
        <div class="nav-item" onclick="showSection('incidents')" id="n-incidents"><span class="nav-icon">🚨</span> All Incidents</div>
        <div class="nav-item" onclick="showSection('alerts')" id="n-alerts"><span class="nav-icon">⚠️</span> Threat Alerts</div>
        <div class="nav-item" onclick="showSection('broadcast')" id="n-broadcast"><span class="nav-icon">📡</span> Broadcast Alert</div>
        <div class="nav-item" onclick="showSection('logs')" id="n-logs"><span class="nav-icon">📋</span> Audit Logs</div>
    </nav>
    <div class="sidebar-footer">
        <div class="admin-user">👤 <?= htmlspecialchars($_SESSION['full_name']) ?></div>
        <a href="auth/logout.php" class="logout-btn">Logout</a>
    </div>
</div>

<!-- Main -->
<div class="main">
    <div class="topbar">
        <div class="page-title" id="pageTitle">Overview</div>
        <div class="live-chip"><span class="pulse"></span> Live Monitoring Active</div>
    </div>
    <div class="content">

        <!-- OVERVIEW -->
        <div id="s-overview" class="section active">
            <div class="stats">
                <div class="stat-card"><div class="stat-label">Total Incidents</div><div class="stat-val"><?= $total ?></div></div>
                <div class="stat-card"><div class="stat-label">Open</div><div class="stat-val amber"><?= $open ?></div></div>
                <div class="stat-card"><div class="stat-label">In Review</div><div class="stat-val blue"><?= $inReview ?></div></div>
                <div class="stat-card"><div class="stat-label">Resolved</div><div class="stat-val green"><?= $resolved ?></div></div>
                <div class="stat-card"><div class="stat-label">Critical Active</div><div class="stat-val red"><?= $critical ?></div></div>
            </div>
            <div class="card">
                <div class="card-header"><div class="card-title">Recent Incidents</div></div>
                <div id="overviewIncidents">Loading...</div>
            </div>
        </div>

        <!-- ALL INCIDENTS -->
        <div id="s-incidents" class="section">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">All Incidents</div>
                    <div style="display:flex;gap:10px;">
                        <select id="filterSev" onchange="loadIncidents()" style="width:130px;padding:6px 10px;font-size:13px;">
                            <option value="">All Severities</option>
                            <option value="critical">Critical</option>
                            <option value="high">High</option>
                            <option value="medium">Medium</option>
                            <option value="low">Low</option>
                        </select>
                        <select id="filterStatus" onchange="loadIncidents()" style="width:130px;padding:6px 10px;font-size:13px;">
                            <option value="">All Statuses</option>
                            <option value="open">Open</option>
                            <option value="in_review">In Review</option>
                            <option value="resolved">Resolved</option>
                        </select>
                    </div>
                </div>
                <table>
                    <thead><tr><th>ID</th><th>Reporter</th><th>Type</th><th>Severity</th><th>System</th><th>Status</th><th>Reported</th><th>Actions</th></tr></thead>
                    <tbody id="incidentTableBody"><tr><td colspan="8" style="text-align:center;padding:20px;color:#888">Loading...</td></tr></tbody>
                </table>
            </div>
        </div>

        <!-- THREAT ALERTS -->
        <div id="s-alerts" class="section">
            <div class="card">
                <div class="card-header"><div class="card-title">Live Threat Alerts</div><span class="badge badge-red">Auto-Refresh 10s</span></div>
                <div id="adminAlerts">Loading...</div>
            </div>
        </div>

        <!-- BROADCAST ALERT -->
        <div id="s-broadcast" class="section">
            <div class="card" style="max-width:600px;">
                <div class="card-title" style="margin-bottom:1.25rem;">Broadcast New Threat Alert</div>
                <label>Alert Title</label>
                <input type="text" id="bTitle" placeholder="e.g. Brute force attack detected on Admin Panel">
                <div class="form-row">
                    <div>
                        <label>Alert Level</label>
                        <select id="bLevel">
                            <option value="critical">🔴 Critical</option>
                            <option value="high">🟠 High</option>
                            <option value="medium">🔵 Medium</option>
                        </select>
                    </div>
                </div>
                <label>Description</label>
                <textarea id="bDesc" placeholder="Provide details about the threat, affected systems, and recommended actions..."></textarea>
                <div style="margin-top:16px; display:flex; gap:10px;">
                    <button class="btn btn-danger" onclick="broadcastAlert()">📡 Broadcast to All</button>
                </div>
                <div id="broadcastRes" style="margin-top:14px; display:none;"></div>
            </div>
        </div>

        <!-- AUDIT LOGS -->
        <div id="s-logs" class="section">
            <div class="card">
                <div class="card-header"><div class="card-title">Incident Audit Logs</div></div>
                <div id="logContainer">Loading...</div>
            </div>
        </div>

    </div>
</div>

<!-- Update Status Modal -->
<div class="modal-overlay" id="statusModal">
    <div class="modal">
        <div class="modal-title">Update Incident Status</div>
        <input type="hidden" id="modalIncId">
        <label>Incident ID</label>
        <input type="text" id="modalIncCode" readonly style="background:#f1efe8;">
        <label>New Status</label>
        <select id="modalStatus">
            <option value="open">Open</option>
            <option value="in_review">In Review</option>
            <option value="resolved">✅ Resolved</option>
            <option value="closed">Closed</option>
        </select>
        <label>Admin Note</label>
        <textarea id="modalNote" placeholder="Add investigation note or resolution summary..."></textarea>
        <div class="modal-actions">
            <button class="btn btn-primary" onclick="updateStatus()">Update Status</button>
            <button class="btn" style="background:#f1efe8;color:#5f5e5a;" onclick="closeModal()">Cancel</button>
        </div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
const CSRF = '<?= $_SESSION['csrf_token'] ?>';

function showSection(s) {
    document.querySelectorAll('.section').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
    document.getElementById('s-'+s).classList.add('active');
    document.getElementById('n-'+s).classList.add('active');
    const titles = {overview:'Overview',incidents:'All Incidents',alerts:'Threat Alerts',broadcast:'Broadcast Alert',logs:'Audit Logs'};
    document.getElementById('pageTitle').textContent = titles[s];
    if (s === 'incidents') loadIncidents();
    if (s === 'alerts') loadAdminAlerts();
    if (s === 'logs') loadLogs();
    if (s === 'overview') loadOverview();
}

function toast(msg, color) {
    const el = document.getElementById('toast');
    el.textContent = msg;
    el.style.borderLeftColor = color || '#1d9e75';
    el.style.display = 'block';
    setTimeout(() => el.style.display = 'none', 4000);
}

function formatType(t) { return t.replace('_',' ').replace(/\b\w/g,l=>l.toUpperCase()); }
function sevBadge(s) { const m={critical:'red',high:'amber',medium:'blue',low:'gray'}; return `<span class="badge badge-${m[s]||'gray'}">${s}</span>`; }
function statusBadge(s) { const m={open:'amber',in_review:'blue',resolved:'green',closed:'gray'}; return `<span class="badge badge-${m[s]||'gray'}">${s.replace('_',' ')}</span>`; }

function loadOverview() {
    fetch('api/fetch_incidents.php?scope=all&limit=8', { headers: {'X-CSRF-Token': CSRF} })
    .then(r => r.json())
    .then(data => {
        const el = document.getElementById('overviewIncidents');
        if (!data.incidents || data.incidents.length === 0) { el.innerHTML = '<p style="color:#888;font-size:13px;">No incidents yet.</p>'; return; }
        el.innerHTML = '<table><thead><tr><th>ID</th><th>Reporter</th><th>Type</th><th>Severity</th><th>Status</th><th>Actions</th></tr></thead><tbody>' +
            data.incidents.map(i => `<tr>
                <td style="font-weight:500">${i.incident_code}</td>
                <td>${i.reporter_name}</td>
                <td>${formatType(i.incident_type)}</td>
                <td>${sevBadge(i.severity)}</td>
                <td>${statusBadge(i.status)}</td>
                <td><button class="action-btn btn-review" onclick="openModal(${i.id},'${i.incident_code}','${i.status}')">Update</button></td>
            </tr>`).join('') + '</tbody></table>';
    });
}

function loadIncidents() {
    const sev = document.getElementById('filterSev').value;
    const status = document.getElementById('filterStatus').value;
    let url = 'api/fetch_incidents.php?scope=all';
    if (sev) url += '&severity='+sev;
    if (status) url += '&status='+status;

    fetch(url, { headers: {'X-CSRF-Token': CSRF} })
    .then(r => r.json())
    .then(data => {
        const tb = document.getElementById('incidentTableBody');
        if (!data.incidents || data.incidents.length === 0) {
            tb.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:20px;color:#888">No incidents found.</td></tr>';
            return;
        }
        tb.innerHTML = data.incidents.map(i => `<tr>
            <td style="font-weight:500">${i.incident_code}</td>
            <td>${i.reporter_name}</td>
            <td>${formatType(i.incident_type)}</td>
            <td>${sevBadge(i.severity)}</td>
            <td>${i.affected_system}</td>
            <td>${statusBadge(i.status)}</td>
            <td style="color:#888;font-size:12px;">${i.reported_at}</td>
            <td>
                <button class="action-btn btn-review" onclick="openModal(${i.id},'${i.incident_code}','${i.status}')">Update</button>
                ${i.status !== 'resolved' ? `<button class="action-btn btn-resolve" onclick="quickResolve(${i.id},'${i.incident_code}')">Resolve</button>` : ''}
            </td>
        </tr>`).join('');
    });
}

function loadAdminAlerts() {
    fetch('api/fetch_alerts.php', { headers: {'X-CSRF-Token': CSRF} })
    .then(r => r.json())
    .then(data => {
        const el = document.getElementById('adminAlerts');
        if (!data.alerts || data.alerts.length === 0) { el.innerHTML = '<p style="color:#888;font-size:13px;">No alerts.</p>'; return; }
        el.innerHTML = data.alerts.map(a => `
            <div class="alert-box ${a.alert_level}">
                <div>
                    <div class="alert-title">${a.title} &nbsp; <span class="badge badge-${a.alert_level==='critical'?'red':a.alert_level==='high'?'amber':'blue'}">${a.alert_level}</span></div>
                    <div class="alert-desc">${a.description}</div>
                    <div style="font-size:11px;color:#888780;margin-top:4px;">${a.created_at}</div>
                </div>
            </div>`).join('');
    });
}

function broadcastAlert() {
    const title = document.getElementById('bTitle').value.trim();
    const level = document.getElementById('bLevel').value;
    const desc  = document.getElementById('bDesc').value.trim();
    if (!title || !desc) { toast('Fill all fields first!', '#e24b4a'); return; }

    fetch('api/broadcast_alert.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
        body: JSON.stringify({ title, alert_level: level, description: desc })
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            toast('✓ Alert broadcast to all users!', level === 'critical' ? '#e24b4a' : '#ef9f27');
            document.getElementById('bTitle').value = '';
            document.getElementById('bDesc').value = '';
        } else { toast('Error: ' + data.message, '#e24b4a'); }
    });
}

function openModal(id, code, currentStatus) {
    document.getElementById('modalIncId').value = id;
    document.getElementById('modalIncCode').value = code;
    document.getElementById('modalStatus').value = currentStatus;
    document.getElementById('modalNote').value = '';
    document.getElementById('statusModal').classList.add('show');
}

function closeModal() { document.getElementById('statusModal').classList.remove('show'); }

function updateStatus() {
    const id = document.getElementById('modalIncId').value;
    const status = document.getElementById('modalStatus').value;
    const note = document.getElementById('modalNote').value.trim();

    fetch('api/update_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
        body: JSON.stringify({ incident_id: id, status, note })
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            closeModal();
            toast('✓ Status updated to: ' + status.replace('_',' '), status === 'resolved' ? '#1d9e75' : '#185fa5');
            loadIncidents();
            loadOverview();
        } else { toast('Error: ' + data.message, '#e24b4a'); }
    });
}

function quickResolve(id, code) {
    document.getElementById('modalIncId').value = id;
    document.getElementById('modalIncCode').value = code;
    document.getElementById('modalStatus').value = 'resolved';
    document.getElementById('modalNote').value = 'Issue investigated and resolved by admin team.';
    document.getElementById('statusModal').classList.add('show');
}

function loadLogs() {
    fetch('api/fetch_logs.php', { headers: {'X-CSRF-Token': CSRF} })
    .then(r => r.json())
    .then(data => {
        const el = document.getElementById('logContainer');
        if (!data.logs || data.logs.length === 0) { el.innerHTML = '<p style="color:#888;font-size:13px;">No logs yet.</p>'; return; }
        el.innerHTML = data.logs.map(l => `
            <div class="log-entry">
                <div class="log-dot"></div>
                <div>
                    <div class="log-text">${l.incident_code} — Status changed from <strong>${l.old_status || 'none'}</strong> → <strong>${l.new_status}</strong> by ${l.admin_name}</div>
                    ${l.note ? `<div class="log-sub">Note: ${l.note}</div>` : ''}
                    <div class="log-sub">${l.changed_at}</div>
                </div>
            </div>`).join('');
    });
}

// Init
loadOverview();
setInterval(() => {
    if (document.getElementById('s-alerts').classList.contains('active')) loadAdminAlerts();
}, 10000);
</script>
</body>
</html>
