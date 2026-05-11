<?php declare(strict_types=1); ?>
<?php require APP_ROOT . '/src/views/layout/header.php'; ?>
<div class="lab-container">
    <div class="breadcrumb">
        <a href="<?= APP_URL ?>/modules">Modules</a><span class="separator">›</span>
        <a href="<?= APP_URL ?>/module/<?= Sanitizer::html($module['slug']) ?>"><?= Sanitizer::html($module['title']) ?></a><span class="separator">›</span><span>Lab</span>
    </div>
    <div class="lab-header">
        <h1>🎣 Phishing Detector Lab</h1>
        <p class="text-muted">Paste a suspicious email to analyze it for phishing indicators</p>
    </div>
    <div class="lab-workspace">
        <div class="lab-input-area">
            <textarea id="emailTextInput" class="lab-textarea" placeholder="Paste the full email text here...&#10;&#10;Example:&#10;Dear Customer,&#10;Your account has been suspended. Click here to verify your identity immediately..."></textarea>
            <button class="btn btn-primary" id="analyzeBtn" onclick="analyzePhishing()">🔍 Analyze Email</button>
        </div>
        <div class="analysis-spinner" id="analysisSpinner" style="display:none;">
            <div class="spinner"></div><p>Analyzing email content...</p>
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
function analyzePhishing() {
    const text = document.getElementById('emailTextInput').value.trim();
    if (!text) { showToast('error', 'Please paste email content'); return; }
    const btn = document.getElementById('analyzeBtn');
    btn.disabled = true; btn.textContent = '⏳ Analyzing...';
    document.getElementById('analysisSpinner').style.display = 'block';
    document.getElementById('labResults').style.display = 'none';
    const formData = new FormData();
    formData.append('csrf_token', '<?= $csrfToken ?>');
    formData.append('email_text', text);
    fetch('<?= APP_URL ?>/module/<?= Sanitizer::html($module['slug']) ?>/lab', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        document.getElementById('analysisSpinner').style.display = 'none';
        btn.disabled = false; btn.textContent = '🔍 Analyze Email';
        if (data.success) {
            const d = data.data;
            document.getElementById('labResults').style.display = 'block';
            const riskColor = {Low:'green',Medium:'orange',High:'red',Critical:'red'}[d.risk_level] || 'blue';
            let summary = '<div class="phishing-score"><div class="score-circle ' + riskColor + '"><span>' + d.score + '</span></div>';
            summary += '<div class="score-label">Risk Level: <strong class="' + riskColor + '">' + d.risk_level + '</strong></div></div>';
            summary += '<div class="result-stat"><span class="stat-num">' + d.total_flags + '</span><span>Red Flags Found</span></div>';
            document.getElementById('tab-summary').innerHTML = summary;
            let detail = '';
            (d.flags || []).forEach(f => {
                const typeIcon = {urgency:'🚨',greeting:'👤',credential_request:'🔑',suspicious_domain:'🌐',suspicious_url:'🔗',threat:'⚠️'}[f.type]||'🔍';
                detail += '<div class="flag flag-warning"><span class="flag-icon">' + typeIcon + '</span><strong>' + escapeHtml(f.description) + '</strong>';
                if (f.excerpt) detail += '<code>' + escapeHtml(f.excerpt) + '</code>';
                detail += '</div>';
            });
            document.getElementById('tab-detailed').innerHTML = detail || '<p>No flags found.</p>';
            document.getElementById('tab-raw').innerHTML = '<pre class="raw-output">' + escapeHtml(JSON.stringify(d, null, 2)) + '</pre>';
        } else { showToast('error', data.message); }
    })
    .catch(() => { document.getElementById('analysisSpinner').style.display='none'; btn.disabled=false; btn.textContent='🔍 Analyze Email'; showToast('error','Network error'); });
}
function showTab(n){document.querySelectorAll('.tab-content').forEach(t=>t.style.display='none');document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));document.getElementById('tab-'+n).style.display='block';event.target.classList.add('active');}
function escapeHtml(t){const d=document.createElement('div');d.textContent=t;return d.innerHTML;}
</script>
<?php require APP_ROOT . '/src/views/layout/footer.php'; ?>
