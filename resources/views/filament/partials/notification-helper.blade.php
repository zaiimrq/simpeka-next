<script>
    if (typeof window.filamentNotify !== 'function') {
        window.filamentNotify = function (type, title, body = '', wire = null) {
            const normalizedType = type === 'error' ? 'danger' : type;

            if (typeof window.FilamentNotification === 'function') {
                const notif = new window.FilamentNotification().title(String(title || ''));

                if (body) {
                    notif.body(String(body));
                }

                if (normalizedType === 'success') {
                    notif.success();
                } else if (normalizedType === 'warning') {
                    notif.warning();
                } else if (normalizedType === 'danger') {
                    notif.danger();
                } else {
                    notif.info();
                }

                notif.send();
                return;
            }

            if (wire && typeof wire.sendFilamentNotification === 'function') {
                wire.sendFilamentNotification(normalizedType, String(title || ''), String(body || ''));
            }
        };
    }
</script>
