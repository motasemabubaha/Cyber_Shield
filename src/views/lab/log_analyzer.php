<?php declare(strict_types=1); ?>
<?php require APP_ROOT . '/src/views/layout/header.php'; ?>
<div class="lab-container">
    <div class="breadcrumb">
        <a href="<?= APP_URL ?>/modules">Modules</a><span class="separator">›</span>
        <a href="<?= APP_URL ?>/module/<?= Sanitizer::html($module['slug']) ?>"><?= Sanitizer::html($module['title']) ?></a><span class="separator">›</span>
        <span>Lab</span>
    </div>
    <div class="lab-header">
        <h1>🔍 Log Analyzer Lab</h1>
        <p class="text-muted">Upload a server log file to identify suspicious activity patterns</p>
    </div>
    <div class="lab-workspace">
        <div class="upload-zone" id="uploadZone">
            <div class="upload-icon">📄</div>
            <h3>Drop your log file here</h3>
            <p>Supports .txt and .log files (max 2MB)</p>
            <input type="file" id="logFileInput" accept=".txt,.log" style="display:none">
            <button class="btn btn-accent" onclick="document.getElementById('logFileInput').click()">Browse Files</button>
        </div>
        <div class="analysis-spinner" id="analysisSpinner" style="display:none;">
            <div class="spinner"></div>
            <div class="spinner-steps">
                <div class="spinner-step" id="step1">📖 Reading log file...</div>
                <div class="spinner-step" id="step2">🔍 Parsing entries...</div>
                <div class="spinner-step" id="step3">⚠️ Detecting threats...</div>
                <div class="spinner-step" id="step4">📊 Generating report...</div>
            </div>
        </div>
        <div class="lab-results" id="labResults" style="display:none;">
            <div class="result-tabs">
                <button class="tab-btn active" onclick="showTab('summary')">Summary</button>
                <button class="tab-btn" onclick="showTab('detailed')">Detailed Findings</button>
                <button class="tab-btn" onclick="showTab('raw')">Raw Output</button>
            </div>
            <div class="tab-content" id="tab-summary"></div>
            <div class="tab-content" id="tab-detailed" style="display:none;"></div>
            <div class="tab-content" id="tab-raw" style="display:none;"></div>
        </div>
    </div>
</div>
<script>
const uploadZone = document.getElementById('uploadZone');
const fileInput = document.getElementById('logFileInput');
uploadZone.addEventListener('dragover', e => { e.preventDefault(); uploadZone.classList.add('dragover'); });
uploadZone.addEventListener('dragleave', () => uploadZone.classList.remove('dragover'));
uploadZone.addEventListener('drop', e => { e.preventDefault(); uploadZone.classList.remove('dragover'); if (e.dataTransfer.files.length) { fileInput.files = e.dataTransfer.files; submitLab(); } });
fileInput.addEventListener('change', submitLab);

function submitLab() {
    const file = fileInput.files[0];
    if (!file) return;
    uploadZone.style.display = 'none';
    const spinner = document.getElementById('analysisSpinner');
    spinner.style.display = 'block';
    const steps = ['step1','step2','step3','step4'];
    let si = 0;
    const interval = setInterval(() => { if (si < steps.length) document.getElementById(steps[si++]).classList.add('active'); }, 600);
    const formData = new FormData();
    formData.append('csrf_token', '<?= $csrfToken ?>');
    formData.append('log_file', file);
    fetch('<?= APP_URL ?>/module/<?= Sanitizer::html($module['slug']) ?>/lab', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        clearInterval(interval);
        spinner.style.display = 'none';
        if (data.success) { renderResults(data.data); } else { showToast('error', data.message); uploadZone.style.display = 'block'; }
    })
    .catch(() => { clearInterval(interval); spinner.style.display = 'none'; showToast('error', 'Network error'); uploadZone.style.display = 'block'; });
}

function renderResults(d) {
    document.getElementById('labResults').style.display = 'block';
    let summary = '<div class="result-stats"><div class="result-stat"><span class="stat-num">' + d.total_lines + '</span><span>Lines Parsed</span></div>';
    summary += '<div class="result-stat"><span class="stat-num">' + d.suspicious_ips.length + '</span><span>Suspicious IPs</span></div>';
    summary += '<div class="result-stat"><span class="stat-num">' + d.flags.length + '</span><span>Flags</span></div></div>';
    summary += '<h3>Status Code Distribution</h3><div class="status-grid">';
    for (const [code, count] of Object.entries(d.status_summary || {})) {
        const cls = code.startsWith('2') ? 'green' : code.startsWith('4') ? 'orange' : code.startsWith('5') ? 'red' : 'blue';
        summary += '<div class="status-badge ' + cls + '">HTTP ' + code + ': ' + count + '</div>';
    }
    summary += '</div>';
    if (d.flags.length) {
        summary += '<h3>Threat Flags</h3>';
        d.flags.forEach(f => { summary += '<div class="flag flag-' + f.type + '">' + escapeHtml(f.message) + '</div>'; });
    }
    document.getElementById('tab-summary').innerHTML = summary;
    let detailed = '<h3>Suspicious Entries</h3>';
    (d.suspicious_entries || []).forEach(e => {
        detailed += '<div class="suspicious-entry"><span class="entry-line">Line ' + e.line + '</span><span class="entry-reason">' + escapeHtml(e.reason) + '</span><code>' + escapeHtml(e.content) + '</code></div>';
    });
    document.getElementById('tab-detailed').innerHTML = detailed || '<p>No suspicious entries found.</p>';
    document.getElementById('tab-raw').innerHTML = '<pre class="raw-output">' + escapeHtml(JSON.stringify(d, null, 2)) + '</pre>';
}
function showTab(name) {
    document.querySelectorAll('.tab-content').forEach(t => t.style.display = 'none');
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + name).style.display = 'block';
    event.target.classList.add('active');
}
function escapeHtml(t) { const d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
</script>
<?php require APP_ROOT . '/src/views/layout/footer.php'; ?>
