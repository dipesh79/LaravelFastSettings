<?php

namespace Dipesh79\LaravelFastSettings;

use Illuminate\Support\Facades\Storage;

/**
 * Class LaravelFastSettingsManager
 *
 * Manages application settings stored in JSON files (per category) with caching for performance.
 */
class LaravelFastSettingsManager
{
    /**
     * @var string $basePath The base directory where settings files are stored.
     */
    public string $basePath = 'laravelFastSettings';

    /**
     * Set a specific setting by key within a category.
     *
     * @param string $key The key of the setting to set.
     * @param mixed $value The value to set for the key.
     * @param string $category The category/file name to store the setting.
     * @return void
     */
    public function set(string $key, mixed $value, string $category = 'general'): void
    {
        $settings = $this->all($category);
        $settings[$key] = $value;
        $this->saveSettings($settings, $category);
    }

    /**
     * Retrieve all settings as an associative array from a category.
     *
     * @param string $category The category/file name to read settings from.
     * @return array The settings stored in the category file.
     */
    public function all(string $category = 'general'): array
    {
        return config('laravel-fast-settings.use_cache', true)
            ? cache()->rememberForever("laravel_fast_settings_cache_{$category}",
                fn() => $this->readCategoryFromDisk($category))
            : $this->readCategoryFromDisk($category);
    }

    /**
     * Read settings from disk for a specific category.
     *
     * @param string $category The category/file name.
     * @return array The settings stored in the category file.
     */
    protected function readCategoryFromDisk(string $category): array
    {
        $path = $this->getFilePath($category);
        if (!Storage::exists($path)) {
            return [];
        }

        return json_decode(Storage::get($path), true) ?? [];
    }

    /**
     * Get the file path for a specific category.
     *
     * @param string $category The category/file name.
     * @return string The path to the settings file.
     */
    protected function getFilePath(string $category = 'general'): string
    {
        return "{$this->basePath}/{$category}.json";
    }

    /**
     * Check if a specific setting exists in a category.
     *
     * @param string $key The key to check for existence.
     * @param string $category The category/file name.
     * @return bool True if the key exists, false otherwise.
     */
    public function exists(string $key, string $category = 'general'): bool
    {
        return array_key_exists($key, $this->all($category));
    }

    /**
     * Retrieve a specific setting by key from a category.
     *
     * @param string $key The key of the setting to retrieve.
     * @param mixed $default The default value to return if the key does not exist.
     * @param string $category The category/file name.
     * @return mixed The value of the setting, or the default value.
     */
    public function get(string $key, mixed $default = null, string $category = 'general'): mixed
    {
        return $this->all($category)[$key] ?? $default;
    }

    /**
     * Save the settings array to the file and clear cache for the category.
     *
     * @param array $settings The settings array to save.
     * @param string $category The category/file name.
     * @return void
     */
    private function saveSettings(array $settings, string $category = 'general'): void
    {
        Storage::put($this->getFilePath($category), json_encode($settings, JSON_PRETTY_PRINT));

        if (config('laravel-fast-settings.use_cache', true)) {
            cache()->forget("laravel_fast_settings_cache_{$category}");
            cache()->forget('laravel_fast_settings_all_categories');
        }
    }

    /**
     * Clear all settings in all categories (writes empty JSON to each category file).
     *
     * @return void
     */
    public function clearAll(): void
    {
        if (!Storage::exists($this->basePath)) {
            return;
        }

        foreach (Storage::files($this->basePath) as $file) {
            if (str_ends_with($file, '.json')) {
                $category = basename($file, '.json');
                $this->clear($category);
            }
        }
    }

    /**
     * Clear all settings in a category.
     *
     * @param string $category The category/file name.
     * @return void
     */
    public function clear(string $category = 'general'): void
    {
        $this->saveSettings([], $category);
    }

    /**
     * Delete all settings files from disk and clear related caches.
     *
     * @return void
     */
    public function deleteAllFiles(): void
    {
        if (!Storage::exists($this->basePath)) {
            return;
        }

        $categories = [];
        foreach (Storage::files($this->basePath) as $file) {
            if (str_ends_with($file, '.json')) {
                $categories[] = basename($file, '.json');
                Storage::delete($file);
            }
        }

        if (config('laravel-fast-settings.use_cache', true)) {
            foreach (array_unique($categories) as $category) {
                cache()->forget("laravel_fast_settings_cache_{$category}");
            }
            cache()->forget('laravel_fast_settings_all_categories');
        }
    }

    /**
     * Delete one or more settings by key(s) in a category.
     *
     * @param string|array $keys The key(s) to delete.
     * @param string $category The category/file name.
     * @return void
     */
    public function delete(string|array $keys, string $category = 'general'): void
    {
        $settings = $this->all($category);
        foreach ((array)$keys as $key) {
            unset($settings[$key]);
        }
        $this->saveSettings($settings, $category);
    }

    /**
     * Delete setting file for a specific category from disk and clear its cache.
     *
     * @param string $category The category/file name.
     * @return void
     */
    public function deleteFile(string $category = 'general'): void
    {
        $path = $this->getFilePath($category);
        if (Storage::exists($path)) {
            Storage::delete($path);
        }

        if (config('laravel-fast-settings.use_cache', true)) {
            cache()->forget("laravel_fast_settings_cache_{$category}");
            cache()->forget('laravel_fast_settings_all_categories');
        }
    }

    /**
     * Merge new settings into existing settings in a category.
     *
     * @param array $data An associative array of settings to merge.
     * @param string $category The category/file name.
     * @return void
     */
    public function push(array $data, string $category = 'general'): void
    {
        $this->saveSettings(array_merge($this->all($category), $data), $category);
    }

    /**
     * Retrieve all categories and their settings (cached).
     *
     * @return array An associative array of all categories and their settings.
     */
    public function allCategories(): array
    {
        return config('laravel-fast-settings.use_cache', true)
            ? cache()->rememberForever('laravel_fast_settings_all_categories',
                fn() => $this->readAllCategoriesFromDisk())
            : $this->readAllCategoriesFromDisk();
    }

    /**
     * Read all categories and their settings from disk.
     *
     * @return array An associative array of all categories and their settings.
     */
    protected function readAllCategoriesFromDisk(): array
    {
        if (!Storage::exists($this->basePath)) {
            return [];
        }

        $output = [];
        foreach (Storage::files($this->basePath) as $file) {
            if (str_ends_with($file, '.json')) {
                $category = basename($file, '.json');
                $output[$category] = json_decode(Storage::get($file), true) ?? [];
            }
        }
        return $output;
    }
}
