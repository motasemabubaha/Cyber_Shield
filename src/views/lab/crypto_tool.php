<?php declare(strict_types=1); ?>
<?php require APP_ROOT . '/src/views/layout/header.php'; ?>
<div class="lab-container">
    <div class="breadcrumb">
        <a href="<?= APP_URL ?>/modules">Modules</a><span class="separator">›</span>
        <a href="<?= APP_URL ?>/module/<?= Sanitizer::html($module['slug']) ?>"><?= Sanitizer::html($module['title']) ?></a><span class="separator">›</span><span>Lab</span>
    </div>
    <div class="lab-header">
        <h1>🔐 Cryptography Tool Lab</h1>
        <p class="text-muted">Explore encoding, hashing, and encryption operations</p>
    </div>
    <div class="lab-workspace">
        <div class="lab-input-area">
            <div class="form-group">
                <label for="cryptoInput">Input Text</label>
                <textarea id="cryptoInput" class="lab-textarea" rows="4" placeholder="Enter text to process..."></textarea>
            </div>
            <div class="form-group">
                <label for="cryptoOp">Operation</label>
                <select id="cryptoOp" class="lab-select">
                    <option value="base64_encode">Base64 Encode</option>
                    <option value="base64_decode">Base64 Decode</option>
                    <option value="md5">MD5 Hash</option>
                    <option value="sha1">SHA-1 Hash</option>
                    <option value="sha256">SHA-256 Hash</option>
                    <option value="sha512">SHA-512 Hash</option>
                    <option value="bcrypt">bcrypt Hash</option>
                </select>
            </div>
            <button class="btn btn-primary" id="processBtn" onclick="processCrypto()">⚡ Process</button>
        </div>
        <div class="lab-results" id="labResults" style="display:none;">
            <div class="crypto-result">
                <h3>Output</h3>
                <div class="crypto-output-box">
                    <pre id="cryptoOutput" class="raw-output"></pre>
                    <button class="copy-btn" onclick="copyOutput()">📋 Copy</button>
                </div>
                <div class="crypto-meta" id="cryptoMeta"></div>
                <div class="crypto-note" id="cryptoNote"></div>
            </div>
        </div>
    </div>
</div>
<script>
function processCrypto(){
    const input=document.getElementById('cryptoInput').value.trim();
    const op=document.getElementById('cryptoOp').value;
    if(!input){showToast('error','Enter text to process');return;}
    const btn=document.getElementById('processBtn');btn.disabled=true;btn.textContent='⏳ Processing...';
    const fd=new FormData();fd.append('csrf_token','<?=$csrfToken?>');fd.append('input_text',input);fd.append('operation',op);
    fetch('<?=APP_URL?>/module/<?=Sanitizer::html($module['slug'])?>/lab',{method:'POST',body:fd})
    .then(r=>r.json()).then(data=>{
        btn.disabled=false;btn.textContent='⚡ Process';
        if(data.success){
            const d=data.data;document.getElementById('labResults').style.display='block';
            document.getElementById('cryptoOutput').textContent=d.output;
            document.getElementById('cryptoMeta').innerHTML='<span>Operation: <strong>'+escapeHtml(d.operation)+'</strong></span><span>Output length: <strong>'+d.length+' chars</strong></span>';
            document.getElementById('cryptoNote').innerHTML='<div class="callout callout-info">💡 '+escapeHtml(d.educational_note)+'</div>';
        }else showToast('error',data.message);
    }).catch(()=>{btn.disabled=false;btn.textContent='⚡ Process';showToast('error','Network error');});
}
function copyOutput(){navigator.clipboard.writeText(document.getElementById('cryptoOutput').textContent);showToast('success','Copied!');}
function escapeHtml(t){const d=document.createElement('div');d.textContent=t;return d.innerHTML;}
</script>
<?php require APP_ROOT . '/src/views/layout/footer.php'; ?>
