import './bootstrap';

if (document.querySelector('[data-welcome-page]')) {
    import('./welcome');
}

function revealInformationSection() {
    const page = document.querySelector('[data-information-page]');

    if (!page || !window.location.hash) {
        return;
    }

    let targetId;

    try {
        targetId = decodeURIComponent(window.location.hash.slice(1));
    } catch {
        return;
    }

    const target = document.getElementById(targetId);

    if (!target || !page.contains(target)) {
        return;
    }

    for (let element = target; element && page.contains(element); element = element.parentElement) {
        if (element instanceof HTMLDetailsElement) {
            element.open = true;
        }
    }

    requestAnimationFrame(() => {
        target.scrollIntoView({ block: 'start' });
        target.querySelector('summary')?.focus({ preventScroll: true });
    });
}

document.addEventListener('DOMContentLoaded', revealInformationSection);
document.addEventListener('livewire:navigated', revealInformationSection);
window.addEventListener('hashchange', revealInformationSection);

if (document.readyState !== 'loading') {
    revealInformationSection();
}

if (document.querySelector('[data-article-editor], [data-section-order]')) {
    import('./information-editor');
}
