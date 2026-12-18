import './bootstrap';
import './rfid-enrollment';
import { initializeRfidWifiSetup } from './rfid-wifi-setup';
import { visit } from '@hotwired/turbo';
import { initializeAttendanceDatePicker } from './attendance-date-picker';
import { initializeOccupancy } from './occupancy';
import { initializeAttendanceRecords } from './attendance-records';

const initializePasswordToggles = () => {
    document.querySelectorAll('input[type="password"]').forEach((input) => {
        const parent = input.parentElement;

        if (!parent) {
            return;
        }

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'password-toggle';
        toggle.innerHTML = '<svg class="password-toggle-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle><path class="password-toggle-slash" d="m3 3 18 18"></path></svg>';
        toggle.setAttribute('aria-label', 'Show password');
        toggle.setAttribute('aria-pressed', 'false');
        toggle.title = 'Show password';

        const wrapper = document.createElement('div');
        wrapper.className = 'password-control';
        parent.insertBefore(wrapper, input);
        wrapper.append(input, toggle);

        toggle.addEventListener('click', () => {
            const showPassword = input.type === 'password';
            input.type = showPassword ? 'text' : 'password';
            toggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
            toggle.setAttribute('aria-pressed', String(showPassword));
            toggle.title = showPassword ? 'Hide password' : 'Show password';
            toggle.classList.toggle('is-visible', showPassword);
        });
    });
};

const initializeSiteNavigation = () => {
    const menuButton = document.querySelector('.site-menu-toggle');
    const menuLinks = document.querySelector('#site-links');

    if (!menuButton || !menuLinks) {
        return;
    }

    const setMenuExpanded = (expanded) => {
        menuButton.setAttribute('aria-expanded', String(expanded));
        menuButton.setAttribute('aria-label', expanded ? 'Close navigation' : 'Open navigation');
        menuLinks.classList.toggle('is-open', expanded);
    };

    menuButton.addEventListener('click', () => {
        const expanded = menuButton.getAttribute('aria-expanded') === 'true';
        setMenuExpanded(!expanded);
    });

    menuLinks.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            setMenuExpanded(false);
        });
    });
};

const initializeSidebarAccordions = () => {
    document.querySelectorAll('nav').forEach((navigation) => {
        const groups = [...navigation.querySelectorAll('details[data-sidebar-group]')];

        if (groups.length === 0) {
            return;
        }

        const closeGroup = (group) => {
            if (!group.open || group.dataset.sidebarClosing === 'true') {
                return;
            }

            const panel = group.querySelector('.sidebar-group-links');
            const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (!panel || prefersReducedMotion || typeof panel.animate !== 'function') {
                group.open = false;
                return;
            }

            group.dataset.sidebarClosing = 'true';
            const animation = panel.animate(
                [
                    { height: `${panel.getBoundingClientRect().height}px`, opacity: 1, transform: 'translateY(0)' },
                    { height: '0px', opacity: 0, transform: 'translateY(-3px)' },
                ],
                { duration: 160, easing: 'ease-out' },
            );
            animation.addEventListener('finish', () => {
                group.open = false;
                delete group.dataset.sidebarClosing;
            }, { once: true });
        };

        const initiallyExpanded = groups.find((group) => group.open);
        if (initiallyExpanded) {
            groups.forEach((group) => {
                if (group !== initiallyExpanded) {
                    group.open = false;
                }
            });
        }

        groups.forEach((group) => {
            group.querySelector('summary')?.addEventListener('click', (event) => {
                if (group.open) {
                    event.preventDefault();
                    closeGroup(group);
                    return;
                }

                groups.forEach(closeGroup);
            });

            group.addEventListener('toggle', () => {
                if (group.open) {
                    groups.forEach((otherGroup) => {
                        if (otherGroup !== group) {
                            closeGroup(otherGroup);
                        }
                    });
                }
            });
        });
    });
};

const initializeMobileSidebar = (signal) => {
    document.querySelectorAll('.mobile-sidebar-toggle').forEach((toggle) => {
        const menu = document.getElementById(toggle.getAttribute('aria-controls') || '');
        const mobileViewport = window.matchMedia('(max-width: 850px)');

        if (!(menu instanceof HTMLElement)) {
            return;
        }

        const setExpanded = (expanded) => {
            menu.hidden = !expanded;
            toggle.setAttribute('aria-expanded', String(expanded));
            toggle.setAttribute('aria-label', expanded ? 'Close navigation' : 'Open navigation');
        };

        toggle.addEventListener('click', () => {
            setExpanded(toggle.getAttribute('aria-expanded') !== 'true');
        });
        menu.querySelectorAll('nav a').forEach((link) => {
            link.addEventListener('click', () => {
                setExpanded(false);
            });
        });
        mobileViewport.addEventListener('change', ({ matches }) => {
            if (!matches) {
                setExpanded(false);
            }
        }, { signal });
    });
};

const initializeSidebarCollapse = () => {
    document.querySelectorAll('.sidebar-collapse-toggle').forEach((toggle) => {
        const sidebar = toggle.closest('.brand-sidebar');
        const shell = toggle.closest('.app-shell');
        if (!sidebar || !shell) return;

        toggle.addEventListener('click', () => {
            const collapsed = sidebar.classList.toggle('is-collapsed');
            shell.classList.toggle('sidebar-is-collapsed', collapsed);
            toggle.setAttribute('aria-expanded', String(!collapsed));
            toggle.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
            toggle.title = collapsed ? 'Expand sidebar' : 'Collapse sidebar';
        });
    });
};

const initializeMotion = (signal) => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (prefersReducedMotion || !('IntersectionObserver' in window)) {
        return;
    }

    document.documentElement.classList.add('motion-ready');

    const revealElements = document.querySelectorAll(
        '.hero-copy, .hero-art, .about-image-wrap, .about-copy, .section-heading, .feature-card, .plan-card, .cta-panel, .contact-row, .operations-area .page-heading, .operations-area .card'
    );

    const observer = new IntersectionObserver((entries, currentObserver) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                currentObserver.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.12,
        rootMargin: '0px 0px -36px 0px',
    });

    signal.addEventListener('abort', () => observer.disconnect(), { once: true });

    revealElements.forEach((element) => {
        element.classList.add('reveal-on-scroll');
        observer.observe(element);
    });
};

const initializePaymentFilters = () => {
    const form = document.querySelector('[data-payment-filters]');
    if (!form) return;

    const search = form.elements.search;
    const method = form.elements.method;
    const dates = [form.elements.date_from, form.elements.date_to];
    const button = form.querySelector('button[type="submit"]');
    const appliedSearch = search.defaultValue;
    const appliedMethod = Array.from(method.options).find(option => option.defaultSelected).value;
    const hasAppliedFilters = [appliedSearch, appliedMethod, ...dates.map(date => date.defaultValue)].some(Boolean);
    const canClear = () => hasAppliedFilters
        && search.value.trim() === appliedSearch
        && method.value === appliedMethod
        && dates.every(date => date.value === date.defaultValue);

    const updateButton = () => {
        button.textContent = canClear() ? 'Clear filters' : 'Apply filters';
    };

    form.addEventListener('input', updateButton);
    form.addEventListener('change', updateButton);
    form.addEventListener('submit', (event) => {
        if (canClear()) {
            event.preventDefault();
            visit(form.action);
        }
    });
    updateButton();
};

const initializePaymentPdfDialog = () => {
    const dialog = document.getElementById('payment-pdf-dialog');
    if (!dialog) return;

    const form = dialog.querySelector('form');
    const { date_from: dateFrom, date_to: dateTo } = form.elements;
    const validateDates = () => {
        const invalidRange = dateFrom.value && dateTo.value && dateTo.value < dateFrom.value;
        dateTo.setCustomValidity(invalidRange ? 'Date to must be on or after Date from.' : '');
    };

    document.querySelector('[data-open-payment-pdf]').addEventListener('click', () => {
        form.reset();
        validateDates();
        dialog.showModal();
    });
    form.addEventListener('input', validateDates);
    dialog.querySelector('[data-cancel-payment-pdf]').addEventListener('click', () => dialog.close());
    form.addEventListener('submit', () => dialog.close());
};

const initializeChartDataDialogs = (signal) => {
    document.querySelectorAll('[data-chart-data-trigger]').forEach((trigger) => {
        const dialog = document.getElementById(trigger.getAttribute('aria-controls'));
        trigger.addEventListener('click', () => dialog.showModal(), { signal });
        dialog.querySelector('[data-chart-data-close]').addEventListener('click', () => dialog.close(), { signal });
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        }, { signal });
        document.addEventListener('turbo:before-cache', () => dialog.close(), { signal });
    });
};

const initializeTeamAccessDialogs = (signal) => {
    const page = document.querySelector('[data-team-access]');
    if (!page) return;

    page.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-team-dialog-open]');
        if (trigger) {
            document.getElementById(trigger.getAttribute('aria-controls')).showModal();
        }

        if (event.target.closest('[data-team-dialog-close]') || event.target.matches('.team-access-dialog')) {
            event.target.closest('dialog').close();
        }
    }, { signal });

    const reopen = page.querySelector('[data-team-dialog-reopen]');
    if (reopen) {
        reopen.showModal();
        reopen.removeAttribute('data-team-dialog-reopen');
    }

    document.addEventListener('turbo:before-cache', () => {
        page.querySelectorAll('.team-access-dialog[open]').forEach((dialog) => dialog.close());
    }, { signal });
};

const initializeFormFeedback = () => {
    document.querySelectorAll('.js-loading-form button[type="submit"]').forEach((button) => {
        button.dataset.turboSubmitsWith = button.dataset.loadingLabel || 'Please wait...';
    });
    document.getElementById('validation-summary')?.focus();
};

const initializePendingApprovalDialog = () => {
    const dialog = document.getElementById('pending-approval-dialog');
    if (!dialog || dialog.open) return;

    dialog.showModal();
    dialog.querySelector('[data-pending-approval-close]')?.addEventListener('click', () => dialog.close(), { once: true });
};

const initializeNotificationMenu = (signal) => {
    const menu = document.querySelector('[data-notification-menu]');
    if (!menu) return;

    const trigger = menu.querySelector('summary');
    const preview = menu.querySelector('[data-notification-preview]');
    const accountMenu = menu.parentElement.querySelector('.user-menu');

    const showStatus = (message) => {
        const status = document.createElement('p');
        status.className = 'portal-notification-state';
        status.textContent = message;
        preview.replaceChildren(status);
    };

    menu.addEventListener('toggle', async () => {
        if (!menu.open) return;
        if (accountMenu?.open) accountMenu.open = false;
        if (preview.getAttribute('aria-busy') === 'true') return;

        preview.setAttribute('aria-busy', 'true');
        showStatus('Loading notifications…');
        try {
            const response = await fetch(preview.dataset.notificationPreview, {
                headers: { Accept: 'text/html' },
                redirect: 'error',
                signal,
            });
            if (!response.ok) throw new Error('Unable to load notifications');
            preview.innerHTML = await response.text();
        } catch {
            if (!signal.aborted) showStatus('Could not load notifications. Close and reopen to try again.');
        } finally {
            preview.removeAttribute('aria-busy');
        }
    }, { signal });

    accountMenu?.addEventListener('toggle', () => {
        if (accountMenu.open && menu.open) menu.open = false;
    }, { signal });
    document.addEventListener('click', (event) => {
        if (menu.open && !menu.contains(event.target)) menu.open = false;
    }, { signal });
    menu.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !menu.open) return;

        event.preventDefault();
        menu.open = false;
        trigger.focus();
    }, { signal });
    document.addEventListener('turbo:before-cache', () => { menu.open = false; }, { signal });
};

const initializeThemeToggle = () => {
    const toggle = document.querySelector('[data-theme-toggle]');
    if (!toggle) return;

    const root = document.documentElement;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let switching = false;
    const updateToggle = () => {
        const light = root.dataset.theme === 'light';
        toggle.setAttribute('aria-pressed', String(light));
        toggle.title = light ? 'Switch to dark mode' : 'Switch to light mode';
    };

    const switchTheme = () => {
        const theme = root.dataset.theme === 'light' ? 'dark' : 'light';
        root.dataset.theme = theme;
        try {
            localStorage.setItem('smartgym-theme', theme);
        } catch {
            // The preference still applies to this page when storage is unavailable.
        }
        updateToggle();
    };

    toggle.addEventListener('click', () => {
        if (switching) return;

        if (reducedMotion.matches) {
            switchTheme();
            return;
        }

        if (typeof document.startViewTransition !== 'function') {
            switchTheme();
            document.body.animate?.([{ opacity: .85 }, { opacity: 1 }], { duration: 180, easing: 'ease-out' });
            return;
        }

        switching = true;
        root.classList.add('theme-transition');
        const transition = document.startViewTransition(switchTheme);
        const finish = () => {
            root.classList.remove('theme-transition');
            switching = false;
        };
        transition.ready.catch(() => {});
        transition.finished.then(finish, finish);
    });
    updateToggle();
    toggle.hidden = false;
};

const initializeConfirmationDialogs = () => {
    let confirmedForm;

    const closeModal = (modal) => {
        modal.remove();
        document.body.classList.remove('has-confirmation-modal');
    };

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm="true"]');
        if (!form || form === confirmedForm || event.defaultPrevented) return;

        event.preventDefault();
        if (document.querySelector('.confirmation-modal')) return;

        const submitter = event.submitter;
        const modal = document.createElement('div');
        modal.className = 'confirmation-modal';
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-labelledby', 'confirmation-title');
        modal.innerHTML = `
            <div class="confirmation-modal__backdrop" data-confirm-cancel></div>
            <div class="confirmation-modal__card">
                <div class="confirmation-modal__icon" aria-hidden="true">!</div>
                <h2 id="confirmation-title">${form.dataset.confirmTitle || 'Are you sure?'}</h2>
                <p>${form.dataset.confirmMessage || 'Please confirm this action before continuing.'}</p>
                <div class="confirmation-modal__actions">
                    <button type="button" class="button secondary" data-confirm-cancel>Cancel</button>
                    <button type="button" class="button confirmation-modal__confirm">${form.dataset.confirmLabel || 'Confirm'}</button>
                </div>
            </div>`;
        document.body.append(modal);
        document.body.classList.add('has-confirmation-modal');
        const cancel = () => closeModal(modal);
        modal.querySelectorAll('[data-confirm-cancel]').forEach((button) => button.addEventListener('click', cancel));
        modal.querySelector('.confirmation-modal__confirm').addEventListener('click', () => {
            closeModal(modal);
            confirmedForm = form;
            try {
                form.requestSubmit(submitter ?? undefined);
            } finally {
                confirmedForm = undefined;
            }
        });
        modal.querySelector('.confirmation-modal__confirm').focus();
    }, { capture: true });
};

let initializedBody;
let pageController;

const initializeApplication = () => {
    if (initializedBody === document.body) return;

    const initialLoad = !initializedBody;
    initializedBody = document.body;
    pageController?.abort();
    pageController = new AbortController();

    initializeAttendanceDatePicker();
    initializeRfidWifiSetup();
    initializeOccupancy(pageController.signal);
    initializeAttendanceRecords(pageController.signal);
    initializePasswordToggles();
    initializeSiteNavigation();
    initializeSidebarAccordions();
    initializeMobileSidebar(pageController.signal);
    initializeSidebarCollapse();
    const membershipAssignment = document.querySelector('[data-membership-assignment]');
    const memberSelect = membershipAssignment?.querySelector('[data-assignment-member]');
    if (memberSelect) {
        membershipAssignment.addEventListener('submit', () => {
            membershipAssignment.elements.expected_membership_id.value = memberSelect.selectedOptions[0]?.dataset.latestMembership ?? '';
        });
    }
    const calendarYear = document.querySelector('[data-member-calendar-year]');
    if (calendarYear) {
        calendarYear.form.querySelector('button').hidden = true;
        calendarYear.addEventListener('change', () => calendarYear.form.requestSubmit());
    }
    const calendarMonth = document.querySelector('[data-current-calendar-month]');
    if (calendarMonth) {
        calendarMonth.closest('.member-calendar-scroll').scrollLeft = calendarMonth.offsetLeft;
    }
    initializePaymentFilters();
    initializePaymentPdfDialog();
    initializeChartDataDialogs(pageController.signal);
    initializeFormFeedback();
    initializePendingApprovalDialog();
    initializeNotificationMenu(pageController.signal);
    initializeTeamAccessDialogs(pageController.signal);
    initializeThemeToggle();
    if (initialLoad || document.body.classList.contains('landing')) {
        initializeMotion(pageController.signal);
    }
};

initializeConfirmationDialogs();
document.addEventListener('turbo:load', initializeApplication);

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeApplication, { once: true });
} else {
    initializeApplication();
}
