/**
 * Alpine component for one menu (header or footer) on the dashboard.
 *
 * The menu is edited entirely in the browser: adding, editing, removing, hiding and
 * reordering links (drag and drop via Alpine's x-sort, bundled with Livewire) only
 * change local state. The Update button submits the whole menu as JSON in a hidden
 * field; nothing is saved before that. See App\Http\Requests\UpdateNavigationRequest.
 *
 * Items use the server's shape (title, link_type, page_id, url, is_visible, children),
 * plus a client-only "key" so x-for and x-sort can tell items apart. page_id is kept
 * as a string while editing, because <select> values are strings.
 */
let lastItemKeyNumber = 0;

export function registerNavigationEditor(Alpine) {
    Alpine.data('navigationEditor', ({ savedItems, initialItems, pages, locales, primaryLocale }) => ({
        items: [],
        pages,
        locales,
        primaryLocale,
        savedState: '',

        // Bumped after every drag and drop; see rebuildList().
        listVersion: 0,

        // Key of the item whose fields are open for editing, or null.
        editingKey: null,

        newLink: null,
        newLinkError: '',

        init() {
            this.items = initialItems.map((item) => this.withKey(item));
            this.savedState = JSON.stringify(savedItems);
            this.newLink = this.emptyLink();
        },

        get hasUnsavedChanges() {
            return this.hasPendingNewLink || JSON.stringify(this.submittedItems()) !== this.savedState;
        },

        /** True when the "Add link" fields are filled in but the link was not added yet. */
        get hasPendingNewLink() {
            if (this.newLink.link_type === 'page') {
                return this.newLink.page_id !== '';
            }

            return this.newLink.url.trim() !== '';
        },

        /**
         * Runs when Update is clicked. A link chosen in "Add link" but not added yet is
         * added first, so it is not silently lost; if it is incomplete, nothing is saved.
         * The hidden field is filled here directly because Alpine would only update its
         * binding after the browser has already read the form.
         */
        prepareSubmit(submitEvent) {
            if (this.hasPendingNewLink) {
                this.addLink();

                if (this.newLinkError !== '') {
                    submitEvent.preventDefault();

                    return;
                }
            }

            this.$refs.navigationField.value = JSON.stringify(this.submittedItems());
        },

        /** The menu as sent to the server: the items without their client-only keys. */
        submittedItems() {
            return this.items.map((item) => ({
                title: { ...item.title },
                link_type: item.link_type,
                page_id: item.link_type === 'page' ? Number(item.page_id) : null,
                url: item.link_type === 'url' ? item.url : '',
                is_visible: item.is_visible,
                children: item.link_type === 'page'
                    ? item.children.map((child) => ({ page_id: child.page_id, is_visible: child.is_visible }))
                    : [],
            }));
        },

        emptyLink() {
            return {
                title: Object.fromEntries(this.locales.map((locale) => [locale, ''])),
                link_type: 'page',
                page_id: '',
                url: '',
            };
        },

        withKey(item) {
            return {
                ...item,
                title: { ...Object.fromEntries(this.locales.map((locale) => [locale, ''])), ...(item.title ?? {}) },
                page_id: item.page_id === null || item.page_id === undefined ? '' : String(item.page_id),
                children: (item.children ?? []).map((child) => ({ ...child, page_id: Number(child.page_id) })),
                key: `navigation-item-${++lastItemKeyNumber}`,
            };
        },

        addLink() {
            const isPageLink = this.newLink.link_type === 'page';

            if (isPageLink && this.newLink.page_id === '') {
                this.newLinkError = 'Please choose a page.';

                return;
            }

            if (!isPageLink && this.newLink.url.trim() === '') {
                this.newLinkError = 'Please enter a URL.';

                return;
            }

            if (!isPageLink && this.newLink.title[this.primaryLocale].trim() === '') {
                this.newLinkError = `Please enter a title (${this.primaryLocale.toUpperCase()}).`;

                return;
            }

            this.items.push(this.withKey({
                title: { ...this.newLink.title },
                link_type: this.newLink.link_type,
                page_id: isPageLink ? this.newLink.page_id : null,
                url: isPageLink ? '' : this.newLink.url.trim(),
                is_visible: true,
                children: isPageLink ? this.defaultChildrenFor(this.newLink.page_id) : [],
            }));

            this.newLink = this.emptyLink();
            this.newLinkError = '';
        },

        removeLink(item) {
            this.items = this.items.filter((existingItem) => existingItem.key !== item.key);
        },

        toggleEditing(item) {
            this.editingKey = this.editingKey === item.key ? null : item.key;
        },

        /** When an existing link is pointed at another page, its subpages change with it. */
        changePage(item) {
            const previousVisibilityByPageId = Object.fromEntries(
                item.children.map((child) => [child.page_id, child.is_visible]),
            );

            item.children =this.defaultChildrenFor(item.page_id).map((child) => ({
                ...child,
                is_visible: previousVisibilityByPageId[child.page_id] ?? true,
            }));
        },

        defaultChildrenFor(pageId) {
            return (this.pages[pageId]?.childPageIds ?? []).map((childPageId) => ({
                page_id: childPageId,
                is_visible: true,
            }));
        },

        moveItem(key, position) {
            this.items = this.movedTo(this.items, (item) => item.key === key, position);
            this.rebuildList();
        },

        moveChild(item, pageId, position) {
            item.children = this.movedTo(item.children, (child) => child.page_id === pageId, position);
            this.rebuildList();
        },

        movedTo(list, isMovedEntry, position) {
            const movedEntry = list.find(isMovedEntry);

            if (movedEntry === undefined) {
                return list;
            }

            const remainingEntries = list.filter((entry) => entry !== movedEntry);
            remainingEntries.splice(position, 0, movedEntry);

            return remainingEntries;
        },

        /**
         * SortableJS has already moved the dragged element in the DOM. Changing the x-for
         * keys makes Alpine render the list again from the reordered array, so the DOM
         * and the data cannot drift apart.
         */
        rebuildList() {
            this.listVersion++;
        },

        pageTitle(pageId) {
            return this.pages[pageId]?.title.replace(/^(— )+/, '') ?? 'Deleted page';
        },

        isDraftPage(pageId) {
            return this.pages[pageId]?.isDraft ?? false;
        },

        /** Label shown in the list: the title, or the page title for page links without one. */
        displayTitle(item) {
            const title = item.title[this.primaryLocale]?.trim() ?? '';

            if (title !== '') {
                return title;
            }

            return item.link_type === 'page' ? this.pageTitle(item.page_id) : '(no title)';
        },

        linkTarget(item) {
            return item.link_type === 'page' ? `Page: ${this.pageTitle(item.page_id)}` : item.url;
        },
    }));
}
