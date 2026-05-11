<?php declare(strict_types=1); ?>
<?php require APP_ROOT . '/src/views/layout/header.php'; ?>
<div class="lab-container">
    <div class="breadcrumb">
        <a href="<?= APP_URL ?>/modules">Modules</a><span class="separator">›</span>
        <a href="<?= APP_URL ?>/module/<?= Sanitizer::html($module['slug']) ?>"><?= Sanitizer::html($module['title']) ?></a><span class="separator">›</span><span>Lab</span>
    </div>
    <div class="lab-header">
        <h1>🔬 EXIF Metadata Extractor Lab</h1>
        <p class="text-muted">Upload an image to extract hidden metadata for forensic analysis</p>
    </div>
    <div class="lab-workspace">
        <div class="upload-zone" id="uploadZone">
            <div class="upload-icon">🖼️</div>
            <h3>Drop your image here</h3>
            <p>Supports JPG, JPEG, TIFF (max 5MB)</p>
            <input type="file" id="imageFileInput" accept=".jpg,.jpeg,.tiff,.tif" style="display:none">
            <button class="btn btn-accent" onclick="document.getElementById('imageFileInput').click()">Browse Files</button>
        </div>
        <div class="analysis-spinner" id="analysisSpinner" style="display:none;"><div class="spinner"></div><p>Extracting metadata...</p></div>
        <div class="lab-results" id="labResults" style="display:none;">
            <div class="result-tabs">
                <button class="tab-btn active" onclick="showTab('summary')">Metadata</button>
                <button class="tab-btn" onclick="showTab('detailed')">Forensic Analysis</button>
                <button class="tab-btn" onclick="showTab('raw')">Raw Output</button>
            </div>
            <div class="tab-content" id="tab-summary"></div>
            <div class="tab-content" id="tab-detailed" style="display:none;"></div>
            <div class="tab-content" id="tab-raw" style="display:none;"></div>
        </div>
    </div>
</div>
<script>
const uploadZone=document.getElementById('uploadZone'),fileInput=document.getElementById('imageFileInput');
uploadZone.addEventListener('dragover',e=>{e.preventDefault();uploadZone.classList.add('dragover');});
uploadZone.addEventListener('dragleave',()=>uploadZone.classList.remove('dragover'));
uploadZone.addEventListener('drop',e=>{e.preventDefault();uploadZone.classList.remove('dragover');if(e.dataTransfer.files.length){fileInput.files=e.dataTransfer.files;submitLab();}});
fileInput.addEventListener('change',submitLab);

function submitLab(){
    const file=fileInput.files[0];if(!file)return;
    uploadZone.style.display='none';document.getElementById('analysisSpinner').style.display='block';
    const fd=new FormData();fd.append('csrf_token','<?=$csrfToken?>');fd.append('image_file',file);
    fetch('<?=APP_URL?>/module/<?=Sanitizer::html($module['slug'])?>/lab',{method:'POST',body:fd})
    .then(r=>r.json()).then(data=>{
        document.getElementById('analysisSpinner').style.display='none';
        if(data.success){
            const d=data.data;document.getElementById('labResults').style.display='block';
            let meta='<table class="metadata-table"><thead><tr><th>Field</th><th>Value</th></tr></thead><tbody>';
            for(const[k,v]of Object.entries(d.metadata||{})){meta+='<tr><td>'+escapeHtml(k)+'</td><td>'+escapeHtml(String(v))+'</td></tr>';}
            meta+='</tbody></table>';
            if(d.gps){meta+='<div class="gps-info"><h4>📍 GPS Coordinates</h4><p>Lat: '+d.gps.latitude+', Lng: '+d.gps.longitude+'</p></div>';}
            document.getElementById('tab-summary').innerHTML=meta||'<p>No metadata found.</p>';
            let forensic='';(d.commentary||[]).forEach(c=>{forensic+='<div class="forensic-note">'+escapeHtml(c)+'</div>';});
            document.getElementById('tab-detailed').innerHTML=forensic||'<p>No forensic insights.</p>';
            document.getElementById('tab-raw').innerHTML='<pre class="raw-output">'+escapeHtml(JSON.stringify(d,null,2))+'</pre>';
        }else{showToast('error',data.message);uploadZone.style.display='block';}
    }).catch(()=>{document.getElementById('analysisSpinner').style.display='none';showToast('error','Network error');uploadZone.style.display='block';});
}
function showTab(n){document.querySelectorAll('.tab-content').forEach(t=>t.style.display='none');document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));document.getElementById('tab-'+n).style.display='block';event.target.classList.add('active');}
function escapeHtml(t){const d=document.createElement('div');d.textContent=t;return d.innerHTML;}
</script>
<?php require APP_ROOT . '/src/views/layout/footer.php'; ?>
