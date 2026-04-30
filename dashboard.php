<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header("Location: index.php"); exit;
}
require_once 'db/config.php';
$db = getDB();

// Stats for this user
$uid = $_SESSION['user_id'];
$total = $db->prepare("SELECT COUNT(*) FROM incidents WHERE reporter_id = ?");
$total->execute([$uid]); $totalCount = $total->fetchColumn();

$open = $db->prepare("SELECT COUNT(*) FROM incidents WHERE reporter_id = ? AND status = 'open'");
$open->execute([$uid]); $openCount = $open->fetchColumn();

$resolved = $db->prepare("SELECT COUNT(*) FROM incidents WHERE reporter_id = ? AND status = 'resolved'");
$resolved->execute([$uid]); $resolvedCount = $resolved->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CyberGuard — Employee Dashboard</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Segoe UI', sans-serif; background: #f1efe8; min-height: 100vh; }
.topbar { background: #0a1628; padding: 0 2rem; height: 56px; display: flex; align-items: center; justify-content: space-between; }
.brand { display: flex; align-items: center; gap: 10px; }
.shield { width: 32px; height: 32px; background: #e24b4a; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 16px; }
.brand-name { color: #fff; font-size: 15px; font-weight: 600; }
.topbar-right { display: flex; align-items: center; gap: 14px; }
.alert-btn { background: rgba(226,75,74,0.2); border: 1px solid rgba(226,75,74,0.4); color: #f09595; border-radius: 20px; padding: 4px 12px; font-size: 12px; cursor: pointer; }
.user-info { color: #94a3b8; font-size: 13px; }
.logout { color: #64748b; font-size: 12px; text-decoration: none; padding: 6px 12px; border: 1px solid #1e3050; border-radius: 6px; }
.logout:hover { color: #fff; }
.tabs { background: #0f1f38; display: flex; padding: 0 2rem; border-bottom: 1px solid #1e3050; }
.tab { padding: 14px 20px; color: #64748b; cursor: pointer; border-bottom: 2px solid transparent; font-size: 14px; }
.tab.active { color: #60a5fa; border-bottom-color: #60a5fa; }
.content { max-width: 1100px; margin: 0 auto; padding: 2rem; }
.stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 1.5rem; }
.stat-card { background: #fff; border-radius: 12px; padding: 1.25rem; border: 1px solid #d3d1c7; }
.stat-label { font-size: 12px; color: #888780; margin-bottom: 6px; }
.stat-val { font-size: 30px; font-weight: 600; color: #2c2c2a; }
.stat-val.red { color: #a32d2d; }
.stat-val.green { color: #3b6d11; }
.section { background: #fff; border-radius: 12px; padding: 1.5rem; border: 1px solid #d3d1c7; margin-bottom: 1.5rem; display: none; }
.section.active { display: block; }
.section-title { font-size: 16px; font-weight: 600; color: #2c2c2a; margin-bottom: 1.25rem; }
label { font-size: 13px; color: #5f5e5a; display: block; margin-bottom: 5px; margin-top: 14px; }
input, select, textarea { width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid #d3d1c7; font-size: 14px; color: #2c2c2a; background: #fff; font-family: inherit; }
textarea { min-height: 90px; resize: vertical; }
.btn { padding: 10px 22px; border-radius: 8px; font-size: 14px; font-weight: 500; cursor: pointer; border: none; }
.btn-primary { background: #185fa5; color: #fff; }
.btn-ghost { background: transparent; border: 1px solid #d3d1c7; color: #5f5e5a; }
.incident-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.incident-table th { background: #f1efe8; padding: 10px 12px; text-align: left; font-weight: 500; color: #5f5e5a; font-size: 12px; }
.incident-table td { padding: 12px; border-bottom: 1px solid #f1efe8; color: #2c2c2a; }
.badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 500; }
.badge-red { background: #fcebeb; color: #a32d2d; }
.badge-amber { background: #faeeda; color: #854f0b; }
.badge-blue { background: #e6f1fb; color: #185fa5; }
.badge-gray { background: #f1efe8; color: #5f5e5a; }
.badge-green { background: #eaf3de; color: #3b6d11; }
.ajax-box { background: #0a1628; border-radius: 10px; padding: 1.25rem; margin-top: 1.5rem; font-family: 'Courier New', monospace; font-size: 12px; color: #7dd3fc; line-height: 1.7; }
.ajax-label { font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 6px; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.alert-box { border-left: 3px solid; border-radius: 8px; padding: 12px 16px; margin-bottom: 10px; }
.alert-box.critical { border-color: #e24b4a; background: #fcebeb; }
.alert-box.high { border-color: #ef9f27; background: #faeeda; }
.alert-box.medium { border-color: #185fa5; background: #e6f1fb; }
.alert-title { font-size: 13px; font-weight: 600; color: #2c2c2a; }
.alert-desc { font-size: 12px; color: #5f5e5a; margin-top: 4px; }
.alert-time { font-size: 11px; color: #888780; margin-top: 4px; }
.toast { position: fixed; bottom: 24px; right: 24px; background: #0a1628; color: #fff; padding: 14px 20px; border-radius: 10px; font-size: 13px; border-left: 4px solid #1d9e75; display: none; z-index: 999; }
.pulse { display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #e24b4a; animation: pulse 1.5s infinite; margin-right: 6px; }
@keyframes pulse { 0%,100%{opacity:1;transform:scale(1);}50%{opacity:0.5;transform:scale(1.3);} }
</style>
</head>
<body>
<div class="topbar">
    <div class="brand">
        <div class="shield">🛡</div>
        <div class="brand-name">CyberGuard IRS</div>
    </div>
    <div class="topbar-right">
        <div class="alert-btn" onclick="showTab('alerts')"><span class="pulse"></span>Live Alerts</div>
        <div class="user-info">👤 <?= htmlspecialchars($_SESSION['full_name']) ?></div>
        <a href="auth/logout.php" class="logout">Logout</a>
    </div>
</div>
<div class="tabs">
    <div class="tab active" onclick="showTab('dashboard')" id="t-dashboard">Dashboard</div>
    <div class="tab" onclick="showTab('report')" id="t-report">Report Incident</div>
    <div class="tab" onclick="showTab('myincidents')" id="t-myincidents">My Incidents</div>
    <div class="tab" onclick="showTab('alerts')" id="t-alerts">Threat Alerts</div>
</div>

<div class="content">
    <!-- DASHBOARD -->
    <div id="s-dashboard" class="section active">
        <div class="stats">
            <div class="stat-card"><div class="stat-label">My Total Incidents</div><div class="stat-val"><?= $totalCount ?></div></div>
            <div class="stat-card"><div class="stat-label">Open / In Review</div><div class="stat-val red"><?= $openCount ?></div></div>
            <div class="stat-card"><div class="stat-label">Resolved</div><div class="stat-val green"><?= $resolvedCount ?></div></div>
        </div>
        <div class="section active" style="margin:0;">
            <div class="section-title">Recent Incidents</div>
            <div id="dashIncidents">Loading...</div>
        </div>
    </div>

    <!-- REPORT INCIDENT -->
    <div id="s-report" class="section">
        <div class="form-row">
            <div>
                <div class="section-title">Submit Incident Report</div>
                <div class="form-row">
                    <div>
                        <label>Incident Type</label>
                        <select id="incType">
                            <option value="phishing">Phishing Attack</option>
                            <option value="malware">Malware / Ransomware</option>
                            <option value="unauthorized">Unauthorized Access</option>
                            <option value="ddos">DDoS Attack</option>
                            <option value="data_leak">Data Leak</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label>Severity</label>
                        <select id="severity">
                            <option value="critical">🔴 Critical</option>
                            <option value="high">🟠 High</option>
                            <option value="medium">🔵 Medium</option>
                            <option value="low">⚪ Low</option>
                        </select>
                    </div>
                </div>
                <label>Affected System / Department</label>
                <input type="text" id="affSys" placeholder="e.g. HR Portal, Email Server, Finance PC-07">
                <label>Incident Description</label>
                <textarea id="incDesc" placeholder="Describe what you observed, when it happened, what systems were affected..."></textarea>
                <div style="display:flex; gap:10px; margin-top:16px;">
                    <button class="btn btn-primary" onclick="submitIncident()">Submit via AJAX</button>
                    <button class="btn btn-ghost" onclick="clearForm()">Clear</button>
                </div>
            </div>
            <div>
                <div class="section-title">AJAX Request / Response</div>
                <div class="ajax-label">Request (POST → api/report_incident.php)</div>
                <div class="ajax-box" id="reqBox">// Fill form and click Submit</div>
                <div class="ajax-label" style="margin-top:14px;">Server Response (JSON)</div>
                <div class="ajax-box" id="resBox">// Response appears here...</div>
                <div id="aiBox" style="margin-top:14px; display:none;">
                    <div class="ajax-label">AI Threat Analysis</div>
                    <div class="alert-box medium" id="aiContent"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- MY INCIDENTS -->
    <div id="s-myincidents" class="section">
        <div class="section-title">My Reported Incidents</div>
        <table class="incident-table">
            <thead><tr><th>ID</th><th>Type</th><th>Severity</th><th>System</th><th>Status</th><th>Reported</th></tr></thead>
            <tbody id="myIncTable"><tr><td colspan="6" style="text-align:center;padding:20px;color:#888">Loading...</td></tr></tbody>
        </table>
    </div>

    <!-- ALERTS -->
    <div id="s-alerts" class="section">
        <div class="section-title"><span class="pulse"></span> Live Threat Alerts</div>
        <div id="alertsContainer">Loading...</div>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
const CSRF = '<?= $_SESSION['csrf_token'] ?>';

function showTab(t) {
    document.querySelectorAll('.tab').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.section').forEach(el => el.classList.remove('active'));
    document.getElementById('t-'+t).classList.add('active');
    document.getElementById('s-'+t).classList.add('active');
    if (t === 'myincidents') loadMyIncidents();
    if (t === 'alerts') loadAlerts();
    if (t === 'dashboard') loadDashIncidents();
}

function toast(msg, color) {
    const el = document.getElementById('toast');
    el.textContent = msg;
    el.style.borderLeftColor = color || '#1d9e75';
    el.style.display = 'block';
    setTimeout(() => el.style.display = 'none', 3500);
}

function submitIncident() {
    const type = document.getElementById('incType').value;
    const sev = document.getElementById('severity').value;
    const sys = document.getElementById('affSys').value.trim();
    const desc = document.getElementById('incDesc').value.trim();

    if (!sys || !desc) { toast('Please fill all fields!', '#e24b4a'); return; }

    const payload = { action:'report_incident', incident_type:type, severity:sev, affected_system:sys, description:desc, csrf_token:CSRF };
    document.getElementById('reqBox').innerText = 'POST /api/report_incident.php\n\n' + JSON.stringify(payload, null, 2);
    document.getElementById('resBox').innerText = 'Sending...';

    fetch('api/report_incident.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(data => {
        document.getElementById('resBox').innerText = JSON.stringify(data, null, 2);
        if (data.status === 'success') {
            document.getElementById('aiBox').style.display = 'block';
            const ai = data.ai_analysis;
            document.getElementById('aiContent').innerHTML =
                '<div class="alert-title">AI: ' + ai.threat_class + ' (' + Math.round(ai.confidence*100) + '% confidence)</div>' +
                '<div class="alert-desc" style="margin-top:6px;">' + ai.recommendation + '</div>';
            toast('✓ Incident ' + data.incident_id + ' submitted!', data.severity === 'critical' ? '#e24b4a' : '#1d9e75');
        } else {
            toast('Error: ' + data.message, '#e24b4a');
        }
    })
    .catch(() => toast('Network error. Check server.', '#e24b4a'));
}

function clearForm() {
    document.getElementById('affSys').value = '';
    document.getElementById('incDesc').value = '';
    document.getElementById('reqBox').innerText = '// Fill form and click Submit';
    document.getElementById('resBox').innerText = '// Response appears here...';
    document.getElementById('aiBox').style.display = 'none';
}

function loadMyIncidents() {
    fetch('api/fetch_incidents.php?scope=mine', { headers: { 'X-CSRF-Token': CSRF } })
    .then(r => r.json())
    .then(data => {
        const tb = document.getElementById('myIncTable');
        if (!data.incidents || data.incidents.length === 0) {
            tb.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:20px;color:#888">No incidents reported yet.</td></tr>';
            return;
        }
        tb.innerHTML = data.incidents.map(i => `
            <tr>
                <td style="font-weight:500">${i.incident_code}</td>
                <td>${formatType(i.incident_type)}</td>
                <td>${sevBadge(i.severity)}</td>
                <td>${i.affected_system}</td>
                <td>${statusBadge(i.status)}</td>
                <td style="color:#888">${i.reported_at}</td>
            </tr>`).join('');
    });
}

function loadDashIncidents() {
    fetch('api/fetch_incidents.php?scope=mine&limit=5', { headers: { 'X-CSRF-Token': CSRF } })
    .then(r => r.json())
    .then(data => {
        const el = document.getElementById('dashIncidents');
        if (!data.incidents || data.incidents.length === 0) {
            el.innerHTML = '<p style="color:#888;font-size:13px;">No incidents yet. <a href="#" onclick="showTab(\'report\')" style="color:#185fa5;">Report one?</a></p>';
            return;
        }
        el.innerHTML = '<table class="incident-table"><thead><tr><th>ID</th><th>Type</th><th>Severity</th><th>System</th><th>Status</th></tr></thead><tbody>' +
            data.incidents.map(i => `<tr>
                <td style="font-weight:500">${i.incident_code}</td>
                <td>${formatType(i.incident_type)}</td>
                <td>${sevBadge(i.severity)}</td>
                <td>${i.affected_system}</td>
                <td>${statusBadge(i.status)}</td>
            </tr>`).join('') + '</tbody></table>';
    });
}

function loadAlerts() {
    fetch('api/fetch_alerts.php', { headers: { 'X-CSRF-Token': CSRF } })
    .then(r => r.json())
    .then(data => {
        const el = document.getElementById('alertsContainer');
        if (!data.alerts || data.alerts.length === 0) { el.innerHTML = '<p style="color:#888;font-size:13px;">No alerts at this time.</p>'; return; }
        el.innerHTML = data.alerts.map(a => `
            <div class="alert-box ${a.alert_level}">
                <div class="alert-title">${a.title} &nbsp; <span class="badge badge-${a.alert_level==='critical'?'red':a.alert_level==='high'?'amber':'blue'}">${a.alert_level}</span></div>
                <div class="alert-desc">${a.description}</div>
                <div class="alert-time">${a.created_at}</div>
            </div>`).join('');
    });
}

function formatType(t) { return t.replace('_',' ').replace(/\b\w/g,l=>l.toUpperCase()); }
function sevBadge(s) { const m={critical:'red',high:'amber',medium:'blue',low:'gray'}; return `<span class="badge badge-${m[s]||'gray'}">${s}</span>`; }
function statusBadge(s) { const m={open:'amber',in_review:'blue',resolved:'green',closed:'gray'}; return `<span class="badge badge-${m[s]||'gray'}">${s.replace('_',' ')}</span>`; }

// Auto-refresh alerts every 10 seconds
setInterval(() => {
    if (document.getElementById('s-alerts').classList.contains('active')) loadAlerts();
}, 10000);

// Load dashboard on start
loadDashIncidents();
</script>
</body>
</html>
