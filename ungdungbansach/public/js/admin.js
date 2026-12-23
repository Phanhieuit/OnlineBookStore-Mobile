document.addEventListener('DOMContentLoaded', () => {
    // Mobile sidebar toggle
    const sidebar = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggleBtn');

    function closeSidebar() {
        sidebar?.classList.remove('open');
        backdrop?.classList.remove('show');
    }

    toggleBtn?.addEventListener('click', () => {
        sidebar?.classList.toggle('open');
        backdrop?.classList.toggle('show');
    });

    backdrop?.addEventListener('click', closeSidebar);

    // Image preview for file inputs with data-preview="#targetImg"
    document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
        input.addEventListener('change', (e) => {
            const targetSelector = input.getAttribute('data-preview');
            const previewEl = document.querySelector(targetSelector);
            const file = e.target.files?.[0];
            if (!previewEl || !file) return;

            const reader = new FileReader();
            reader.onload = (ev) => {
                previewEl.src = ev.target.result;
                previewEl.classList.remove('d-none');
            };
            reader.readAsDataURL(file);
        });
    });

    // Confirm form deletion
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const msg = form.getAttribute('data-confirm') || 'Bạn có chắc chắn muốn thực hiện thao tác này?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // Auto-dismiss success alerts after 5 seconds
    document.querySelectorAll('.alert-auto-dismiss').forEach((alertEl) => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
            bsAlert.close();
        }, 5000);
    });
});
