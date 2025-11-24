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
        return cache()->rememberForever("laravel_fast_settings_cache_{$category}", function () use ($category) {
            $path = $this->getFilePath($category);
            return Storage::exists($path) ? json_decode(Storage::get($path), true) ?? [] : [];
        });
    }

    /**
     * Get the file path for a specific category.
     *
     * @param string $category The category/file name.
     * @return string The path to the settings file.
     */
    protected function getFilePath(string $category = 'general'): string
    {
        return "{$category}.json";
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
        cache()->forget("laravel_fast_settings_cache_{$category}");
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
}
