<?php declare(strict_types=1); ?>
<?php require APP_ROOT . '/src/views/layout/header.php'; ?>
<div class="lab-container">
    <div class="breadcrumb">
        <a href="<?= APP_URL ?>/modules">Modules</a><span class="separator">›</span>
        <a href="<?= APP_URL ?>/module/<?= Sanitizer::html($module['slug']) ?>"><?= Sanitizer::html($module['title']) ?></a><span class="separator">›</span><span>Lab</span>
    </div>
    <div class="lab-header">
        <h1>🔗 URL Safety Checker Lab</h1>
        <p class="text-muted">Analyze URLs for potential security threats</p>
    </div>
    <div class="lab-workspace">
        <div class="lab-input-area">
            <div class="form-group">
                <input type="url" id="urlInput" class="lab-text-input" placeholder="https://example.com/path?param=value">
            </div>
            <button class="btn btn-primary" id="checkBtn" onclick="checkUrl()">🔍 Check URL</button>
        </div>
        <div class="analysis-spinner" id="analysisSpinner" style="display:none;"><div class="spinner"></div><p>Analyzing URL...</p></div>
        <div class="lab-results" id="labResults" style="display:none;">
            <div class="result-tabs">
                <button class="tab-btn active" onclick="showTab('summary')">Summary</button>
                <button class="tab-btn" onclick="showTab('detailed')">Checks</button>
                <button class="tab-btn" onclick="showTab('raw')">Raw Output</button>
            </div>
            <div class="tab-content" id="tab-summary"></div>
            <div class="tab-content" id="tab-detailed" style="display:none;"></div>
            <div class="tab-content" id="tab-raw" style="display:none;"></div>
        </div>
    </div>
</div>
<script>
function checkUrl(){
    const url=document.getElementById('urlInput').value.trim();
    if(!url){showToast('error','Enter a URL');return;}
    const btn=document.getElementById('checkBtn');btn.disabled=true;btn.textContent='⏳ Checking...';
    document.getElementById('analysisSpinner').style.display='block';document.getElementById('labResults').style.display='none';
    const fd=new FormData();fd.append('csrf_token','<?=$csrfToken?>');fd.append('url',url);
    fetch('<?=APP_URL?>/module/<?=Sanitizer::html($module['slug'])?>/lab',{method:'POST',body:fd})
    .then(r=>r.json()).then(data=>{
        document.getElementById('analysisSpinner').style.display='none';btn.disabled=false;btn.textContent='🔍 Check URL';
        if(data.success){
            const d=data.data;document.getElementById('labResults').style.display='block';
            const safeClass=d.safe?'green':'red';
            let s='<div class="url-result"><div class="score-circle '+safeClass+'"><span>'+d.score+'</span></div>';
            s+='<div class="score-label">'+(d.safe?'✅ URL appears safe':'⚠️ URL appears suspicious')+'</div></div>';
            document.getElementById('tab-summary').innerHTML=s;
            let detail='';(d.checks||[]).forEach(c=>{
                detail+='<div class="check-row '+(c.passed?'passed':'failed')+'"><span class="check-icon">'+(c.passed?'✅':'❌')+'</span>';
                detail+='<span class="check-name">'+escapeHtml(c.name)+'</span><span class="check-detail">'+escapeHtml(c.detail)+'</span></div>';
            });
            document.getElementById('tab-detailed').innerHTML=detail;
            document.getElementById('tab-raw').innerHTML='<pre class="raw-output">'+escapeHtml(JSON.stringify(d,null,2))+'</pre>';
        }else showToast('error',data.message);
    }).catch(()=>{document.getElementById('analysisSpinner').style.display='none';btn.disabled=false;btn.textContent='🔍 Check URL';showToast('error','Network error');});
}
function showTab(n){document.querySelectorAll('.tab-content').forEach(t=>t.style.display='none');document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));document.getElementById('tab-'+n).style.display='block';event.target.classList.add('active');}
function escapeHtml(t){const d=document.createElement('div');d.textContent=t;return d.innerHTML;}
</script>
<?php require APP_ROOT . '/src/views/layout/footer.php'; ?>
