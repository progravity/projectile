/**
 * The toggles, drawer and tooltips of the page shell. The state of the
 * sidebars is put on <html> by partials/first-paint.blade.php, and the CSS does
 * the rest.
 */
const root = document.documentElement;
const small = matchMedia('(width < 48rem)');

/* Toggles */

function describeToggles() {
    document.querySelectorAll('[data-toggle]').forEach((toggle) => {
        const isDrawer = toggle.dataset.toggle === 'left' && small.matches;
        const isOpen = isDrawer || root.dataset[toggle.dataset.toggle] === 'open';

        toggle.setAttribute('aria-expanded', isOpen);
        toggle.setAttribute('aria-label', isDrawer ? toggle.dataset.labelClose : isOpen ? toggle.dataset.labelMinimize : toggle.dataset.labelOpen);
    });

    document.querySelectorAll('[data-fold]').forEach((button) => {
        const isOpen = !('folded' in root.dataset);

        button.setAttribute('aria-expanded', isOpen);
        button.setAttribute('aria-label', isOpen ? button.dataset.labelMinimize : button.dataset.labelOpen);
    });

    document.querySelectorAll('[data-open-drawer]').forEach((button) => button.setAttribute('aria-expanded', 'drawer' in root.dataset));
}

function setSidebar(side, state) {
    shell.setSidebar(side, state);
    describeToggles();
}

/* Drawer */

function setDrawer(isOpen) {
    if (isOpen === 'drawer' in root.dataset) {
        return;
    }

    isOpen ? (root.dataset.drawer = '') : delete root.dataset.drawer;
    document.querySelectorAll('[data-behind-drawer]').forEach((element) => (element.inert = isOpen));
    describeToggles();
    document.querySelector(isOpen ? '[data-toggle="left"]' : '[data-open-drawer]')?.focus();
}

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-toggle]');
    const section = event.target.closest('[data-open-details]');
    const fold = event.target.closest('[data-fold]');
    const project = event.target.closest('[data-open-project]');

    if (toggle) {
        const side = toggle.dataset.toggle;

        if (side === 'left' && small.matches) {
            setDrawer(false);
        } else {
            setSidebar(side, root.dataset[side] === 'open' ? 'minimized' : 'open');
            hideTip();
            showTip(toggle);
        }
    } else if (fold) {
        shell.setFolded(fold.dataset.fold, !('folded' in root.dataset));
        describeToggles();
    } else if (project) {
        // Going to another project opens it, even if it was folded before.
        shell.setFolded(project.dataset.openProject, false);
    } else if (section) {
        hideTip();
        setSidebar('right', 'open');
        document.getElementById(section.dataset.openDetails)?.focus();
    } else if (event.target.closest('[data-open-drawer]')) {
        setDrawer(true);
    } else if (event.target.closest('[data-close-drawer]')) {
        setDrawer(false);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    hideTip();

    if (!document.querySelector('[popover=auto]:popover-open')) {
        setDrawer(false);
    }
});

/* Tooltips. An element with data-tip always has one, and one with data-tip-min
   only while its sidebar is minimized and so hides its name. */

let tipFor = null;

function tip() {
    let element = document.getElementById('tip');

    if (!element) {
        element = document.createElement('div');
        element.id = 'tip';
        element.className = 'tip';
        element.popover = 'manual';
        element.setAttribute('aria-hidden', 'true');
        document.body.append(element);
    }

    return element;
}

function showTip(target) {
    const side = target.closest('[data-side]')?.dataset.side;
    const isMinimized = root.dataset[side] === 'minimized' && !(side === 'left' && small.matches);
    const hasOpenMenu = target.popoverTargetElement?.matches(':popover-open');

    if (hasOpenMenu || (target.hasAttribute('data-tip-min') && !isMinimized)) {
        return;
    }

    const element = tip();
    const box = target.getBoundingClientRect();
    element.textContent = target.getAttribute('aria-label') ?? target.dataset.tipMin;
    element.showPopover();
    tipFor = target;

    const left = side === 'right' ? box.left - element.offsetWidth - 8 : box.right + 8;
    element.style.left = `${Math.max(8, Math.min(left, innerWidth - element.offsetWidth - 8))}px`;
    element.style.top = `${box.top + (box.height - element.offsetHeight) / 2}px`;
}

function hideTip() {
    document.getElementById('tip')?.hidePopover();
    tipFor = null;
}

const tipped = (event) => event.target.closest?.('[data-tip], [data-tip-min]');

document.addEventListener('mouseover', (event) => {
    const target = tipped(event);

    if (target !== tipFor) {
        hideTip();
        target && showTip(target);
    }
});

document.addEventListener('focusin', (event) => {
    hideTip();
    const target = tipped(event);

    // A menu that is opening or closing moves the focus, and no other popover
    // can open until it is done.
    if (target?.matches(':focus-visible')) {
        requestAnimationFrame(() => target === document.activeElement && showTip(target));
    }
});

document.addEventListener('focusout', hideTip);
document.addEventListener('scroll', hideTip, { capture: true, passive: true });
document.addEventListener('beforetoggle', (event) => event.target.id !== 'tip' && hideTip(), { capture: true });

/* A page change swaps the whole body, so the left sidebar is put back where it
   was scrolled to. */
document.addEventListener('livewire:navigating', (event) => {
    const scrolled = document.querySelector('[data-side="left"] [data-scroll]')?.scrollTop ?? 0;
    hideTip();

    event.detail.onSwap(() => {
        const sidebar = document.querySelector('[data-side="left"] [data-scroll]');

        if (sidebar) {
            sidebar.scrollTop = scrolled;
        }

        describeToggles();
    });
});

shell.narrow.addEventListener('change', describeToggles);
small.addEventListener('change', () => {
    setDrawer(false);
    describeToggles();
});
describeToggles();
