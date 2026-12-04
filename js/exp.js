function ensureMikhmonModal() {
    var existing = document.querySelector('.mkh-modal-overlay');
    if (existing) return existing;

    var overlay = document.createElement('div');
    overlay.className = 'mkh-modal-overlay hidden fixed inset-0 z-[99999] bg-slate-950/65 backdrop-blur-sm items-center justify-center p-4';
    overlay.innerHTML =
        '<div class="mkh-modal-card bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 max-w-sm w-full shadow-2xl text-center">' +
            '<div class="mkh-modal-icon w-14 h-14 mx-auto mb-3.5 rounded-2xl flex items-center justify-center text-2xl"></div>' +
            '<div class="mkh-modal-title text-base font-bold text-slate-900 dark:text-white mb-1.5"></div>' +
            '<div class="mkh-modal-msg text-xs sm:text-sm text-slate-600 dark:text-slate-300 mb-6 leading-relaxed"></div>' +
            '<div class="mkh-modal-btns flex gap-2.5 justify-center"></div>' +
        '</div>';

    overlay.addEventListener('click', function(e) {
        if (e.target === overlay) mikhmonModalClose();
    });

    document.body.appendChild(overlay);
    return overlay;
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') mikhmonModalClose();
});

var _mikhmonModalTimer = null;

function mikhmonAlert(type, title, msg, callback, confirmLabel) {
    if (_mikhmonModalTimer) {
        clearTimeout(_mikhmonModalTimer);
        _mikhmonModalTimer = null;
    }
    var modal = ensureMikhmonModal();
    var config = {
        success: {
            icon: '<i class="fa fa-check-circle"></i>',
            badge: 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-500 border border-emerald-200/70 dark:border-emerald-500/20',
            btnClass: 'btn bg-success px-5 py-2'
        },
        error: {
            icon: '<i class="fa fa-times-circle"></i>',
            badge: 'bg-rose-50 dark:bg-rose-500/15 text-rose-500 border border-rose-200/70 dark:border-rose-500/20',
            btnClass: 'btn bg-danger px-5 py-2'
        },
        info: {
            icon: '<i class="fa fa-info-circle"></i>',
            badge: 'bg-indigo-50 dark:bg-indigo-500/15 text-indigo-500 border border-indigo-200/70 dark:border-indigo-500/20',
            btnClass: 'btn bg-primary px-5 py-2'
        },
        confirm: {
            icon: '<i class="fa fa-exclamation-triangle"></i>',
            badge: 'bg-amber-50 dark:bg-amber-500/15 text-amber-500 border border-amber-200/70 dark:border-amber-500/20',
            btnClass: 'btn bg-primary px-5 py-2'
        },
        danger: {
            icon: '<i class="fa fa-trash"></i>',
            badge: 'bg-rose-50 dark:bg-rose-500/15 text-rose-500 border border-rose-200/70 dark:border-rose-500/20',
            btnClass: 'btn bg-danger px-5 py-2'
        }
    };

    var style = config[type] || config.info;
    var iconEl = modal.querySelector('.mkh-modal-icon');
    iconEl.className = 'mkh-modal-icon w-14 h-14 mx-auto mb-3.5 rounded-2xl flex items-center justify-center text-2xl ' + style.badge;
    iconEl.innerHTML = style.icon;

    modal.querySelector('.mkh-modal-title').innerText = title;
    modal.querySelector('.mkh-modal-msg').innerHTML = msg;

    var btns = modal.querySelector('.mkh-modal-btns');
    btns.innerHTML = '';

    modal.classList.remove('hidden');
    modal.classList.add('flex');

    if (type === 'confirm' || type === 'danger') {
        var isId = (window.MIKHMON_LANG === 'id');
        var btnNo = document.createElement('button');
        btnNo.type = 'button';
        btnNo.innerHTML = '<i class="fa fa-times"></i> ' + (isId ? 'Batal' : 'Cancel');
        btnNo.className = 'btn bg-secondary px-5 py-2';
        btnNo.onclick = function() { mikhmonModalClose(); if (callback) callback(false); };

        var btnYes = document.createElement('button');
        btnYes.type = 'button';
        var defaultYes = (type === 'danger')
            ? ('<i class="fa fa-trash"></i> ' + (isId ? 'Hapus' : 'Delete'))
            : ('<i class="fa fa-check"></i> ' + (isId ? 'Ya' : 'Yes'));
        var label = confirmLabel || defaultYes;
        btnYes.innerHTML = label;
        btnYes.className = style.btnClass;
        btnYes.onclick = function() { mikhmonModalClose(); if (callback) callback(true); };

        btns.appendChild(btnNo);
        btns.appendChild(btnYes);
    } else {
        var closed = false;
        var finishOk = function() {
            if (closed) return;
            closed = true;
            if (_mikhmonModalTimer) {
                clearTimeout(_mikhmonModalTimer);
                _mikhmonModalTimer = null;
            }
            mikhmonModalClose();
            if (callback) callback();
        };

        var btnOk = document.createElement('button');
        btnOk.type = 'button';
        btnOk.innerText = 'OK';
        btnOk.className = style.btnClass;
        btnOk.onclick = finishOk;
        btns.appendChild(btnOk);

        // Auto-dismiss success & short info alerts after 2.2s (pause while hovering)
        var hasCodeBlock = (typeof msg === 'string') && (msg.indexOf('setup-sudoers') !== -1 || msg.indexOf('git pull') !== -1);
        if ((type === 'success' || (type === 'info' && !hasCodeBlock))) {
            var card = modal.querySelector('.mkh-modal-card');
            var startTimer = function(ms) {
                if (_mikhmonModalTimer) clearTimeout(_mikhmonModalTimer);
                _mikhmonModalTimer = setTimeout(finishOk, ms);
            };
            startTimer(2200);
            if (card) {
                card.onmouseenter = function() {
                    if (_mikhmonModalTimer) {
                        clearTimeout(_mikhmonModalTimer);
                        _mikhmonModalTimer = null;
                    }
                };
                card.onmouseleave = function() {
                    if (!closed) startTimer(1200);
                };
            }
        }
    }
}

function mikhmonModalClose() {
    if (_mikhmonModalTimer) {
        clearTimeout(_mikhmonModalTimer);
        _mikhmonModalTimer = null;
    }
    var modal = document.querySelector('.mkh-modal-overlay');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

// Auto-dismiss inline flash alert banners smoothly
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.mkh-auto-alert').forEach(function(el) {
        var ms = parseInt(el.getAttribute('data-dismiss'), 10) || 3000;
        var timer = null;
        var dismissed = false;
        var dismissNow = function() {
            if (dismissed) return;
            dismissed = true;
            el.style.transition = 'opacity 0.35s ease, max-height 0.35s ease, margin 0.35s ease, padding 0.35s ease';
            el.style.overflow = 'hidden';
            el.style.maxHeight = el.offsetHeight + 'px';
            requestAnimationFrame(function() {
                el.style.opacity = '0';
                el.style.maxHeight = '0px';
                el.style.marginTop = '0px';
                el.style.marginBottom = '0px';
                el.style.paddingTop = '0px';
                el.style.paddingBottom = '0px';
                el.style.borderWidth = '0px';
            });
            setTimeout(function() {
                if (el.parentNode) el.parentNode.removeChild(el);
            }, 380);
        };
        timer = setTimeout(dismissNow, ms);
        el.addEventListener('mouseenter', function() {
            if (timer) {
                clearTimeout(timer);
                timer = null;
            }
        });
        el.addEventListener('mouseleave', function() {
            if (!dismissed) timer = setTimeout(dismissNow, 1500);
        });
    });
});

function mikhmonConfirmDelete(msg, onConfirm) {
    var isId = (window.MIKHMON_LANG === 'id');
    mikhmonAlert('danger', isId ? 'Konfirmasi Hapus' : 'Delete Confirmation', msg, function(ok) {
        if (ok && typeof onConfirm === 'function') onConfirm();
    });
}

function setExpireMonitor(sessionName) {
    var isId = (window.MIKHMON_LANG === 'id');
    mikhmonAlert(
        'confirm',
        'Set Expire Monitor',
        isId
            ? 'Aktifkan Scheduler Expire Monitor (ROS 6 & ROS 7) untuk semua profil?'
            : 'Enable Expire Monitor Scheduler (ROS 6 & ROS 7) for all profiles?',
        function(ok) {
            if (!ok) return;

            $.ajax({
                url: "./hotspot/proses_scheduler.php",
                type: "POST",
                data: { action: "setup_scheduler", session: sessionName },
                success: function(response) {
                    mikhmonAlert('success', isId ? 'Berhasil' : 'Success', response, function() {
                        location.reload();
                    });
                },
                error: function(xhr, status, error) {
                    mikhmonAlert('error', isId ? 'Gagal' : 'Error', 'Error ' + xhr.status + ': ' + error);
                }
            });
        }
    );
}

function confirmDeleteProfile(pid, pname, session) {
    var isId = (window.MIKHMON_LANG === 'id');
    var msg = isId
        ? ('Yakin ingin menghapus profile <b>' + pname + '</b>?')
        : ('Are you sure you want to delete profile <b>' + pname + '</b>?');
    mikhmonConfirmDelete(msg, function() {
        loadpage('./?remove-user-profile=' + pid + '&pname=' + pname + '&session=' + session);
    });
}
