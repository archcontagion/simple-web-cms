/**
 * Warns before leaving an admin form with unsaved changes.
 *
 * Forms marked with data-unsaved-changes-guard remember their content once the page is
 * ready; they count as changed while their current content differs from that (so undoing
 * an edit by hand also counts as unchanged). Rich-text editors and the navigation editor
 * keep their state in fields of the form, so they are covered too.
 *
 * - Links and other forms (e.g. Publish, Discard) open the modal in
 *   resources/views/components/unsaved-changes-modal.blade.php.
 * - Livewire's wire:navigate links (e.g. the sidebar) navigate on mousedown/mouseup, not on
 *   click, so they are held back through Livewire's cancelable "livewire:navigate" event.
 * - Closing the tab, reloading or typing a URL can only show the browser's own dialog.
 * - Submitting the guarded form itself saves, so it never warns.
 */

const GUARDED_FORM_SELECTOR = 'form[data-unsaved-changes-guard]';

// Saved content per guarded form; WeakMap entries disappear with the forms (e.g. after wire:navigate).
const savedContentByForm = new WeakMap();

let isLeavingDeliberately = false;
let isAskingToLeave = false;

// The URL of the page with the guarded form; Livewire's back/forward changes the address bar
// before asking, so it is needed to put the page's own URL back.
let guardedPageUrl = window.location.href;

/**
 * The form's current content as a comparable string. Files count by name and size.
 */
function serializeForm(form) {
    const entries = [];

    for (const [fieldName, fieldValue] of new FormData(form)) {
        if (fieldName === '_token') {
            continue;
        }

        entries.push([fieldName, fieldValue instanceof File ? `file:${fieldValue.name}:${fieldValue.size}` : fieldValue]);
    }

    return JSON.stringify(entries);
}

function rememberSavedContent() {
    for (const form of document.querySelectorAll(GUARDED_FORM_SELECTOR)) {
        savedContentByForm.set(form, serializeForm(form));
    }
}

function formsWithUnsavedChanges() {
    return Array.from(document.querySelectorAll(GUARDED_FORM_SELECTOR)).filter(
        (form) => savedContentByForm.has(form) && serializeForm(form) !== savedContentByForm.get(form),
    );
}

function hasUnsavedChanges() {
    return !isLeavingDeliberately && formsWithUnsavedChanges().length > 0;
}

/**
 * Shows the modal; resolves true when the user chooses to leave.
 */
function confirmLeaving() {
    const modal = document.querySelector('[data-unsaved-changes-modal]');

    if (modal === null) {
        return Promise.resolve(window.confirm('You have unsaved changes. Leave without saving?'));
    }

    return new Promise((resolve) => {
        const stayButton = modal.querySelector('[data-unsaved-changes-stay]');
        const leaveButton = modal.querySelector('[data-unsaved-changes-leave]');

        const close = (shouldLeave) => {
            modal.hidden = true;
            stayButton.removeEventListener('click', onStay);
            leaveButton.removeEventListener('click', onLeave);
            document.removeEventListener('keydown', onKeydown);
            resolve(shouldLeave);
        };
        const onStay = () => close(false);
        const onLeave = () => close(true);
        const onKeydown = (keyboardEvent) => {
            if (keyboardEvent.key === 'Escape') {
                close(false);
            }
        };

        stayButton.addEventListener('click', onStay);
        leaveButton.addEventListener('click', onLeave);
        document.addEventListener('keydown', onKeydown);

        modal.hidden = false;
        stayButton.focus();
    });
}

async function leaveAfterConfirmation(leave) {
    // A second attempt while the modal is open (e.g. a double click) is ignored.
    if (isAskingToLeave) {
        return;
    }

    isAskingToLeave = true;
    let shouldLeave = false;

    try {
        shouldLeave = await confirmLeaving();
    } finally {
        isAskingToLeave = false;
    }

    if (shouldLeave) {
        isLeavingDeliberately = true;
        leave();
    }
}

function isLivewireNavigateLink(link) {
    return Array.from(link.attributes).some((attribute) => attribute.name.startsWith('wire:navigate'));
}

/**
 * Clicks on links that leave the page. Runs in the capture phase, before Livewire's own
 * wire:navigate handler, so the navigation can be held back.
 */
function onDocumentClick(clickEvent) {
    const link = clickEvent.target.closest('a[href]');

    const opensElsewhere = link === null
        || isLivewireNavigateLink(link)
        || link.target === '_blank'
        || link.hasAttribute('download')
        || clickEvent.ctrlKey || clickEvent.metaKey || clickEvent.shiftKey || clickEvent.button !== 0;

    // Links within the page (e.g. "#section") do not leave it.
    const staysOnPage = link !== null && link.hash !== '' && link.pathname === window.location.pathname && link.search === window.location.search;

    if (opensElsewhere || staysOnPage || !hasUnsavedChanges()) {
        return;
    }

    clickEvent.preventDefault();
    clickEvent.stopImmediatePropagation();

    leaveAfterConfirmation(() => {
        window.location.href = link.href;
    });
}

/**
 * Submitting any other form (Publish, Discard, Delete, …) would drop the unsaved edits.
 */
function onDocumentSubmit(submitEvent) {
    const submittedForm = submitEvent.target;

    if (submittedForm.matches(GUARDED_FORM_SELECTOR)) {
        // Saving: no warning, and none when the browser then loads the next page.
        isLeavingDeliberately = true;

        return;
    }

    if (!hasUnsavedChanges()) {
        return;
    }

    submitEvent.preventDefault();
    submitEvent.stopImmediatePropagation();

    leaveAfterConfirmation(() => {
        submittedForm.requestSubmit(submitEvent.submitter ?? undefined);
    });
}

function onBeforeUnload(unloadEvent) {
    if (hasUnsavedChanges()) {
        // Browsers show their own generic "Leave site?" dialog for this.
        unloadEvent.preventDefault();
        unloadEvent.returnValue = '';
    }
}

/**
 * Every Livewire navigation (wire:navigate links, and back/forward after such a navigation)
 * announces itself with this cancelable event before it starts.
 */
function onLivewireNavigate(navigateEvent) {
    if (!hasUnsavedChanges()) {
        return;
    }

    navigateEvent.preventDefault();

    if (isAskingToLeave) {
        return;
    }

    const targetUrl = String(navigateEvent.detail?.url ?? '');

    // Back/forward has already changed the address bar; show this page's URL again until the user decides.
    if (navigateEvent.detail?.history) {
        window.history.pushState(window.history.state, '', guardedPageUrl);
    }

    leaveAfterConfirmation(() => {
        if (window.Livewire?.navigate && !navigateEvent.detail?.history) {
            window.Livewire.navigate(targetUrl);
        } else {
            window.location.href = targetUrl;
        }
    });
}

/**
 * Remembers the forms' content once Alpine (and the editors it starts) has filled them,
 * also after Livewire swapped in a new page.
 */
function startGuardingForms() {
    isLeavingDeliberately = false;
    guardedPageUrl = window.location.href;
    setTimeout(rememberSavedContent, 0);
}

export function registerUnsavedChangesGuard() {
    document.addEventListener('click', onDocumentClick, true);
    document.addEventListener('submit', onDocumentSubmit, true);
    document.addEventListener('livewire:navigate', onLivewireNavigate);
    window.addEventListener('beforeunload', onBeforeUnload);

    document.addEventListener('alpine:initialized', startGuardingForms);
    document.addEventListener('livewire:navigated', startGuardingForms);
}
