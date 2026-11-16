document.addEventListener('DOMContentLoaded', () => {
    const mobileMenuBtn = document.getElementById('member-mobile-menu-btn');
    const mobileMenu = document.getElementById('member-mobile-menu');
    const menuIconOpen = document.getElementById('member-menu-icon-open');
    const menuIconClose = document.getElementById('member-menu-icon-close');

    if (mobileMenuBtn && mobileMenu) {
        mobileMenuBtn.addEventListener('click', () => {
            const isExpanded = mobileMenuBtn.getAttribute('aria-expanded') === 'true';
            mobileMenuBtn.setAttribute('aria-expanded', String(!isExpanded));
            mobileMenu.classList.toggle('hidden');

            if (menuIconOpen && menuIconClose) {
                menuIconOpen.classList.toggle('hidden', !isExpanded);
                menuIconClose.classList.toggle('hidden', isExpanded);
            }
        });
    }

    const userDropdownBtn = document.getElementById('member-user-dropdown-btn');
    const userDropdownMenu = document.getElementById('member-user-dropdown-menu');

    if (userDropdownBtn && userDropdownMenu) {
        const closeUserDropdown = () => {
            userDropdownBtn.setAttribute('aria-expanded', 'false');
            userDropdownMenu.classList.add('hidden');
        };

        userDropdownBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isExpanded = userDropdownBtn.getAttribute('aria-expanded') === 'true';
            if (isExpanded) {
                closeUserDropdown();
            } else {
                userDropdownBtn.setAttribute('aria-expanded', 'true');
                userDropdownMenu.classList.remove('hidden');
            }
        });

        document.addEventListener('click', (e) => {
            if (!userDropdownMenu.contains(e.target) && !userDropdownBtn.contains(e.target)) {
                closeUserDropdown();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && userDropdownBtn.getAttribute('aria-expanded') === 'true') {
                closeUserDropdown();
                userDropdownBtn.focus();
            }
        });
    }

    document.querySelectorAll('[data-dismiss="alert"]').forEach((button) => {
        button.addEventListener('click', () => {
            const alert = button.closest('[role="alert"]');
            if (alert) {
                alert.classList.add('opacity-0', 'transition-opacity', 'duration-200');
                setTimeout(() => {
                    alert.remove();
                }, 200);
            }
        });
    });

    const openModal = (modal) => {
        if (!modal) return;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        const focusable = modal.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
        if (focusable.length > 0) {
            focusable[0].focus();
        }
    };

    const closeModal = (modal) => {
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    document.querySelectorAll('[data-modal-target]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-modal-target');
            const modal = document.querySelector(targetId);
            if (modal) {
                openModal(modal);
            }
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modal = btn.closest('[role="dialog"]');
            if (modal) {
                closeModal(modal);
            }
        });
    });

    document.querySelectorAll('[role="dialog"]').forEach((modal) => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal(modal);
            }
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('[role="dialog"]:not(.hidden)').forEach((modal) => {
                closeModal(modal);
            });
        }
    });
});
