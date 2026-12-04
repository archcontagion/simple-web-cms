/**
 * Turn a title into a URL slug: "Über den Fluss!" -> "uber-den-fluss".
 */
export function slugify(value) {
    return value
        .toString()
        .normalize('NFKD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9-]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .replace(/-+/g, '-');
}

/**
 * Alpine component for admin forms: keeps the slug in sync with the title
 * until the slug is edited by hand (or the record already exists).
 */
export function registerSlugFromTitle(Alpine) {
    Alpine.data('slugFromTitle', (initialTitle = '', initialSlug = '', slugManuallyEdited = false) => ({
        title: initialTitle,
        slug: initialSlug,
        slugManuallyEdited,

        onTitleInput() {
            if (!this.slugManuallyEdited) {
                this.slug = slugify(this.title);
            }
        },

        onSlugInput() {
            this.slugManuallyEdited = true;
        },
    }));
}
