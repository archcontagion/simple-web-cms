/**
 * Which language the admin forms currently edit. Language-specific fields show only
 * while their language is active ($store.editorLanguage.isShown('de')); hidden fields
 * keep their values and are still submitted. The switch is
 * resources/views/components/editor-language-switch.blade.php.
 */
export function registerEditorLanguageStore(Alpine) {
    Alpine.store('editorLanguage', {
        // null until a language switch is on the page: then every language is shown.
        activeLocale: null,

        select(locale) {
            this.activeLocale = locale;
        },

        isShown(locale) {
            return this.activeLocale === null || this.activeLocale === locale;
        },
    });
}
