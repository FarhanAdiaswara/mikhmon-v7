function mikhmonAlert(type, title, msg, callback) {
    var icons  = { success:'✅', error:'❌', info:'ℹ️', confirm:'⚠️' };
    var colors = { success:'#10b981', error:'#f43f5e', info:'#6366f1', confirm:'#f59e0b' };

    document.querySelector('.mkh-modal-icon').innerHTML    = icons[type]  || 'ℹ️';
    document.querySelector('.mkh-modal-title').innerText   = title;
    document.querySelector('.mkh-modal-title').style.color = colors[type] || '';
    document.querySelector('.mkh-modal-msg').innerHTML     = msg;

    var btns  = document.querySelector('.mkh-modal-btns');
    btns.innerHTML = '';

    var modal = document.querySelector('.mkh-modal-overlay');
    modal.classList.remove('hidden');
    modal.classList.add('flex');

    if (type === 'confirm') {
        var btnYes       = document.createElement('button');
        btnYes.innerText = 'Ya';
        btnYes.className = 'btn bg-primary px-4 py-2';
        btnYes.onclick   = function() { mikhmonModalClose(); if (callback) callback(true); };

        var btnNo        = document.createElement('button');
        btnNo.innerText  = 'Batal';
        btnNo.className  = 'btn bg-secondary px-4 py-2';
        btnNo.onclick    = function() { mikhmonModalClose(); if (callback) callback(false); };

        btns.appendChild(btnYes);
        btns.appendChild(btnNo);
    } else {
        var btnOk        = document.createElement('button');
        btnOk.innerText  = 'OK';
        btnOk.className  = 'btn bg-primary px-4 py-2';
        btnOk.onclick    = function() { mikhmonModalClose(); if (callback) callback(); };
        btns.appendChild(btnOk);
    }
}

function mikhmonModalClose() {
    var modal = document.querySelector('.mkh-modal-overlay');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

function setExpireMonitor(sessionName) {
    mikhmonAlert('confirm', 'Set Expire Monitor', 'Aktifkan Scheduler Expire Monitor untuk semua profil?', function(ok) {
        if (!ok) return;

        $.ajax({
            url: "./hotspot/proses_scheduler.php",
            type: "POST",
            data: { action: "setup_scheduler", session: sessionName },
            success: function(response) {
                mikhmonAlert('success', 'Berhasil', response, function() {
                    location.reload();
                });
            },
            error: function(xhr, status, error) {
                mikhmonAlert('error', 'Gagal', 'Error ' + xhr.status + ': ' + error);
            }
        });
    });
}

function confirmDeleteProfile(pid, pname, session) {
    mikhmonAlert('confirm', 'Hapus Profile', 'Yakin hapus profile <b>' + pname + '</b>?', function(ok) {
        if (!ok) return;
        loadpage('./?remove-user-profile=' + pid + '&pname=' + pname + '&session=' + session);
    });
}
