<?php

namespace App\Models\Concerns;

use App\Enums\PageStatus;
use App\Enums\PublicationState;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Publishing workflow for content whose edits must not go live on save.
 *
 * The model's columns always hold the live (published) version. Saving a published
 * item stores the edited values in `pending_changes` instead; "Publish" copies them
 * into the columns, "Discard" drops them. Drafts are not public, so their edits are
 * written to the columns directly and `pending_changes` stays empty.
 *
 * Values are compared and stored normalised: translatable attributes as
 * [locale => value] arrays without empty entries, enums by value, dates as strings.
 *
 * Files that wait for publishing (e.g. a replaced artwork image) are handled by the
 * model through the pending-file hooks at the end of this trait.
 *
 * `content_changed_at` records when the live version last changed. Unlike `updated_at`
 * it is not moved by saving or discarding pending changes, so it is what the sitemap
 * reports as the last modification.
 *
 * Used together with HasPublicationStatus and HasTranslations.
 */
trait HasPendingChanges
{
    /**
     * Attributes that are edited in the form and go live only when published.
     *
     * @return list<string>
     */
    abstract public function publishableAttributes(): array;

    /**
     * Records whose slugs must stay unique together with this one (e.g. posts of the same blog).
     *
     * @return Builder<static>
     */
    abstract protected function slugSiblingsQuery(): Builder;

    public static function bootHasPendingChanges(): void
    {
        static::saving(function (self $content): void {
            $content->recordLiveContentChange();
        });
    }

    public function initializeHasPendingChanges(): void
    {
        $this->mergeCasts(['pending_changes' => 'array', 'content_changed_at' => 'datetime']);
    }

    public function hasPendingChanges(): bool
    {
        return $this->pending_changes !== null || $this->hasPendingFiles();
    }

    public function publicationState(): PublicationState
    {
        if ($this->isDraft()) {
            return PublicationState::Draft;
        }

        return $this->hasPendingChanges() ? PublicationState::Modified : PublicationState::Published;
    }

    /**
     * The live values of the publishable attributes.
     *
     * @return array<string, mixed>
     */
    public function liveValues(): array
    {
        $liveValues = [];

        foreach ($this->publishableAttributes() as $attributeName) {
            $liveValues[$attributeName] = $this->normalisedValue($attributeName);
        }

        return $liveValues;
    }

    /**
     * What the edit form shows: the unpublished changes if there are any, else the live values.
     *
     * @return array<string, mixed>
     */
    public function editableValues(): array
    {
        return $this->pending_changes ?? $this->liveValues();
    }

    /**
     * Save edited values (not persisted until save() is called): drafts take them
     * directly, published content keeps them as pending changes. Values that equal the
     * live version clear the pending changes again.
     *
     * @param  array<string, mixed>  $editedValues
     */
    public function saveEdits(array $editedValues): void
    {
        if ($this->isDraft()) {
            $this->applyValues($editedValues);
            $this->pending_changes = null;

            return;
        }

        $editedVersion = (clone $this)->applyValues([...$this->editableValues(), ...$editedValues]);
        $editedVersionValues = $editedVersion->liveValues();

        $this->pending_changes = $editedVersionValues == $this->liveValues() ? null : $editedVersionValues;
    }

    /**
     * Copy the pending changes live and mark the content published.
     */
    public function publishPendingChanges(): void
    {
        // A waiting file (e.g. a new artwork image) lives in another table, so publishing
        // only that would leave this model's columns unchanged; record the change here.
        if ($this->hasPendingFiles()) {
            $this->content_changed_at = now();
        }

        if ($this->pending_changes !== null) {
            $this->applyValues($this->pending_changes);
            $this->pending_changes = null;
        }

        $this->publishPendingFiles();
        $this->status = PageStatus::Published;
        $this->syncPublicationTimestamp();
    }

    /**
     * Take the content offline. It becomes a draft that keeps the latest edits.
     */
    public function unpublish(): void
    {
        if ($this->pending_changes !== null) {
            $this->applyValues($this->pending_changes);
            $this->pending_changes = null;
        }

        $this->publishPendingFiles();
        $this->status = PageStatus::Draft;
        $this->syncPublicationTimestamp();
    }

    public function discardPendingChanges(): void
    {
        $this->pending_changes = null;
        $this->discardPendingFiles();
    }

    /**
     * An unsaved copy showing the pending changes, for the edit form and the preview.
     */
    public function withPendingChangesApplied(): static
    {
        $editedVersion = clone $this;

        if ($this->pending_changes !== null) {
            $editedVersion->applyValues($this->pending_changes);
        }

        $editedVersion->showPendingFiles();

        return $editedVersion;
    }

    /**
     * Which attributes (and for translatable ones, which languages) differ from the live version.
     *
     * @return list<array{attribute: string, locale: string|null}>
     */
    public function changedAttributes(): array
    {
        $changedAttributes = array_map(
            fn (string $fileAttributeName): array => ['attribute' => $fileAttributeName, 'locale' => null],
            $this->pendingFileAttributes(),
        );

        if ($this->pending_changes === null) {
            return $changedAttributes;
        }

        $liveValues = $this->liveValues();

        foreach ($this->publishableAttributes() as $attributeName) {
            $pendingValue = $this->pending_changes[$attributeName] ?? null;
            $liveValue = $liveValues[$attributeName] ?? null;

            if (! $this->isTranslatableAttribute($attributeName)) {
                if ($pendingValue != $liveValue) {
                    $changedAttributes[] = ['attribute' => $attributeName, 'locale' => null];
                }

                continue;
            }

            // Translation keys are locale codes ("en", "de").
            $locales = array_map('strval', array_unique([...array_keys((array) $pendingValue), ...array_keys((array) $liveValue)]));
            sort($locales);

            foreach ($locales as $locale) {
                if (($pendingValue[$locale] ?? null) !== ($liveValue[$locale] ?? null)) {
                    $changedAttributes[] = ['attribute' => $attributeName, 'locale' => $locale];
                }
            }
        }

        return $changedAttributes;
    }

    /**
     * Whether publishing would give this record a slug that another live record
     * has taken since the changes were saved.
     */
    public function pendingSlugIsTaken(): bool
    {
        $pendingSlug = $this->pending_changes['slug'] ?? null;

        // Content without slugs (e.g. videos) never conflicts.
        if ($pendingSlug === null || $pendingSlug === $this->getAttribute('slug')) {
            return false;
        }

        return $this->slugSiblingsQuery()->whereKeyNot($this->getKey())->where('slug', $pendingSlug)->exists();
    }

    /**
     * Pending-file hook: names of file attributes with an unpublished replacement (e.g. ['image']).
     *
     * @return list<string>
     */
    protected function pendingFileAttributes(): array
    {
        return [];
    }

    /**
     * Pending-file hook: make waiting files live (called on publish and unpublish).
     */
    protected function publishPendingFiles(): void {}

    /**
     * Pending-file hook: delete waiting files.
     */
    protected function discardPendingFiles(): void {}

    /**
     * Pending-file hook: let this (unsaved) copy show waiting files, for the preview.
     */
    protected function showPendingFiles(): void {}

    /**
     * Stamp content_changed_at when a save changes a column visitors can see. A save that
     * only stores or clears pending changes leaves the live version (and the stamp) as it is.
     */
    private function recordLiveContentChange(): void
    {
        $bookkeepingColumns = ['pending_changes', 'content_changed_at', $this->getUpdatedAtColumn()];
        $changedLiveColumns = array_diff(array_keys($this->getDirty()), $bookkeepingColumns);

        if ($changedLiveColumns !== []) {
            $this->content_changed_at = now();
        }
    }

    private function hasPendingFiles(): bool
    {
        return $this->pendingFileAttributes() !== [];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    protected function applyValues(array $values): static
    {
        foreach ($this->publishableAttributes() as $attributeName) {
            if (! array_key_exists($attributeName, $values)) {
                continue;
            }

            if ($this->isTranslatableAttribute($attributeName)) {
                $this->replaceTranslations($attributeName, (array) $values[$attributeName]);
            } else {
                $this->setAttribute($attributeName, $values[$attributeName]);
            }
        }

        return $this;
    }

    private function normalisedValue(string $attributeName): mixed
    {
        if ($this->isTranslatableAttribute($attributeName)) {
            $translations = array_filter(
                $this->getTranslations($attributeName),
                fn (mixed $translation): bool => $translation !== null && $translation !== '',
            );
            ksort($translations);

            return $translations;
        }

        $value = $this->getAttribute($attributeName);

        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof CarbonInterface => $this->hasCast($attributeName, ['date', 'immutable_date'])
                ? $value->toDateString()
                : $value->toDateTimeString(),
            default => $value,
        };
    }
}
