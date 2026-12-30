<?php
# @Filename: _ask-librarian.php (SONIC BATCH 10 — widget Tanya Pustakawan)
if ((int)($sysconf['template']['sonic_ask_librarian'] ?? 1) !== 1) return;
$al_wa    = preg_replace('/\D/', '', (string)($sysconf['template']['sonic_wa_number'] ?? ''));
$al_email = trim((string)($sysconf['template']['sonic_contact_email'] ?? ''));
if ($al_wa === '' && $al_email === '') return; // tidak ada kanal → jangan tampil
$al_lib   = htmlspecialchars($sysconf['library_name'] ?? 'Perpustakaan', ENT_QUOTES);
$al_msg   = rawurlencode('Halo ' . ($sysconf['library_name'] ?? 'Perpustakaan') . ', saya butuh bantuan referensi.');
?>
<div class="sonic-ask" id="sonicAsk">
    <div class="sonic-ask-panel" id="sonicAskPanel" hidden>
        <div class="sonic-ask-head"><i class="fas fa-headset"></i> <?= sonic_t('Need Help?') ?></div>
        <p class="sonic-ask-text"><?= sonic_t('Our team is ready to assist you') ?></p>
        <?php if ($al_wa !== ''): ?>
        <a class="sonic-ask-btn wa" target="_blank" rel="noopener" href="https://wa.me/<?= $al_wa ?>?text=<?= $al_msg ?>"><i class="fab fa-whatsapp"></i> WhatsApp</a>
        <?php endif; ?>
        <?php if ($al_email !== ''): ?>
        <a class="sonic-ask-btn mail" href="mailto=<?= htmlspecialchars($al_email) ?>?subject=<?= rawurlencode('Pertanyaan Referensi') ?>"><i class="fas fa-envelope"></i> Email</a>
        <?php endif; ?>
    </div>
    <button type="button" class="sonic-ask-fab" id="sonicAskFab" aria-expanded="false" aria-controls="sonicAskPanel" title="<?= sonic_t('Need Help?') ?>">
        <i class="fas fa-headset"></i><span class="sonic-ask-label"><?= sonic_t('Ask a Librarian') ?></span>
    </button>
</div>
<script>
(function(){
    var fab=document.getElementById('sonicAskFab'),panel=document.getElementById('sonicAskPanel');
    if(!fab||!panel)return;
    function set(open){panel.hidden=!open;fab.setAttribute('aria-expanded',String(open));fab.classList.toggle('open',open);}
    fab.addEventListener('click',function(){set(panel.hidden);});
    document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!panel.hidden)set(false);});
    document.addEventListener('click',function(e){if(!panel.hidden&&!e.target.closest('#sonicAsk'))set(false);});
})();
</script>